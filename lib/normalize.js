// Pure normalization and validation helpers for series sources (SeriesJeen V2 & TVMaze fallback)

export const isSafeId = (v) => /^[a-zA-Z0-9_-]{1,64}$/.test(String(v ?? ''));
export const isNumericId = (v) => /^\d{1,12}$/.test(String(v ?? ''));

export function stripHtml(html) {
  if (!html) return null;
  return String(html)
    .replace(/<\/?(?:p|div|br|li|h[1-6]|tr|blockquote)[^>]*>/gi, ' ')
    .replace(/<[^>]+>/g, '')
    .replace(/&nbsp;/g, ' ')
    .replace(/&amp;/g, '&')
    .replace(/&lt;/g, '<')
    .replace(/&gt;/g, '>')
    .replace(/&quot;/g, '"')
    .replace(/&#39;/g, "'")
    .replace(/\s+/g, ' ')
    .trim() || null;
}

export function sanitizeHttpUrl(url) {
  if (!url) return null;
  try {
    const u = new URL(String(url));
    if (u.protocol === 'https:' || u.protocol === 'http:') return u.toString();
  } catch {
    return null;
  }
  return null;
}

export function toSeries(r) {
  return {
    id: r.id,
    seriesId: r.series_id ?? null,
    platformId: r.platform_id ?? null,
    platformName: r.platform_name ?? null,
    title: r.title || '',
    description: r.description || null,
    poster: sanitizeHttpUrl(r.poster),
    posterExpires: r.poster_expires_at || null,
    totalEpisodes: r.episode_count ?? null,
    available: r.episodes_available ?? null,
    genres: Array.isArray(r.genres) ? r.genres : [],
    thaiSub: !!r.thai_sub,
    thaiDub: !!r.thai_dub,
    updatedAt: r.updated_at || null,
  };
}

export function slugifyPlatform(name) {
  return String(name || 'other')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '') || 'other';
}

export function mapTvmazeShow(show) {
  const platformName = show?.webChannel?.name || show?.network?.name || 'TV Series';
  const platformId = slugifyPlatform(platformName);
  const year = show?.premiered ? Number(String(show.premiered).slice(0, 4)) || null : null;
  return {
    id: show.id,
    seriesId: show.id,
    platformId,
    platformName,
    title: show.name || '',
    description: stripHtml(show.summary),
    poster: sanitizeHttpUrl(show.image?.original || show.image?.medium),
    posterExpires: null,
    totalEpisodes: null,
    available: null,
    genres: Array.isArray(show.genres) && show.genres.length ? show.genres : ['Drama'],
    thaiSub: false,
    thaiDub: false,
    rating: show.rating?.average ?? null,
    year,
    updatedAt: show.updated ? new Date(show.updated * 1000).toISOString() : null,
  };
}

export function groupTvmazePlatforms(shows) {
  const counts = new Map();
  for (const s of shows) {
    const cur = counts.get(s.platformId) || { id: s.platformId, name: s.platformName, image: null, count: 0 };
    cur.count += 1;
    counts.set(s.platformId, cur);
  }
  return Array.from(counts.values())
    .sort((a, b) => b.count - a.count)
    .slice(0, 10);
}
