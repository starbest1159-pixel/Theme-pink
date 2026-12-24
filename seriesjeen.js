// ทุกอย่างที่เกี่ยวกับการดึงข้อมูลซีรีส์ (SeriesJeen V2 เป็นหลัก และ TVMaze สาธารณะเมื่อยังไม่ตั้ง SERIESJEEN_API_KEY)
import { toSeries, mapTvmazeShow, groupTvmazePlatforms, stripHtml, sanitizeHttpUrl } from './lib/normalize.js';

const BASE = (process.env.SERIESJEEN_API_URL || 'https://api-v2.seriesjeen.online').replace(/\/$/, '');
const env = (k, d) => process.env[k] || d;
const PATHS = {
  platforms: env('SJ_PATH_PLATFORMS', '/api/platforms'),
  list: env('SJ_PATH_LIST', '/api/platforms/{platform}/dramas'),
  detail: env('SJ_PATH_DETAIL', '/api/dramas/{id}'),
  play: env('SJ_PATH_PLAY', '/api/dramas/{id}/episodes'),
  search: env('SJ_PATH_SEARCH', ''),
};
const PLAY_METHOD = env('SJ_PLAY_METHOD', 'GET');
const PLAY_PARAM = env('SJ_PLAY_PARAM', 'ep');
const SIZE_PARAM = env('SJ_PAGE_SIZE_PARAM', 'page_size');
const fill = (t, o) => t.replace(/\{(\w+)\}/g, (_, k) => encodeURIComponent(o[k]));
const cache = new Map();

// แพลตฟอร์มที่มีคอนเทนต์พากย์ไทยสูงบน Series Jeen V2 (จัดเรียงให้แสดงก่อนและประหยัดโควตา req/นาที)
export const PREFERRED_THAI_DUB_IDS = [19, 102, 25, 130, 27, 290, 298, 24, 285, 29, 262, 277, 270, 287];
export const isThaiDubItem = (s) => Boolean(s && (s.thaiDub || s.thai_dub || /พากย์/.test(String(s.title || ''))));

function getCached(key) {
  const hit = cache.get(key);
  if (hit && hit.exp > Date.now()) return hit.data;
  return null;
}
function setCached(key, data, ttl) {
  if (!ttl) return;
  cache.set(key, { data, exp: Date.now() + ttl * 1000 });
  if (cache.size > 600) cache.delete(cache.keys().next().value);
}

export { toSeries };

export function sourceMode() {
  return process.env.SERIESJEEN_API_KEY ? 'seriesjeen' : 'tvmaze_fallback';
}

async function call(path, { method = 'GET', query, ttl = 0, retries = 1 } = {}) {
  const key = process.env.SERIESJEEN_API_KEY;
  if (!key) throw Object.assign(new Error('upstream_not_configured'), { status: 503 });
  const url = new URL(BASE + path);
  Object.entries(query || {}).forEach(([k, v]) => v != null && v !== '' && url.searchParams.set(k, v));
  const ck = method + url;
  const hit = getCached(ck);
  if (ttl && hit) return hit;
  const scheme = process.env.SERIESJEEN_AUTH_SCHEME ?? 'Bearer';
  const res = await fetch(url, {
    method,
    headers: { Accept: 'application/json', [env('SERIESJEEN_AUTH_HEADER', 'Authorization')]: scheme ? `${scheme} ${key}` : key },
    signal: AbortSignal.timeout(15000),
  });
  if (res.status === 429 && retries > 0) {
    await new Promise((r) => setTimeout(r, 1500));
    return call(path, { method, query, ttl, retries: retries - 1 });
  }
  if (!res.ok) {
    console.warn('upstream', res.status, path);
    throw Object.assign(new Error(res.status === 404 ? 'not_found' : res.status === 429 ? 'busy_try_later' : 'upstream_error'), { status: res.status === 404 ? 404 : res.status === 429 ? 429 : 502 });
  }
  const data = await res.json();
  setCached(ck, data, ttl);
  return data;
}

// ---- Fallback แหล่งข้อมูลสาธารณะจริง (TVMaze API) เมื่อยังไม่ใส่ SERIESJEEN_API_KEY ----
const TVMAZE_BASE = 'https://api.tvmaze.com';

async function fetchJson(url, ttl = 300) {
  const ck = 'TVM:' + url;
  const hit = getCached(ck);
  if (hit) return hit;
  const res = await fetch(url, {
    headers: { Accept: 'application/json' },
    signal: AbortSignal.timeout(12000),
  });
  if (!res.ok) {
    throw Object.assign(new Error(res.status === 404 ? 'not_found' : 'upstream_error'), { status: res.status === 404 ? 404 : 502 });
  }
  const data = await res.json();
  setCached(ck, data, ttl);
  return data;
}

async function getTvmazeCatalog() {
  const raw = await fetchJson(`${TVMAZE_BASE}/shows?page=0`, 600);
  return (Array.isArray(raw) ? raw : []).filter((s) => s?.image?.medium || s?.image?.original).map(mapTvmazeShow);
}

const tvmaze = {
  async platforms() {
    const shows = await getTvmazeCatalog();
    return groupTvmazePlatforms(shows);
  },
  async list({ platform, page = 1, limit = 20 }) {
    const shows = await getTvmazeCatalog();
    const filtered = platform ? shows.filter((s) => s.platformId === String(platform)) : shows;
    const total = filtered.length;
    const totalPages = Math.max(1, Math.ceil(total / limit));
    const offset = (page - 1) * limit;
    return {
      data: filtered.slice(offset, offset + limit),
      total,
      page,
      totalPages,
    };
  },
  async detail(id) {
    const [show, eps] = await Promise.all([
      fetchJson(`${TVMAZE_BASE}/shows/${encodeURIComponent(id)}`, 300),
      fetchJson(`${TVMAZE_BASE}/shows/${encodeURIComponent(id)}/episodes`, 300).catch(() => []),
    ]);
    const mapped = mapTvmazeShow(show);
    const episodes = (Array.isArray(eps) ? eps : []).map((e, idx) => ({
      number: idx + 1,
      season: e.season ?? 1,
      episode: e.number ?? idx + 1,
      name: e.name || `ตอนที่ ${idx + 1}`,
      summary: stripHtml(e.summary),
      airdate: e.airdate || null,
      image: sanitizeHttpUrl(e.image?.original || e.image?.medium),
      duration: e.runtime ? e.runtime * 60 : null,
      parts: 1,
    }));
    return {
      ...mapped,
      totalEpisodes: episodes.length || mapped.totalEpisodes,
      available: episodes.length || mapped.available,
      episodes,
    };
  },
  async search(q) {
    const res = await fetchJson(`${TVMAZE_BASE}/search/shows?q=${encodeURIComponent(q)}`, 120);
    return (Array.isArray(res) ? res : [])
      .map((item) => item?.show)
      .filter(Boolean)
      .map(mapTvmazeShow);
  },
  async play(id, n) {
    const det = await this.detail(id);
    const ep = det.episodes.find((e) => Number(e.number) === Number(n)) || det.episodes[0];
    if (!ep) throw Object.assign(new Error('episode_unavailable'), { status: 404 });
    return {
      title: det.title,
      episodeName: ep.name,
      summary: ep.summary,
      airdate: ep.airdate,
      image: ep.image || det.poster,
      duration: ep.duration,
      parts: [],
    };
  },
};

function orderThaiDubPlatforms(allPlats) {
  const byId = new Map(allPlats.map((p) => [Number(p.id), p]));
  const ordered = [];
  for (const id of PREFERRED_THAI_DUB_IDS) {
    if (byId.has(id)) ordered.push(byId.get(id));
  }
  for (const p of allPlats) {
    if (!ordered.some((x) => String(x.id) === String(p.id))) ordered.push(p);
  }
  return ordered;
}

export const sj = {
  mode: sourceMode,
  async platforms() {
    if (!process.env.SERIESJEEN_API_KEY) return tvmaze.platforms();
    const d = await call(PATHS.platforms, { ttl: 600 });
    return (d.items || []).filter((p) => p.has_access).map((p) => ({ id: p.id, name: p.name, image: p.image || null, count: p.drama_count ?? null }));
  },
  async thaiDubPlatforms() {
    const all = await this.platforms();
    if (!process.env.SERIESJEEN_API_KEY) return all;
    const ordered = orderThaiDubPlatforms(all);
    return ordered.filter((p) => PREFERRED_THAI_DUB_IDS.includes(Number(p.id)));
  },
  async list({ platform, page = 1, limit = 20, sort = 'latest', q = '', thaiDubOnly = false }) {
    if (!process.env.SERIESJEEN_API_KEY) return tvmaze.list({ platform, page, limit });
    const safeLimit = Math.min(50, Math.max(1, limit));
    const allowedSort = sort === 'title' || sort === 'episodes' ? sort : 'latest';
    const query = {
      page,
      [SIZE_PARAM]: safeLimit,
      sort: allowedSort,
    };
    if (q) query.q = q;
    const d = await call(fill(PATHS.list, { platform }), { query, ttl: 300 });
    const pName = d.platform?.name || null;
    let items = (d.items || []).map((r) => toSeries({ ...r, platform_name: r.platform_name || pName }));
    if (thaiDubOnly) items = items.filter(isThaiDubItem);
    return {
      data: items,
      total: d.total ?? items.length,
      page: d.page ?? page,
      totalPages: d.total_pages ?? 1,
      platform: d.platform || { id: platform, name: pName },
    };
  },
  async thaiDubCatalog({ platform = 'all', page = 1, limit = 50, sort = 'latest', q = '' } = {}) {
    const plats = await this.thaiDubPlatforms();
    if (!process.env.SERIESJEEN_API_KEY) {
      const res = await tvmaze.list({ platform: platform === 'all' ? plats[0]?.id : platform, page, limit });
      return {
        platforms: plats,
        platform: platform === 'all' ? 'all' : platform,
        ...res,
        totalEpisodesInPage: res.data.reduce((sum, s) => sum + (Number(s.totalEpisodes) || 0), 0),
      };
    }

    const safeLimit = Math.min(50, Math.max(1, limit));
    if (platform !== 'all') {
      const matched = plats.find((p) => String(p.id) === String(platform)) || (await this.platforms()).find((p) => String(p.id) === String(platform));
      if (!matched) throw Object.assign(new Error('platform_not_available'), { status: 403 });
      const searchQuery = q ? q : 'พากย์';
      let res = await this.list({ platform: matched.id, page, limit: safeLimit, sort, q: searchQuery, thaiDubOnly: true });
      // บางแพลตฟอร์มใช้ tag thai_dub=true โดยไม่มีคำว่า "พากย์" ในชื่อเรื่อง
      if (!q && page === 1 && res.data.length === 0) {
        res = await this.list({ platform: matched.id, page, limit: safeLimit, sort, thaiDubOnly: true });
      }
      return {
        platforms: plats,
        platform: matched.id,
        platformName: matched.name,
        data: res.data,
        total: res.total,
        page: res.page,
        totalPages: res.totalPages,
        totalEpisodesInPage: res.data.reduce((sum, s) => sum + (Number(s.available || s.totalEpisodes) || 0), 0),
      };
    }

    // รวมพากย์ไทยแนะนำจากทุกแพลตฟอร์มหลัก (ใช้ q=พากย์ แบบไม่กินโควตา)
    const searchQuery = q ? q : 'พากย์';
    const perPlatLimit = Math.min(50, Math.max(12, Math.ceil(safeLimit / 3)));
    const targetPlats = plats.slice(0, 10);
    const results = await Promise.all(
      targetPlats.map((p) =>
        this.list({ platform: p.id, page, limit: perPlatLimit, sort, q: searchQuery, thaiDubOnly: true })
          .then((r) => ({ ...r, platformName: p.name }))
          .catch(() => ({ data: [], total: 0, page, totalPages: 1, platformName: p.name }))
      )
    );
    const seen = new Set();
    const merged = [];
    let maxPages = 1;
    let totalMatched = 0;
    for (const r of results) {
      totalMatched += Number(r.total) || 0;
      if ((Number(r.totalPages) || 1) > maxPages) maxPages = Number(r.totalPages);
      for (const item of r.data) {
        const k = String(item.id);
        if (!seen.has(k)) {
          seen.add(k);
          merged.push(item);
        }
      }
    }
    if (sort === 'episodes') {
      merged.sort((a, b) => (Number(b.available || b.totalEpisodes) || 0) - (Number(a.available || a.totalEpisodes) || 0));
    } else if (sort === 'title') {
      merged.sort((a, b) => String(a.title || '').localeCompare(String(b.title || ''), 'th'));
    }
    return {
      platforms: plats,
      platform: 'all',
      platformName: 'พากย์ไทยแนะนำทั้งหมด',
      data: merged,
      total: totalMatched,
      page,
      totalPages: maxPages,
      totalEpisodesInPage: merged.reduce((sum, s) => sum + (Number(s.available || s.totalEpisodes) || 0), 0),
    };
  },
  async homeData() {
    if (!process.env.SERIESJEEN_API_KEY) {
      const plats = (await this.platforms()).slice(0, 6);
      const rows = await Promise.all(
        plats.map((p) =>
          this.list({ platform: p.id, limit: 12 })
            .then((r) => ({ platform: p, items: r.data }))
            .catch(() => ({ platform: p, items: [] }))
        )
      );
      const featured = rows.flatMap((r) => r.items).filter((s) => s.poster).slice(0, 5);
      return { featured, thaiDubRecommended: [], platforms: plats, rows };
    }

    const plats = (await this.thaiDubPlatforms()).slice(0, 8);
    const rows = await Promise.all(
      plats.map((p) =>
        this.list({ platform: p.id, page: 1, limit: 16, sort: 'latest', q: 'พากย์', thaiDubOnly: true })
          .then(async (r) => {
            if (r.data.length > 0) return { platform: p, total: r.total, items: r.data };
            const alt = await this.list({ platform: p.id, page: 1, limit: 16, sort: 'latest', thaiDubOnly: true });
            return { platform: p, total: alt.data.length, items: alt.data };
          })
          .catch(() => ({ platform: p, total: 0, items: [] }))
      )
    );
    const nonEmptyRows = rows.filter((r) => r.items.length > 0);
    const thaiDubRecommended = [];
    const seen = new Set();
    for (let i = 0; i < 16; i += 1) {
      for (const r of nonEmptyRows) {
        const item = r.items[i];
        if (item && !seen.has(String(item.id))) {
          seen.add(String(item.id));
          thaiDubRecommended.push(item);
        }
        if (thaiDubRecommended.length >= 24) break;
      }
      if (thaiDubRecommended.length >= 24) break;
    }
    const featured = thaiDubRecommended.filter((s) => s.poster).slice(0, 6);
    return {
      featured,
      thaiDubRecommended,
      platforms: nonEmptyRows.map((r) => ({ ...r.platform, count: r.total || r.platform.count })),
      rows: nonEmptyRows,
    };
  },
  async detail(id) {
    if (!process.env.SERIESJEEN_API_KEY) return tvmaze.detail(id);
    const [d, plats] = await Promise.all([
      call(fill(PATHS.detail, { id }), { ttl: 300 }),
      this.platforms().catch(() => []),
    ]);
    const pName = plats.find((p) => String(p.id) === String(d.platform_id))?.name || d.platform_name || null;
    const episodes = (d.episodes || []).map((e) => ({
      number: e.episode,
      parts: e.parts,
      duration: e.duration_sec ?? null,
    }));
    return {
      ...toSeries({ ...d, platform_name: pName }),
      totalEpisodes: d.episode_count ?? episodes.length,
      available: d.episodes_available ?? episodes.length,
      episodes,
    };
  },
  async search(q) {
    if (!process.env.SERIESJEEN_API_KEY) return tvmaze.search(q);
    if (PATHS.search) {
      const d = await call(PATHS.search, { query: { q }, ttl: 60 });
      return (d.items || d.data || []).map(toSeries);
    }
    const plats = (await this.thaiDubPlatforms()).slice(0, 8);
    const results = await Promise.all(
      plats.map((p) =>
        call(fill(PATHS.list, { platform: p.id }), { query: { page: 1, [SIZE_PARAM]: 10, q }, ttl: 60 })
          .then((d) => (d.items || []).map((r) => toSeries({ ...r, platform_name: r.platform_name || p.name })))
          .catch(() => [])
      )
    );
    const seen = new Set();
    return results.flat().filter((item) => {
      const k = String(item.id);
      if (seen.has(k)) return false;
      seen.add(k);
      return true;
    }).slice(0, 40);
  },
  async play(id, n) {
    if (!process.env.SERIESJEEN_API_KEY) return tvmaze.play(id, n);
    const d = await call(fill(PATHS.play, { id }), { method: PLAY_METHOD, query: { [PLAY_PARAM]: String(n) }, ttl: 120 });
    const ep = (d.episodes || []).find((e) => Number(e.episode) === Number(n));
    if (!ep || !ep.parts?.length) throw Object.assign(new Error('episode_unavailable'), { status: 404 });
    return {
      title: d.title ?? null,
      parts: ep.parts.map((p) => ({
        part: p.part, of: p.of, url: p.url, expiresAt: p.url_expires_at ?? null,
        duration: p.duration_sec ?? null, width: p.width ?? null, height: p.height ?? null,
        subtitles: (p.subtitles || []).filter((s) => s.url).map((s) => ({ lang: s.language_tag || s.language, label: s.label || s.language, url: s.url, default: !!s.default })),
      })),
    };
  },
};
