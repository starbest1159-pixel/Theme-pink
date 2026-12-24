import test from 'node:test';
import assert from 'node:assert/strict';
import {
  isSafeId,
  isNumericId,
  stripHtml,
  sanitizeHttpUrl,
  toSeries,
  slugifyPlatform,
  mapTvmazeShow,
  groupTvmazePlatforms,
} from '../lib/normalize.js';
import { sanitizeCard, createStore } from '../lib/store.js';
import { getSupabaseConfig } from '../lib/supabase.js';
import { isThaiDubItem } from '../seriesjeen.js';

test('ID validation allows safe slugs/numbers and blocks traversal', () => {
  assert.equal(isSafeId('12345'), true);
  assert.equal(isSafeId('netflix-us_1'), true);
  assert.equal(isSafeId('../etc/passwd'), false);
  assert.equal(isSafeId(''), false);
  assert.equal(isNumericId('98765'), true);
  assert.equal(isNumericId('98a'), false);
});

test('stripHtml removes markup and decodes basic entities', () => {
  assert.equal(stripHtml('<p>Hello &amp; <b>world</b>!</p>'), 'Hello & world!');
  assert.equal(stripHtml(''), null);
});

test('sanitizeHttpUrl allows http/https and rejects javascript/data schemes', () => {
  assert.equal(sanitizeHttpUrl('https://example.com/poster.jpg'), 'https://example.com/poster.jpg');
  assert.equal(sanitizeHttpUrl('javascript:alert(1)'), null);
  assert.equal(sanitizeHttpUrl('data:text/html,hi'), null);
});

test('toSeries maps SeriesJeen V2 payload safely', () => {
  const s = toSeries({
    id: 42,
    title: 'Sample Drama',
    poster: 'https://cdn.example.com/p.jpg',
    episode_count: 16,
    genres: ['Romance'],
    thai_sub: 1,
    thai_dub: 0,
  });
  assert.equal(s.id, 42);
  assert.equal(s.title, 'Sample Drama');
  assert.equal(s.totalEpisodes, 16);
  assert.equal(s.thaiSub, true);
  assert.equal(s.thaiDub, false);
});

test('mapTvmazeShow and groupTvmazePlatforms normalize TVMaze items', () => {
  const show1 = mapTvmazeShow({
    id: 1,
    name: 'Under the Dome',
    summary: '<p>Dome story</p>',
    genres: ['Drama', 'Sci-Fi'],
    premiered: '2013-06-24',
    network: { name: 'CBS' },
    image: { medium: 'https://static.tvmaze.com/1.jpg' },
    rating: { average: 6.6 },
  });
  const show2 = mapTvmazeShow({
    id: 2,
    name: 'Stranger Things',
    webChannel: { name: 'Netflix' },
    image: { original: 'https://static.tvmaze.com/2.jpg' },
  });
  assert.equal(show1.platformId, slugifyPlatform('CBS'));
  assert.equal(show1.description, 'Dome story');
  assert.equal(show1.year, 2013);
  assert.equal(show2.platformId, 'netflix');
  const platforms = groupTvmazePlatforms([show1, show2, show2]);
  assert.equal(platforms[0].id, 'netflix');
  assert.equal(platforms[0].count, 2);
});

test('sanitizeCard drops invalid URLs and bounds fields', () => {
  const card = sanitizeCard({
    id: 10,
    title: 'Test Show',
    poster: 'javascript:alert(1)',
    genres: ['Action'],
  });
  assert.equal(card.id, 10);
  assert.equal(card.poster, null);
  assert.deepEqual(card.genres, ['Action']);
});

test('createStore falls back immediately for non-PostgreSQL URLs', async () => {
  const s = await createStore('https://example.com');
  assert.equal(s.backend(), 'local');
});

test('getSupabaseConfig resolves URL and keys from env object', () => {
  const cfg = getSupabaseConfig({
    NEXT_PUBLIC_SUPABASE_URL: 'https://demo.supabase.co/',
    NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY: 'pub_key_example',
  });
  assert.equal(cfg.url, 'https://demo.supabase.co');
  assert.equal(cfg.publishableKey, 'pub_key_example');
  assert.equal(cfg.configured, true);

  const fallback = getSupabaseConfig({
    DATABASE_URL: 'https://demo.supabase.co',
    SUPABASE_SERVICE_ROLE_KEY: 'srv_key_example',
  });
  assert.equal(fallback.url, 'https://demo.supabase.co');
  assert.equal(fallback.serviceKey, 'srv_key_example');
});

test('isThaiDubItem detects thai_dub flags and Thai dub titles', () => {
  assert.equal(isThaiDubItem({ title: 'Demo', thaiDub: true }), true);
  assert.equal(isThaiDubItem({ title: 'Demo', thai_dub: true }), true);
  assert.equal(isThaiDubItem({ title: 'ซีรีส์ดัง(พากย์เสียง)', thaiDub: false }), true);
  assert.equal(isThaiDubItem({ title: 'English Sub Only', thaiDub: false }), false);
});
