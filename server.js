import 'dotenv/config';
import crypto from 'node:crypto';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import express from 'express';
import helmet from 'helmet';
import cors from 'cors';
import rateLimit from 'express-rate-limit';
import jwt from 'jsonwebtoken';
import { sj } from './seriesjeen.js';
import { createStore } from './lib/store.js';
import { isSafeId } from './lib/normalize.js';

const JWT_SECRET = process.env.JWT_SECRET || crypto.randomBytes(32).toString('hex');
const here = path.dirname(fileURLToPath(import.meta.url));
const app = express();
app.set('trust proxy', 1);

const store = await createStore(process.env.DATABASE_URL);
const origins = (process.env.CORS_ORIGINS || '').split(',').filter(Boolean);

app.use(helmet({
  contentSecurityPolicy: {
    directives: {
      defaultSrc: ["'self'"],
      scriptSrc: ["'self'"],
      styleSrc: ["'self'", 'https:', "'unsafe-inline'"],
      fontSrc: ["'self'", 'https:', 'data:'],
      imgSrc: ["'self'", 'data:', 'blob:', 'https:', 'http:'],
      mediaSrc: ["'self'", 'blob:', 'https:'],
      connectSrc: ["'self'"],
      objectSrc: ["'none'"],
      frameAncestors: ["'self'", 'https://aistudio.google.com', 'https://*.google.com', 'https://*.googleusercontent.com', 'https://*.usercontent.goog', 'https://*.run.app'],
    },
  },
  frameguard: false,
  crossOriginResourcePolicy: { policy: 'cross-origin' },
}));
app.use(cors({ origin: origins.length ? origins : false, methods: ['GET', 'POST'] }));
app.use(express.json({ limit: '64kb' }));
app.use(express.static(path.join(here, 'public')));

const wrap = (fn) => (req, res) => fn(req, res).catch((e) => {
  if (e.status) return res.status(e.status).json({ success: false, error: e.message });
  console.error(e.message);
  res.status(500).json({ success: false, error: 'server_error' });
});
const bad = (m = 'bad_request', s = 400) => Object.assign(new Error(m), { status: s });
const sign = (u) => jwt.sign({ sub: u.id, email: u.email }, JWT_SECRET, { expiresIn: '7d' });

function parseCookies(req) {
  const raw = req.headers.cookie;
  if (!raw) return {};
  const out = {};
  for (const part of raw.split(';')) {
    const idx = part.indexOf('=');
    if (idx > 0) {
      const k = part.slice(0, idx).trim();
      const v = part.slice(idx + 1).trim();
      try { out[k] = decodeURIComponent(v); } catch { out[k] = v; }
    }
  }
  return out;
}

function setSessionCookie(req, res, token, remember = true) {
  const isHttps = req.secure || req.headers['x-forwarded-proto'] === 'https';
  const attrs = [
    `bl_token=${encodeURIComponent(token)}`,
    'Path=/',
    'HttpOnly',
    ...(remember ? [`Max-Age=${7 * 24 * 60 * 60}`] : []),
    ...(isHttps ? ['Secure', 'SameSite=None', 'Partitioned'] : ['SameSite=Lax']),
  ];
  res.setHeader('Set-Cookie', attrs.join('; '));
}

function clearSessionCookie(req, res) {
  const isHttps = req.secure || req.headers['x-forwarded-proto'] === 'https';
  const attrs = [
    'bl_token=',
    'Path=/',
    'HttpOnly',
    'Max-Age=0',
    ...(isHttps ? ['Secure', 'SameSite=None', 'Partitioned'] : ['SameSite=Lax']),
  ];
  res.setHeader('Set-Cookie', attrs.join('; '));
}

function readToken(req) {
  const auth = req.headers.authorization || '';
  if (auth.startsWith('Bearer ')) return { token: auth.slice(7).trim(), viaCookie: false };
  const cookies = parseCookies(req);
  if (cookies.bl_token) return { token: cookies.bl_token, viaCookie: true };
  return { token: '', viaCookie: false };
}

function verifyCsrfIfCookiePost(req) {
  if (req.method !== 'POST') return true;
  const xrw = req.headers['x-requested-with'];
  if (xrw === 'fetch') return true;
  const origin = req.headers.origin;
  const host = req.headers['x-forwarded-host'] || req.headers.host;
  if (origin && host) {
    try { return new URL(origin).host === host; } catch { return false; }
  }
  return false;
}

// ---------- สมัคร / เข้าสู่ระบบ ----------
const authLimit = rateLimit({ windowMs: 15 * 60 * 1000, limit: 40 });
const creds = (b) => {
  const email = String(b?.email || '').trim().toLowerCase();
  const password = String(b?.password || '');
  if (!/^\S+@\S+\.\S+$/.test(email) || password.length < 6 || password.length > 200) throw bad('invalid_input');
  return { email, password };
};

app.post('/api/auth/register', authLimit, wrap(async (req, res) => {
  const { email, password } = creds(req.body);
  const user = await store.createUser(email, password);
  if (!user) throw bad('email_taken', 409);
  const token = sign(user);
  setSessionCookie(req, res, token, true);
  res.json({ success: true, token, user: { id: user.id, email: user.email } });
}));

app.post('/api/auth/login', authLimit, wrap(async (req, res) => {
  const { email, password } = creds(req.body);
  const user = await store.verifyUser(email, password);
  if (!user) throw bad('invalid_credentials', 401);
  const token = sign(user);
  setSessionCookie(req, res, token, req.body?.remember !== false);
  res.json({ success: true, token, user: { id: user.id, email: user.email } });
}));

app.get('/api/auth/me', (req, res) => {
  const { token } = readToken(req);
  if (!token) return res.json({ success: true, authenticated: false, user: null });
  try {
    const payload = jwt.verify(token, JWT_SECRET);
    res.json({ success: true, authenticated: true, user: { id: payload.sub, email: payload.email } });
  } catch {
    res.json({ success: true, authenticated: false, user: null });
  }
});

app.post('/api/auth/logout', (req, res) => {
  clearSessionCookie(req, res);
  res.json({ success: true });
});

// ---------- ทุก /api/public/* ต้องล็อกอิน ----------
const gate = (req, res, next) => {
  const { token, viaCookie } = readToken(req);
  if (!token) return res.status(401).json({ success: false, error: 'login_required' });
  if (viaCookie && !verifyCsrfIfCookiePost(req)) {
    return res.status(403).json({ success: false, error: 'csrf_check_failed' });
  }
  try {
    req.user = jwt.verify(token, JWT_SECRET);
    next();
  } catch {
    res.status(401).json({ success: false, error: 'login_required' });
  }
};

const pub = express.Router();
pub.use(gate, rateLimit({ windowMs: 60 * 1000, limit: 180 }));
const num = (v, d, max) => Math.min(max, Math.max(1, parseInt(v, 10) || d));
const safeId = (v) => { if (!isSafeId(v)) throw bad('bad_id'); return String(v); };

pub.get('/platforms', wrap(async (_q, res) => {
  res.json({ success: true, data: await sj.platforms() });
}));

pub.get('/series', wrap(async (req, res) => {
  const plats = await sj.platforms();
  const platform = req.query.platform ? safeId(req.query.platform) : plats[0]?.id;
  if (platform == null || !plats.some((p) => String(p.id) === String(platform))) throw bad('platform_not_available', 403);
  const sort = String(req.query.sort || 'latest');
  const q = String(req.query.q || '').trim().slice(0, 80);
  const thaiDubOnly = req.query.thai_dub === '1' || req.query.thai_dub === 'true';
  res.json({
    success: true,
    ...(await sj.list({ platform, page: num(req.query.page, 1, 100000), limit: num(req.query.limit, 24, 50), sort, q, thaiDubOnly })),
  });
}));

pub.get('/thai-dub', wrap(async (req, res) => {
  const platform = req.query.platform && req.query.platform !== 'all' ? safeId(req.query.platform) : 'all';
  const sort = String(req.query.sort || 'latest');
  const q = String(req.query.q || '').trim().slice(0, 80);
  res.json({
    success: true,
    ...(await sj.thaiDubCatalog({
      platform,
      page: num(req.query.page, 1, 100000),
      limit: num(req.query.limit, 50, 50),
      sort,
      q,
    })),
  });
}));

pub.get('/home', wrap(async (_q, res) => {
  res.json({ success: true, ...(await sj.homeData()) });
}));

pub.get('/series/:id', wrap(async (req, res) => {
  res.json({ success: true, ...(await sj.detail(safeId(req.params.id))) });
}));

pub.get('/search', wrap(async (req, res) => {
  const q = String(req.query.q || '').trim().slice(0, 80);
  if (!q) return res.json({ success: true, data: [] });
  let data = await sj.search(q);
  if (!data) {
    const all = await Promise.all((await sj.platforms()).map((p) => sj.list({ platform: p.id, limit: 50 }).then((r) => r.data).catch(() => [])));
    data = all.flat().filter((s) => s.title.toLowerCase().includes(q.toLowerCase())).slice(0, 40);
  }
  res.json({ success: true, data });
}));

// POST /api/public/episodes/:dramaId-:n/play
pub.post('/episodes/:eid/play', rateLimit({ windowMs: 60 * 1000, limit: 30 }), wrap(async (req, res) => {
  const m = /^(\d{1,12})-(\d{1,5})$/.exec(req.params.eid);
  if (!m) throw bad('bad_id');
  res.json({ success: true, ...(await sj.play(m[1], m[2])) });
}));

// โปรไฟล์รายการโปรด / ประวัติการดูของสมาชิก
pub.get('/prefs', wrap(async (req, res) => {
  const prefs = await store.getPrefs(req.user.sub);
  res.json({ success: true, ...prefs });
}));
pub.post('/prefs', wrap(async (req, res) => {
  const saved = await store.savePrefs(req.user.sub, {
    fav: req.body?.fav,
    hist: req.body?.hist,
  });
  res.json({ success: true, ...saved });
}));

// พร็อกซีซับไตเติล (กัน CORS) — อนุญาตเฉพาะโฮสต์ที่กำหนด
const subHosts = (process.env.SUB_HOSTS || 'vtt.seriesjeen.online,cdn.seriesjeen.online').split(',').map((s) => s.trim()).filter(Boolean);
pub.get('/sub', wrap(async (req, res) => {
  let u;
  try { u = new URL(String(req.query.u)); } catch { throw bad('bad_url'); }
  if (u.protocol !== 'https:' || u.username || u.password || !subHosts.includes(u.hostname)) {
    throw bad('host_not_allowed', 403);
  }
  const r = await fetch(u, { signal: AbortSignal.timeout(10000) });
  if (!r.ok) throw bad('sub_unavailable', 502);
  const t = await r.text();
  if (t.length > 2_000_000) throw bad('too_large', 502);
  res.setHeader('X-Content-Type-Options', 'nosniff');
  res.type('text/vtt').send(t);
}));

app.use('/api/public', pub);
app.use('/api', (_q, res) => res.status(404).json({ success: false, error: 'not_found' }));
app.get('/health', (_q, res) => res.json({ ok: true }));

const PORT = process.env.PORT || 3000;
app.listen(PORT, () => console.log(`พร้อมที่ http://localhost:${PORT}`));
