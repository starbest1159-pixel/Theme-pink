import fs from 'node:fs/promises';
import path from 'node:path';
import bcrypt from 'bcryptjs';
import pg from 'pg';
import { createServerSupabaseClient, getSupabaseConfig } from './supabase.js';

const DATA_DIR = path.resolve(process.cwd(), '.data');
const STORE_PATH = path.join(DATA_DIR, 'store.json');

export function sanitizeCard(item) {
  if (!item || typeof item !== 'object') return null;
  const id = item.id;
  if (id == null || String(id).length > 64) return null;
  return {
    id,
    title: String(item.title || '').slice(0, 200),
    poster: typeof item.poster === 'string' && /^https?:\/\//i.test(item.poster) ? item.poster.slice(0, 500) : null,
    platformId: item.platformId ?? null,
    platformName: item.platformName ? String(item.platformName).slice(0, 80) : null,
    genres: Array.isArray(item.genres) ? item.genres.slice(0, 8).map((g) => String(g).slice(0, 40)) : [],
    totalEpisodes: typeof item.totalEpisodes === 'number' ? item.totalEpisodes : null,
    year: typeof item.year === 'number' ? item.year : null,
    description: typeof item.description === 'string' ? item.description.slice(0, 400) : null,
  };
}

export async function createStore(databaseUrl) {
  let pool = null;
  let usePg = false;
  let sb = null;
  let useSupabase = false;

  const trimmedDbUrl = typeof databaseUrl === 'string' ? databaseUrl.trim() : '';
  let validPgUrl = false;
  if (trimmedDbUrl) {
    try {
      const parsed = new URL(trimmedDbUrl);
      validPgUrl = parsed.protocol === 'postgres:' || parsed.protocol === 'postgresql:';
      if (!validPgUrl) {
        console.warn(`DATABASE_URL ไม่ใช่รูปแบบ PostgreSQL (${parsed.protocol}) ใช้โหมดจัดเก็บในเครื่องแทน`);
      }
    } catch {
      console.warn('DATABASE_URL รูปแบบไม่ถูกต้อง ใช้โหมดจัดเก็บในเครื่องแทน');
    }
  }

  if (validPgUrl) {
    pool = new pg.Pool({
      connectionString: trimmedDbUrl,
      connectionTimeoutMillis: 3000,
      query_timeout: 5000,
      statement_timeout: 5000,
    });
    pool.on('error', (err) => {
      console.warn('DB pool error:', err.message);
    });
    try {
      await pool.query(`
        CREATE TABLE IF NOT EXISTS app_users(
          id SERIAL PRIMARY KEY,
          email TEXT UNIQUE NOT NULL,
          password_hash TEXT NOT NULL,
          is_banned BOOLEAN DEFAULT false,
          created_at TIMESTAMPTZ DEFAULT now()
        )
      `);
      await pool.query(`
        CREATE TABLE IF NOT EXISTS app_user_prefs(
          user_id INTEGER PRIMARY KEY REFERENCES app_users(id) ON DELETE CASCADE,
          fav_json JSONB NOT NULL DEFAULT '[]'::jsonb,
          hist_json JSONB NOT NULL DEFAULT '[]'::jsonb,
          updated_at TIMESTAMPTZ DEFAULT now()
        )
      `);
      usePg = true;
    } catch (e) {
      console.warn('DB ยังเชื่อมไม่ได้ ใช้โหมดจัดเก็บในเครื่องแทน:', e.message);
      await pool.end().catch(() => {});
      pool = null;
    }
  }

  if (!usePg) {
    const sbCfg = getSupabaseConfig();
    if (sbCfg.url && sbCfg.serviceKey) {
      const client = createServerSupabaseClient({ requireServiceRole: true });
      if (client) {
        try {
          const [uRes, pRes] = await Promise.all([
            client.from('app_users').select('id').limit(1),
            client.from('app_user_prefs').select('user_id').limit(1),
          ]);
          if (!uRes.error && !pRes.error) {
            sb = client;
            useSupabase = true;
          } else {
            const msg = uRes.error?.message || pRes.error?.message || 'tables missing';
            console.warn('Supabase ยังไม่พร้อม (รัน supabase/schema.sql ก่อน):', msg);
          }
        } catch (e) {
          console.warn('Supabase ยังเชื่อมไม่ได้ ใช้โหมดจัดเก็บในเครื่องแทน:', e.message);
        }
      }
    }
  }

  let writeQueue = Promise.resolve();
  async function readFileStore() {
    try {
      const raw = await fs.readFile(STORE_PATH, 'utf8');
      const parsed = JSON.parse(raw);
      return {
        nextId: Number(parsed.nextId) || 1,
        users: Array.isArray(parsed.users) ? parsed.users : [],
        prefs: parsed.prefs && typeof parsed.prefs === 'object' ? parsed.prefs : {},
      };
    } catch {
      return { nextId: 1, users: [], prefs: {} };
    }
  }
  async function writeFileStore(data) {
    await fs.mkdir(DATA_DIR, { recursive: true });
    const tmp = STORE_PATH + '.tmp';
    await fs.writeFile(tmp, JSON.stringify(data, null, 2), 'utf8');
    await fs.rename(tmp, STORE_PATH);
  }
  function withLock(fn) {
    const p = writeQueue.then(fn, fn);
    writeQueue = p.catch(() => {});
    return p;
  }

  return {
    backend: () => (usePg ? 'postgres' : useSupabase ? 'supabase' : 'local'),
    async createUser(email, password) {
      const passwordHash = await bcrypt.hash(password, 12);
      if (usePg) {
        const r = await pool.query(
          'INSERT INTO app_users(email,password_hash) VALUES($1,$2) ON CONFLICT DO NOTHING RETURNING id,email',
          [email, passwordHash]
        );
        return r.rows[0] || null;
      }
      if (useSupabase) {
        const { data, error } = await sb
          .from('app_users')
          .insert({ email, password_hash: passwordHash })
          .select('id,email')
          .single();
        if (error) {
          if (error.code === '23505') return null;
          throw new Error(error.message);
        }
        return data || null;
      }
      return withLock(async () => {
        const s = await readFileStore();
        if (s.users.some((u) => u.email === email)) return null;
        const user = {
          id: s.nextId++,
          email,
          password_hash: passwordHash,
          is_banned: false,
          created_at: new Date().toISOString(),
        };
        s.users.push(user);
        await writeFileStore(s);
        return { id: user.id, email: user.email };
      });
    },
    async verifyUser(email, password) {
      let user = null;
      if (usePg) {
        user = (await pool.query('SELECT id,email,password_hash,is_banned FROM app_users WHERE email=$1', [email])).rows[0] || null;
      } else if (useSupabase) {
        const { data, error } = await sb
          .from('app_users')
          .select('id,email,password_hash,is_banned')
          .eq('email', email)
          .maybeSingle();
        if (error) throw new Error(error.message);
        user = data || null;
      } else {
        const s = await readFileStore();
        user = s.users.find((u) => u.email === email) || null;
      }
      if (!user || user.is_banned) return null;
      const ok = await bcrypt.compare(password, user.password_hash);
      if (!ok) return null;
      return { id: user.id, email: user.email };
    },
    async getPrefs(userId) {
      if (usePg) {
        const r = await pool.query('SELECT fav_json, hist_json FROM app_user_prefs WHERE user_id=$1', [userId]);
        if (!r.rows[0]) return { fav: [], hist: [] };
        return {
          fav: Array.isArray(r.rows[0].fav_json) ? r.rows[0].fav_json : [],
          hist: Array.isArray(r.rows[0].hist_json) ? r.rows[0].hist_json : [],
        };
      }
      if (useSupabase) {
        const { data, error } = await sb
          .from('app_user_prefs')
          .select('fav_json,hist_json')
          .eq('user_id', userId)
          .maybeSingle();
        if (error) throw new Error(error.message);
        if (!data) return { fav: [], hist: [] };
        return {
          fav: Array.isArray(data.fav_json) ? data.fav_json : [],
          hist: Array.isArray(data.hist_json) ? data.hist_json : [],
        };
      }
      const s = await readFileStore();
      const p = s.prefs[String(userId)];
      return {
        fav: Array.isArray(p?.fav) ? p.fav : [],
        hist: Array.isArray(p?.hist) ? p.hist : [],
      };
    },
    async savePrefs(userId, { fav, hist }) {
      const cleanFav = Array.isArray(fav) ? fav.map(sanitizeCard).filter(Boolean).slice(0, 100) : null;
      const cleanHist = Array.isArray(hist) ? hist.map(sanitizeCard).filter(Boolean).slice(0, 30) : null;
      if (usePg) {
        const cur = await this.getPrefs(userId);
        const nextFav = cleanFav ?? cur.fav;
        const nextHist = cleanHist ?? cur.hist;
        await pool.query(
          `INSERT INTO app_user_prefs(user_id, fav_json, hist_json, updated_at)
           VALUES($1, $2::jsonb, $3::jsonb, now())
           ON CONFLICT (user_id) DO UPDATE SET fav_json=$2::jsonb, hist_json=$3::jsonb, updated_at=now()`,
          [userId, JSON.stringify(nextFav), JSON.stringify(nextHist)]
        );
        return { fav: nextFav, hist: nextHist };
      }
      if (useSupabase) {
        const cur = await this.getPrefs(userId);
        const nextFav = cleanFav ?? cur.fav;
        const nextHist = cleanHist ?? cur.hist;
        const { error } = await sb
          .from('app_user_prefs')
          .upsert(
            { user_id: userId, fav_json: nextFav, hist_json: nextHist, updated_at: new Date().toISOString() },
            { onConflict: 'user_id' }
          );
        if (error) throw new Error(error.message);
        return { fav: nextFav, hist: nextHist };
      }
      return withLock(async () => {
        const s = await readFileStore();
        const cur = s.prefs[String(userId)] || { fav: [], hist: [] };
        const next = {
          fav: cleanFav ?? (Array.isArray(cur.fav) ? cur.fav : []),
          hist: cleanHist ?? (Array.isArray(cur.hist) ? cur.hist : []),
        };
        s.prefs[String(userId)] = next;
        await writeFileStore(s);
        return next;
      });
    },
  };
}
