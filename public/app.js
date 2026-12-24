'use strict';

var $ = function (s) { return document.querySelector(s); };
function esc(s) {
  return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) {
    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
  });
}
function safeUrl(u) {
  if (!u || typeof u !== 'string') return '';
  return /^https?:\/\//i.test(u) || u.startsWith('/') ? u : '';
}
function toast(m) {
  var t = $('#toast');
  t.textContent = m;
  t.classList.add('on');
  clearTimeout(toast.h);
  toast.h = setTimeout(function () { t.classList.remove('on'); }, 2400);
}

var I = {
  home: '<path d="M3 11 12 3l9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" fill="currentColor"/>',
  play: '<path d="M7 4v16l13-8z" fill="currentColor"/>',
  star: '<path d="m12 2 3 6.5 7 .8-5.2 4.8 1.4 7-6.2-3.5-6.2 3.5 1.4-7L2 9.3l7-.8z" fill="currentColor"/>',
  clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  gear: '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
  search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
  user: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
  menu: '<path d="M4 7h16M4 12h16M4 17h16"/>',
  x: '<path d="M6 6l12 12M18 6 6 18"/>',
  l: '<path d="m15 5-7 7 7 7"/>',
  r: '<path d="m9 5 7 7-7 7"/>',
  heart: '<path d="M12 21s-8-5.2-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 5.8-8 11-8 11z"/>',
  eye: '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
  sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5 19 19M19 5l-1.5 1.5M6.5 17.5 5 19"/>',
  moon: '<path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z"/>',
  mic: '<rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10a7 7 0 0 0 14 0M12 17v5M8 22h8"/>',
};
function ic(n, s, f) {
  return '<svg width="' + (s || 24) + '" height="' + (s || 24) + '" viewBox="0 0 24 24" fill="' + (f ? 'currentColor' : 'none') + '" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + I[n] + '</svg>';
}
var LOGO = '<svg width="42" height="42" viewBox="0 0 48 48" aria-hidden="true"><defs><linearGradient id="lg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#F0384F"/><stop offset="1" stop-color="#FF6B81"/></linearGradient></defs><rect x="4" y="4" width="40" height="40" rx="12" fill="url(#lg)"/><path d="M19 14 34 24 19 34z" fill="#fff"/></svg>';

function ls(k, v) {
  try {
    if (v === undefined) return JSON.parse(localStorage.getItem(k));
    localStorage.setItem(k, JSON.stringify(v));
  } catch (e) {}
}
var R = document.documentElement;
function ct() { return R.getAttribute('data-theme') || (matchMedia('(prefers-color-scheme:dark)').matches ? 'dark' : 'light'); }
var tv = ls('bl-t');
if (tv) R.setAttribute('data-theme', tv);

var authToken = null;
var U = null;
var mode = 'in';
var tab = 'home';
var plat = 'all';
var view = null;
var hi = 0;
var timer = null;
var booting = true;

var catalogLoading = false;
var catalogError = '';
var HERO = [];
var THAI_DUB_REC = [];
var ROWS = [];
var PL = [];
var ALL_SERIES = [];
var BY_ID = Object.create(null);
var P = { fav: [], hist: [] };
var pvData = { platform: null, name: '', items: [], page: 1, totalPages: 1, loading: false, error: '', total: 0 };
var dubData = {
  platform: 'all',
  sort: 'latest',
  q: '',
  platforms: [],
  items: [],
  page: 1,
  totalPages: 1,
  total: 0,
  loading: false,
  error: '',
  loadedOnce: false,
};

function rememberSeries(list) {
  (list || []).forEach(function (s) {
    if (!s || s.id == null) return;
    var key = String(s.id);
    var prev = BY_ID[key] || {};
    var merged = Object.assign({}, prev, s);
    if (!s.platformName && prev.platformName) merged.platformName = prev.platformName;
    if ((!s.poster || !s.poster.length) && prev.poster) merged.poster = prev.poster;
    BY_ID[key] = merged;
  });
}
function ser(id) {
  return BY_ID[String(id)] ||
    P.fav.find(function (s) { return String(s.id) === String(id); }) ||
    P.hist.find(function (s) { return String(s.id) === String(id); }) ||
    null;
}
function bg(s) {
  var idNum = parseInt(String(s && s.id ? s.id : 1), 10) || 1;
  var h = (idNum * 47) % 360;
  return 'linear-gradient(155deg,hsl(' + h + ',55%,42%),hsl(' + ((h + 40) % 360) + ',50%,18%))';
}

function api(path, opts) {
  opts = opts || {};
  var headers = Object.assign({ 'X-Requested-With': 'fetch' }, opts.headers || {});
  if (authToken) headers.Authorization = 'Bearer ' + authToken;
  if (opts.body && !headers['Content-Type']) headers['Content-Type'] = 'application/json';
  return fetch(path, {
    method: opts.method || 'GET',
    headers: headers,
    credentials: 'same-origin',
    body: opts.body ? JSON.stringify(opts.body) : undefined,
  }).then(function (res) {
    return res.json().catch(function () { return { success: false, error: 'invalid_response' }; }).then(function (data) {
      if (res.status === 401 && U) {
        authToken = null;
        U = null;
        draw();
      }
      if (!res.ok) {
        var err = new Error(data.error || ('HTTP ' + res.status));
        err.status = res.status;
        err.data = data;
        throw err;
      }
      return data;
    });
  });
}

function loadHome() {
  catalogLoading = true;
  catalogError = '';
  draw();
  return Promise.all([
    api('/api/public/home'),
    api('/api/public/prefs').catch(function () { return { fav: [], hist: [] }; }),
  ]).then(function (res) {
    var homeRes = res[0];
    var prefsRes = res[1];
    ROWS = Array.isArray(homeRes.rows) ? homeRes.rows : [];
    PL = Array.isArray(homeRes.platforms) && homeRes.platforms.length
      ? homeRes.platforms
      : ROWS.map(function (r) { return r.platform; }).filter(Boolean);
    HERO = Array.isArray(homeRes.featured) ? homeRes.featured : [];
    THAI_DUB_REC = Array.isArray(homeRes.thaiDubRecommended) ? homeRes.thaiDubRecommended : [];
    ALL_SERIES = [];
    BY_ID = Object.create(null);
    ROWS.forEach(function (r) {
      rememberSeries(r.items);
      (r.items || []).forEach(function (it) {
        if (!ALL_SERIES.some(function (x) { return String(x.id) === String(it.id); })) {
          ALL_SERIES.push(it);
        }
      });
    });
    rememberSeries(THAI_DUB_REC);
    rememberSeries(HERO);
    P = {
      fav: Array.isArray(prefsRes.fav) ? prefsRes.fav : [],
      hist: Array.isArray(prefsRes.hist) ? prefsRes.hist : [],
    };
    rememberSeries(P.fav);
    rememberSeries(P.hist);
    hi = 0;
    catalogLoading = false;
    draw();
  }).catch(function (err) {
    catalogLoading = false;
    catalogError = mapApiError(err.message);
    draw();
  });
}

function loadThaiDub(opts) {
  opts = opts || {};
  var append = Boolean(opts.append);
  if (opts.platform !== undefined) dubData.platform = opts.platform;
  if (opts.sort !== undefined) dubData.sort = opts.sort;
  if (opts.q !== undefined) dubData.q = opts.q;
  var nextPage = append ? dubData.page + 1 : 1;

  dubData.loading = true;
  dubData.error = '';
  if (!append) dubData.items = [];
  draw();

  var qs = '?platform=' + encodeURIComponent(dubData.platform) +
    '&page=' + nextPage +
    '&limit=50' +
    '&sort=' + encodeURIComponent(dubData.sort) +
    (dubData.q ? '&q=' + encodeURIComponent(dubData.q) : '');

  return api('/api/public/thai-dub' + qs)
    .then(function (res) {
      var list = Array.isArray(res.data) ? res.data : [];
      rememberSeries(list);
      dubData.platforms = Array.isArray(res.platforms) ? res.platforms : dubData.platforms;
      if (append) {
        var existing = Object.create(null);
        dubData.items.forEach(function (x) { existing[String(x.id)] = true; });
        list.forEach(function (x) {
          if (!existing[String(x.id)]) dubData.items.push(x);
        });
      } else {
        dubData.items = list;
      }
      dubData.page = res.page || nextPage;
      dubData.totalPages = res.totalPages || 1;
      dubData.total = res.total || dubData.items.length;
      dubData.loading = false;
      dubData.loadedOnce = true;
      draw();
    })
    .catch(function (err) {
      dubData.loading = false;
      dubData.error = mapApiError(err.message);
      draw();
    });
}

function mapApiError(code) {
  if (code === 'upstream_not_configured') return 'ระบบกำลังปรับปรุง กรุณาลองใหม่ภายหลัง';
  if (code === 'busy_try_later') return 'ระบบกำลังหนาแน่น กรุณาลองใหม่สักครู่';
  if (code === 'upstream_error') return 'ไม่สามารถโหลดข้อมูลซีรีส์ได้ในขณะนี้';
  if (code === 'not_found') return 'ไม่พบข้อมูลที่ต้องการ';
  if (code === 'invalid_credentials') return 'อีเมลหรือรหัสผ่านไม่ถูกต้อง';
  if (code === 'email_taken') return 'อีเมลนี้สมัครแล้ว';
  if (code === 'invalid_input') return 'กรุณากรอกอีเมลและรหัสผ่านให้ถูกต้อง';
  return 'เกิดข้อผิดพลาด (' + esc(code) + ')';
}

function savePrefs() {
  if (!U) return;
  api('/api/public/prefs', {
    method: 'POST',
    body: { fav: P.fav, hist: P.hist },
  }).catch(function () {});
}

function isFav(id) {
  return P.fav.some(function (x) { return String(x.id) === String(id); });
}

function toggleFav(id) {
  var idx = P.fav.findIndex(function (x) { return String(x.id) === String(id); });
  if (idx > -1) {
    P.fav.splice(idx, 1);
    toast('นำออกจากรายการโปรดแล้ว');
  } else {
    var item = ser(id);
    if (!item) return;
    P.fav.unshift({
      id: item.id,
      title: item.title,
      poster: item.poster || null,
      platformId: item.platformId || null,
      platformName: item.platformName || null,
      genres: item.genres || [],
      totalEpisodes: item.totalEpisodes || null,
      year: item.year || null,
      description: item.description || null,
    });
    toast('เพิ่มในรายการโปรดแล้ว');
  }
  savePrefs();
}

function addHistory(item) {
  if (!item || item.id == null) return;
  P.hist = [{
    id: item.id,
    title: item.title,
    poster: item.poster || null,
    platformId: item.platformId || null,
    platformName: item.platformName || null,
    genres: item.genres || [],
    totalEpisodes: item.totalEpisodes || null,
    year: item.year || null,
    description: item.description || null,
  }].concat(P.hist.filter(function (x) { return String(x.id) !== String(item.id); })).slice(0, 30);
  savePrefs();
}

function openPlatformView(platformId, platformName) {
  view = { p: platformId, name: platformName || platformId };
  pvData = { platform: platformId, name: platformName || platformId, items: [], page: 1, totalPages: 1, total: 0, loading: true, error: '' };
  draw();
  window.scrollTo(0, 0);
  loadPlatformPage(platformId, 1, false);
}

function loadPlatformPage(platformId, page, append) {
  pvData.loading = true;
  pvData.error = '';
  draw();
  api('/api/public/series?platform=' + encodeURIComponent(platformId) + '&page=' + page + '&limit=50')
    .then(function (res) {
      var list = Array.isArray(res.data) ? res.data : [];
      rememberSeries(list);
      pvData.items = append ? pvData.items.concat(list) : list;
      pvData.page = res.page || page;
      pvData.totalPages = res.totalPages || 1;
      pvData.total = res.total || pvData.items.length;
      pvData.loading = false;
      draw();
    })
    .catch(function (err) {
      pvData.loading = false;
      pvData.error = mapApiError(err.message);
      draw();
    });
}

function logout() {
  api('/api/auth/logout', { method: 'POST' }).catch(function () {});
  authToken = null;
  U = null;
  clearInterval(timer);
  closeM();
  draw();
}

function sumEpisodes(list) {
  return (list || []).reduce(function (acc, s) {
    return acc + (Number(s.available || s.totalEpisodes) || 0);
  }, 0);
}

function formatNum(n) {
  return (Number(n) || 0).toLocaleString('th-TH');
}

/* ---- views ---- */
function card(s) {
  var f = isFav(s.id);
  var posterUrl = safeUrl(s.poster);
  var epCount = s.available || s.totalEpisodes;
  var epLabel = epCount ? epCount + ' ตอน' : (s.year ? String(s.year) : (s.platformName || 'ซีรีส์'));
  var genreLabel = (s.genres && s.genres[0]) ? s.genres[0] : (s.platformName || 'แนะนำ');
  return '<div class="cd">' +
    '<div class="po" style="background:' + bg(s) + '">' +
      (posterUrl ? '<img src="' + esc(posterUrl) + '" alt="' + esc(s.title) + '" loading="lazy">' : '') +
      '<button class="cd-open" data-d="' + esc(s.id) + '" aria-label="ดูรายละเอียด ' + esc(s.title) + '"></button>' +
      '<button class="hb' + (f ? ' on' : '') + '" data-fv="' + esc(s.id) + '" aria-label="' + (f ? 'นำออกจากรายการโปรด: ' : 'เพิ่มรายการโปรด: ') + esc(s.title) + '">' + ic('heart', 22, f) + '</button>' +
      '<span class="ep">' + esc(epLabel) + '</span>' +
      (s.thaiDub ? '<span class="dub">พากย์ไทย</span>' : '') +
      '<span class="pt">' + esc(s.title) + '</span>' +
      '<span class="pl" aria-hidden="true">' + ic('play', 16, 1) + '</span>' +
    '</div>' +
    '<button data-d="' + esc(s.id) + '" class="cd-btn"><b>' + esc(s.title) + '</b><span class="gc">' + esc(genreLabel) + '</span></button>' +
  '</div>';
}

function gridv(list, msg) {
  return list && list.length ? '<div class="grid">' + list.map(card).join('') + '</div>' : '<p class="empty">' + msg + '</p>';
}

function sh(t, sub, moreId, moreName, isDubLink) {
  var btn = '';
  if (isDubLink) btn = '<button data-t="dub">ดูทั้งหมด ›</button>';
  else if (moreId) btn = '<button data-pv="' + esc(moreId) + '" data-pvn="' + esc(moreName || t) + '">ดูทั้งหมด ›</button>';
  return '<div class="sec"><h3>' + esc(t) + (sub ? ' <span>' + esc(sub) + '</span>' : '') + '</h3>' + btn + '</div>';
}

function home() {
  if (catalogLoading) {
    return '<div class="wrap"><div class="loader"><div class="sp"></div>กำลังดึงข้อมูลซีรีส์พากย์ไทยแนะนำ...</div></div>';
  }
  if (catalogError) {
    return '<div class="wrap"><div class="empty"><p style="margin-bottom:12px">' + esc(catalogError) + '</p><button class="b p" data-a="reload">ลองดึงข้อมูลใหม่</button></div></div>';
  }

  var heroItems = HERO.length ? HERO : ALL_SERIES.slice(0, 4);
  var hero = heroItems.length
    ? '<div class="hero" id="hero">' +
        heroItems.map(function (s, i) {
          var poster = safeUrl(s.poster);
          var tag = (s.thaiDub ? 'พากย์ไทย · ' : '') + (s.platformName || (s.genres && s.genres[0]) || 'แนะนำ');
          return '<div class="sl' + (i === hi ? ' on' : '') + '" style="background:' + bg(s) + '">' +
            (poster ? '<img class="sl-bg" src="' + esc(poster) + '" alt="">' : '') +
            '<span class="tag">' + esc(tag) + '</span>' +
            '<h2>' + esc(s.title) + '</h2>' +
            '<p>' + esc(s.description || 'ซีรีส์ยอดนิยมจาก ' + tag) + '</p>' +
            '<div class="go">' +
              '<button class="b p" data-d="' + esc(s.id) + '">' + ic('play', 18, 1) + 'รับชมเลย</button>' +
              '<button class="b o" data-d="' + esc(s.id) + '" aria-label="รายละเอียด ' + esc(s.title) + '">i</button>' +
            '</div>' +
          '</div>';
        }).join('') +
        (heroItems.length > 1
          ? '<button class="ar l" data-h="-1" aria-label="ก่อนหน้า">' + ic('l') + '</button>' +
            '<button class="ar r" data-h="1" aria-label="ถัดไป">' + ic('r') + '</button>' +
            '<div class="dots">' + heroItems.map(function (_, i) {
              return '<button data-hi="' + i + '" class="' + (i === hi ? 'on' : '') + '" aria-label="สไลด์ ' + (i + 1) + '"><i></i></button>';
            }).join('') + '</div>'
          : '') +
      '</div>'
    : '';

  var chips = '<div class="wrap">' +
    sh('แพลตฟอร์ม') +
    '<div class="chips">' +
      '<button class="chip' + (plat === 'all' ? ' on' : '') + '" data-pl="all">' + ic('home', 18, 1) + 'ทั้งหมด</button>' +
      PL.map(function (p) {
        return '<button class="chip' + (String(plat) === String(p.id) ? ' on' : '') + '" data-pl="' + esc(p.id) + '">' + esc(p.name) + '</button>';
      }).join('') +
    '</div>';

  var dubSection = '';
  if (plat === 'all' && THAI_DUB_REC.length) {
    dubSection = sh('พากย์ไทยแนะนำ', THAI_DUB_REC.length + ' เรื่อง · รวม ' + formatNum(sumEpisodes(THAI_DUB_REC)) + ' ตอน', null, null, true) +
      '<div class="row">' + THAI_DUB_REC.map(card).join('') + '</div>';
  }

  var filteredRows = plat === 'all'
    ? ROWS
    : ROWS.filter(function (r) { return r.platform && String(r.platform.id) === String(plat); });

  var rowsHtml = filteredRows.map(function (r) {
    if (!r.items || !r.items.length) return '';
    return sh(r.platform.name, 'พากย์ไทยจาก ' + r.platform.name, r.platform.id, r.platform.name) +
      '<div class="row">' + r.items.map(card).join('') + '</div>';
  }).join('');

  if (!rowsHtml && !dubSection) {
    rowsHtml = '<p class="empty">ยังไม่มีรายการซีรีส์ในแพลตฟอร์มนี้</p>';
  }

  return hero + chips + dubSection + rowsHtml + '</div>';
}

function dubPage() {
  var plats = dubData.platforms.length ? dubData.platforms : PL;
  var totalEpsLoaded = sumEpisodes(dubData.items);
  var body = '';

  if (dubData.loading && !dubData.items.length) {
    body = '<div class="loader"><div class="sp"></div>กำลังดึงเซ็ทพากย์ไทยแนะนำทั้งหมด...</div>';
  } else if (dubData.error && !dubData.items.length) {
    body = '<div class="empty"><p style="margin-bottom:12px">' + esc(dubData.error) + '</p><button class="b p" data-a="dubreload">ลองใหม่</button></div>';
  } else {
    body = gridv(dubData.items, 'ไม่พบซีรีส์พากย์ไทยที่ตรงกับเงื่อนไข');
    if (dubData.page < dubData.totalPages) {
      body += '<div style="text-align:center;margin-top:18px">' +
        '<button class="b p" data-a="moredub" ' + (dubData.loading ? 'disabled' : '') + '>' +
          (dubData.loading ? 'กำลังโหลดเพิ่ม...' : 'โหลดเพิ่ม (หน้า ' + dubData.page + '/' + dubData.totalPages + ')') +
        '</button></div>';
    }
  }

  return '<div class="wrap">' +
    '<h1>พากย์ไทยแนะนำทั้งหมด</h1>' +
    '<div class="chips" style="margin-top:8px">' +
      '<button class="chip' + (dubData.platform === 'all' ? ' on' : '') + '" data-dpl="all">' + ic('mic', 16) + 'ทุกแพลตฟอร์ม</button>' +
      plats.map(function (p) {
        return '<button class="chip' + (String(dubData.platform) === String(p.id) ? ' on' : '') + '" data-dpl="' + esc(p.id) + '">' + esc(p.name) + '</button>';
      }).join('') +
    '</div>' +
    '<div class="td-tools">' +
      '<input id="tdq" class="td-search" type="search" value="' + esc(dubData.q) + '" placeholder="ค้นหาชื่อเรื่องพากย์ไทย..." aria-label="ค้นหาเรื่องพากย์ไทย">' +
      '<div class="sorts">' +
        '<button class="' + (dubData.sort === 'latest' ? 'on' : '') + '" data-dsort="latest">มาใหม่</button>' +
        '<button class="' + (dubData.sort === 'episodes' ? 'on' : '') + '" data-dsort="episodes">ตอนเยอะสุด</button>' +
        '<button class="' + (dubData.sort === 'title' ? 'on' : '') + '" data-dsort="title">ชื่อเรื่อง</button>' +
      '</div>' +
    '</div>' +
    '<div class="dub-bar">' +
      '<div class="dub-stats">โหลดแล้ว <b>' + formatNum(dubData.items.length) + '</b>' +
        (dubData.total > dubData.items.length ? ' จาก <b>' + formatNum(dubData.total) + '</b>' : '') +
        ' เรื่อง · รวม <b>' + formatNum(totalEpsLoaded) + '</b> ตอน</div>' +
      '<button class="b g" data-a="dubreload">รีเฟรช</button>' +
    '</div>' +
    body +
  '</div>';
}

function allGenres() {
  var map = Object.create(null);
  ALL_SERIES.concat(dubData.items || []).forEach(function (s) {
    (s.genres || []).forEach(function (g) {
      if (g) map[g] = (map[g] || 0) + 1;
    });
  });
  return Object.keys(map).sort(function (a, b) { return map[b] - map[a]; });
}

function cats() {
  var genres = allGenres();
  var pool = [];
  var seen = Object.create(null);
  ALL_SERIES.concat(dubData.items || []).forEach(function (s) {
    if (!seen[String(s.id)]) { seen[String(s.id)] = true; pool.push(s); }
  });
  var activeGenre = view && view.g ? view.g : (genres[0] || '');
  var list = activeGenre
    ? pool.filter(function (s) { return (s.genres || []).indexOf(activeGenre) > -1; })
    : [];
  return '<div class="wrap"><h1>หมวดหมู่</h1>' +
    (genres.length
      ? '<div class="chips">' + genres.map(function (g) {
          return '<button class="chip' + (activeGenre === g ? ' on' : '') + '" data-g="' + esc(g) + '">' + esc(g) + '</button>';
        }).join('') + '</div>' + gridv(list, 'ไม่มีรายการในหมวดนี้')
      : '<p class="empty">ยังไม่มีข้อมูลหมวดหมู่</p>') +
  '</div>';
}

function favs() {
  return '<div class="wrap"><h1>รายการโปรด</h1>' +
    gridv(P.fav, 'ยังไม่มีรายการโปรด กดรูปหัวใจที่โปสเตอร์เพื่อเพิ่ม') +
  '</div>';
}

function hist() {
  return '<div class="wrap"><div class="sec"><h3>ประวัติการดู</h3>' +
    (P.hist.length ? '<button data-a="ch">ล้างประวัติ</button>' : '') +
  '</div>' + gridv(P.hist, 'ยังไม่มีประวัติการดู') + '</div>';
}

function sets() {
  return '<div class="wrap"><h1>ตั้งค่า</h1>' +
    '<div class="card" style="padding:4px 16px;margin-top:12px">' +
      '<div class="st"><div><b>บัญชี</b><p style="color:var(--muted)">' + esc(U.email) + '</p></div></div>' +
      '<div class="st"><div><b>ธีม</b><p style="color:var(--muted)">' + (ct() === 'dark' ? 'โหมดมืด' : 'โหมดสว่าง') + '</p></div><button class="b g" data-a="th">' + ic(ct() === 'dark' ? 'moon' : 'sun', 18) + 'สลับธีม</button></div>' +
      '<div class="st" style="border:0"><div><b>ออกจากระบบ</b></div><button class="b p" data-a="lo">ออกจากระบบ</button></div>' +
    '</div></div>';
}

function pv() {
  var body = '';
  if (pvData.loading && !pvData.items.length) {
    body = '<div class="loader"><div class="sp"></div>กำลังโหลดรายการ...</div>';
  } else if (pvData.error) {
    body = '<p class="empty">' + esc(pvData.error) + '</p>';
  } else {
    body = '<div class="dub-bar"><div class="dub-stats">โหลดแล้ว <b>' + formatNum(pvData.items.length) + '</b>' +
      (pvData.total > pvData.items.length ? ' จาก <b>' + formatNum(pvData.total) + '</b>' : '') +
      ' เรื่อง · รวม <b>' + formatNum(sumEpisodes(pvData.items)) + '</b> ตอน</div></div>' +
      gridv(pvData.items, 'ไม่มีรายการ');
    if (pvData.page < pvData.totalPages) {
      body += '<div style="text-align:center;margin-top:18px"><button class="b p" data-a="morepv" ' + (pvData.loading ? 'disabled' : '') + '>' + (pvData.loading ? 'กำลังโหลด...' : 'โหลดเพิ่ม (หน้า ' + pvData.page + '/' + pvData.totalPages + ')') + '</button></div>';
    }
  }
  return '<div class="wrap"><div class="sec"><h3>' + esc(pvData.name || view.p) + '</h3><button data-a="bk">‹ กลับ</button></div>' + body + '</div>';
}

var NAV = [
  ['home', 'หน้าหลัก', 'home'],
  ['dub', 'พากย์ไทย', 'mic'],
  ['cats', 'หมวดหมู่', 'play'],
  ['fav', 'รายการโปรด', 'star'],
  ['hist', 'ประวัติการดู', 'clock'],
];

function gate() {
  var reg = mode === 'up';
  $('#root').innerHTML = '<div class="gate"><div class="card gb">' +
    '<div class="logo" style="justify-content:center;margin:0">' + LOGO + '<div>Bannlai<small>Series</small></div></div>' +
    '<p style="text-align:center;color:var(--muted);margin-top:8px">เข้าสู่ระบบเพื่อรับชมแบบเต็มรูปแบบ</p>' +
    '<div class="tabs">' +
      '<button class="' + (reg ? '' : 'on') + '" data-m="in">เข้าสู่ระบบ</button>' +
      '<button class="' + (reg ? 'on' : '') + '" data-m="up">สมัครสมาชิก</button>' +
    '</div>' +
    '<div class="fl"><input id="em" type="email" placeholder="อีเมลของคุณ" autocomplete="email" aria-label="อีเมล"></div>' +
    '<div class="fl"><input id="pw" type="password" placeholder="รหัสผ่านของคุณ" autocomplete="' + (reg ? 'new' : 'current') + '-password" aria-label="รหัสผ่าน"><button class="ib" data-a="eye" aria-label="แสดง/ซ่อนรหัสผ่าน">' + ic('eye') + '</button></div>' +
    (reg ? '<div class="fl"><input id="pw2" type="password" placeholder="ยืนยันรหัสผ่าน" autocomplete="new-password" aria-label="ยืนยันรหัสผ่าน"></div>' : '<div class="ck"><label><input type="checkbox" id="kp" checked>จดจำฉันไว้</label><button data-a="fg">ลืมรหัสผ่าน?</button></div>') +
    '<p class="err" id="er" role="alert"></p>' +
    '<button class="b p" id="go" style="width:100%;justify-content:center">' + (reg ? 'สมัครสมาชิก' : 'เข้าสู่ระบบ') + '</button>' +
    '<div class="or">หรือ</div>' +
    '<div class="so"><button data-a="oa">เข้าสู่ระบบด้วย Google</button><button data-a="oa">เข้าสู่ระบบด้วย LINE</button></div>' +
    '<p class="note" style="margin-bottom:0">ต้องเข้าสู่ระบบก่อนจึงจะเห็นเนื้อหาทั้งหมด</p>' +
  '</div></div>';
  $('#go').onclick = submitAuth;
  $('#root').onkeydown = function (e) { if (e.key === 'Enter') submitAuth(); };
}

function submitAuth() {
  var email = $('#em').value.trim().toLowerCase();
  var pw = $('#pw').value;
  var er = $('#er');
  var go = $('#go');
  var reg = mode === 'up';
  er.textContent = '';

  if (!/^\S+@\S+\.\S+$/.test(email)) { er.textContent = 'กรุณากรอกอีเมลให้ถูกต้อง'; return; }
  if (pw.length < 6) { er.textContent = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร'; return; }
  if (reg && pw !== $('#pw2').value) { er.textContent = 'รหัสผ่านไม่ตรงกัน'; return; }

  go.disabled = true;
  go.textContent = reg ? 'กำลังสมัครสมาชิก...' : 'กำลังเข้าสู่ระบบ...';

  var endpoint = reg ? '/api/auth/register' : '/api/auth/login';
  var payload = reg ? { email: email, password: pw } : { email: email, password: pw, remember: $('#kp').checked };

  api(endpoint, { method: 'POST', body: payload })
    .then(function (data) {
      authToken = data.token || null;
      U = data.user || { email: email };
      if (reg) toast('สมัครสมาชิกสำเร็จ');
      return loadHome();
    })
    .catch(function (err) {
      er.textContent = mapApiError(err.message);
      go.disabled = false;
      go.textContent = reg ? 'สมัครสมาชิก' : 'เข้าสู่ระบบ';
    });
}

function draw() {
  if (booting) {
    $('#root').innerHTML = '<div class="gate"><div class="loader"><div class="sp"></div>กำลังเตรียมระบบ...</div></div>';
    return;
  }
  if (!U) {
    gate();
    return;
  }
  var body = ({ home: home, dub: dubPage, cats: cats, fav: favs, hist: hist, set: sets }[tab] || home)();
  if (view && view.p) body = pv();
  var nav = function (c) {
    return NAV.map(function (n) {
      return '<button data-t="' + n[0] + '" class="' + (n[0] === tab && !(view && view.p) ? 'on' : '') + '">' +
        (c ? ic(n[2], 24, n[0] === 'home' || n[0] === 'cats' || n[0] === 'fav') : '') +
        n[1] + '</button>';
    }).join('');
  };
  $('#root').innerHTML = '<header><div class="wrap hd"><div class="logo">' + LOGO + '<div>Bannlai<small>Series</small></div></div><div class="top">' + nav(0) + '</div><button class="ib" data-a="sr" aria-label="ค้นหา">' + ic('search') + '</button><button class="ib" data-t="set" aria-label="ตั้งค่าและโปรไฟล์">' + ic('user') + '</button><button class="ib" data-a="mn" aria-label="เมนู">' + ic('menu') + '</button></div></header><main>' + body + '</main><nav class="bn">' + nav(1) + '</nav>';
  var tdq = $('#tdq');
  if (tdq) {
    var h;
    tdq.oninput = function () {
      var v = this.value.trim();
      clearTimeout(h);
      h = setTimeout(function () {
        loadThaiDub({ q: v, append: false });
      }, 450);
    };
  }
  clearInterval(timer);
  var heroCount = HERO.length || Math.min(4, ALL_SERIES.length);
  if (tab === 'home' && !(view && view.p) && heroCount > 1) {
    timer = setInterval(function () { slide(1); }, 5500);
  }
}

function slide(d) {
  var heroCount = HERO.length || Math.min(4, ALL_SERIES.length);
  if (!heroCount) return;
  hi = (hi + d + heroCount) % heroCount;
  document.querySelectorAll('.sl').forEach(function (e, i) { e.classList.toggle('on', i === hi); });
  document.querySelectorAll('.dots button').forEach(function (e, i) { e.classList.toggle('on', i === hi); });
}

/* ---- modals ---- */
function openM(h, w) {
  $('#ov').innerHTML = '<div class="md' + (w ? ' w' : '') + '" role="dialog" aria-modal="true">' + h + '</div>';
  $('#ov').classList.add('on');
}
function closeM() {
  $('#ov').classList.remove('on');
  $('#ov').innerHTML = '';
}
var XB = '<button class="ib x" data-a="x" aria-label="ปิด" style="background:rgba(0,0,0,.45);color:#fff">' + ic('x') + '</button>';

function renderDetailModal(s, loadingEps, epError) {
  var poster = safeUrl(s.poster);
  var eps = Array.isArray(s.episodes) ? s.episodes : [];
  var epCount = s.available || s.totalEpisodes || eps.length;
  var tags = [];
  if (s.platformName) tags.push(s.platformName);
  if (s.thaiDub) tags.push('พากย์ไทย');
  if (s.thaiSub) tags.push('ซับไทย');
  (s.genres || []).forEach(function (g) { tags.push(g); });
  if (s.year) tags.push(String(s.year));
  if (epCount) tags.push(epCount + ' ตอน');

  var epsHtml = '';
  if (loadingEps) {
    epsHtml = '<div style="padding:18px 0;text-align:center;color:var(--muted)"><div class="sp"></div>กำลังโหลดรายการตอนทั้งหมด...</div>';
  } else if (epError) {
    epsHtml = '<p class="empty" style="padding:16px 0">' + esc(epError) + '</p>';
  } else if (eps.length) {
    epsHtml = '<div class="eps">' + eps.map(function (ep) {
      var n = ep.number;
      var tip = ep.name || ('ตอนที่ ' + n + (ep.parts > 1 ? ' (' + ep.parts + ' พาร์ท)' : ''));
      return '<button data-pe="' + esc(s.id) + ':' + esc(n) + '" title="' + esc(tip) + '">' + esc(n) + '</button>';
    }).join('') + '</div>';
  } else {
    epsHtml = '<p class="empty" style="padding:16px 0">ยังไม่มีรายการตอนให้รับชม</p>';
  }

  var firstEp = eps.length ? eps[0].number : 1;
  openM(XB + '<div class="det">' +
    '<div class="cv" style="background:' + bg(s) + '">' +
      (poster ? '<img src="' + esc(poster) + '" alt="' + esc(s.title) + '">' : '') +
      '<span>' + esc(s.title) + '</span>' +
    '</div>' +
    '<div class="in">' +
      '<div class="meta">' + tags.map(function (t) { return '<span>' + esc(t) + '</span>'; }).join('') + '</div>' +
      '<p class="ds" id="ds">' + esc(s.description || 'ไม่มีคำอธิบายเรื่องย่อ') + '</p>' +
      '<button style="color:var(--accent);font-weight:600;min-height:44px" data-a="more">อ่านเพิ่ม</button>' +
      '<div class="go" style="margin:6px 0">' +
        '<button class="b p" data-pe="' + esc(s.id) + ':' + esc(firstEp) + '">' + ic('play', 18, 1) + 'รับชมตอนที่ ' + esc(firstEp) + '</button>' +
        '<button class="b g" data-fv="' + esc(s.id) + '">' + (isFav(s.id) ? 'นำออกจากโปรด' : 'เพิ่มในโปรด') + '</button>' +
      '</div>' +
      '<h3 style="margin-top:14px">รายการตอนทั้งหมด' + (eps.length ? ' (' + eps.length + ' ตอน)' : '') + '</h3>' + epsHtml +
    '</div></div>', 1);
}

function detail(id) {
  var cached = ser(id) || { id: id, title: 'กำลังโหลด...', genres: [] };
  renderDetailModal(cached, true, '');
  api('/api/public/series/' + encodeURIComponent(id))
    .then(function (data) {
      rememberSeries([data]);
      var merged = ser(id) || data;
      if ($('#ov.on')) renderDetailModal(merged, false, '');
    })
    .catch(function (err) {
      if ($('#ov.on')) renderDetailModal(cached, false, mapApiError(err.message));
    });
}

function renderVideoPart(parts, idx) {
  var pvEl = $('#pv');
  if (!pvEl || !parts[idx]) return;
  var part = parts[idx];
  var videoUrl = safeUrl(part.url);
  var tracks = (part.subtitles || []).map(function (sub) {
    var subUrl = '/api/public/sub?u=' + encodeURIComponent(sub.url);
    return '<track kind="subtitles" src="' + esc(subUrl) + '" srclang="' + esc(sub.lang || 'th') + '" label="' + esc(sub.label || sub.lang || 'ซับไตเติล') + '"' + (sub.default ? ' default' : '') + '>';
  }).join('');
  pvEl.innerHTML = videoUrl
    ? '<video id="vp" controls autoplay playsinline preload="metadata" crossorigin="anonymous"><source src="' + esc(videoUrl) + '">' + tracks + '</video>'
    : '<div class="pv-msg">ไม่พบลิงก์วิดีโอสำหรับพาร์ทนี้</div>';
  document.querySelectorAll('.parts button').forEach(function (b, i) {
    b.classList.toggle('on', i === idx);
  });
}

function player(id, n) {
  var s = ser(id) || { id: id, title: 'ซีรีส์' };
  addHistory(s);

  function load() {
    openM(XB + '<div class="pv" id="pv"><div class="pv-msg"><div class="sp"></div>กำลังเตรียมวิดีโอ...</div></div>' +
      '<div style="padding:14px"><b>' + esc(s.title) + '</b><p id="epmeta" style="color:var(--muted)">ตอนที่ ' + esc(n) + '</p><div class="parts" id="parts"></div></div>', 1);

    api('/api/public/episodes/' + encodeURIComponent(id) + '-' + encodeURIComponent(n) + '/play', { method: 'POST' })
      .then(function (data) {
        var pvEl = $('#pv');
        if (!pvEl) return;
        var epMeta = $('#epmeta');
        if (epMeta && data.episodeName) {
          epMeta.textContent = 'ตอนที่ ' + n + ' — ' + data.episodeName;
        }
        if (Array.isArray(data.parts) && data.parts.length > 0) {
          var partsEl = $('#parts');
          if (partsEl && data.parts.length > 1) {
            partsEl.innerHTML = data.parts.map(function (p, i) {
              return '<button class="' + (i === 0 ? 'on' : '') + '" data-part="' + i + '">พาร์ท ' + esc(p.part || (i + 1)) + '</button>';
            }).join('');
            partsEl.onclick = function (e) {
              var b = e.target.closest('button[data-part]');
              if (b) renderVideoPart(data.parts, +b.dataset.part);
            };
          }
          renderVideoPart(data.parts, 0);
        } else {
          var bgImg = safeUrl(data.image || s.poster);
          pvEl.innerHTML = (bgImg ? '<img class="pv-bg" src="' + esc(bgImg) + '" alt="">' : '') +
            '<div class="pv-msg">' +
              '<p style="font-weight:700;font-size:17px;margin-bottom:8px">' + esc(data.episodeName || ('ตอนที่ ' + n)) + '</p>' +
              (data.summary ? '<p style="font-size:13px;color:#e4e4ec;margin-bottom:10px">' + esc(data.summary) + '</p>' : '') +
              '<p style="font-size:13px;color:#ffd2d8;margin-bottom:12px">ยังไม่มีไฟล์วิดีโอสำหรับตอนนี้</p>' +
              '<button class="b p" data-a="rt">ลองใหม่</button>' +
            '</div>';
          var rt = pvEl.querySelector('[data-a="rt"]');
          if (rt) rt.onclick = load;
        }
      })
      .catch(function (err) {
        var pvEl = $('#pv');
        if (!pvEl) return;
        pvEl.innerHTML = '<div class="pv-msg"><p style="margin-bottom:10px">ไม่สามารถโหลดวิดีโอได้</p><p style="color:#ccc;font-size:13px;margin-bottom:12px">' + esc(mapApiError(err.message)) + '</p><button class="b p" data-a="rt">ลองใหม่</button></div>';
        var rt = pvEl.querySelector('[data-a="rt"]');
        if (rt) rt.onclick = load;
      });
  }
  load();
}

function search() {
  openM(XB + '<div style="padding:16px"><div class="fl" style="margin:0 44px 12px 0"><input id="q" type="search" placeholder="ค้นหาซีรีส์..." aria-label="ค้นหา"></div><div id="rs"><p class="empty">พิมพ์ชื่อซีรีส์เพื่อค้นหา</p></div></div>', 1);
  $('#q').focus();
  var h;
  $('#q').oninput = function () {
    clearTimeout(h);
    var v = this.value.trim();
    var rs = $('#rs');
    if (!v) {
      rs.innerHTML = '<p class="empty">พิมพ์ชื่อซีรีส์เพื่อค้นหา</p>';
      return;
    }
    rs.innerHTML = '<div class="loader" style="padding:28px 0"><div class="sp"></div>กำลังค้นหา...</div>';
    h = setTimeout(function () {
      api('/api/public/search?q=' + encodeURIComponent(v))
        .then(function (res) {
          var list = Array.isArray(res.data) ? res.data : [];
          rememberSeries(list);
          if ($('#rs')) $('#rs').innerHTML = gridv(list, 'ไม่พบซีรีส์ที่ตรงกับคำค้นหา');
        })
        .catch(function (err) {
          if ($('#rs')) $('#rs').innerHTML = '<p class="empty">' + esc(mapApiError(err.message)) + '</p>';
        });
    }, 300);
  };
}

/* ---- events ---- */
document.addEventListener('click', function (e) {
  var b = e.target.closest('button');
  if (!b) return;
  var d = b.dataset;
  if (d.m) { mode = d.m; gate(); }
  else if (d.t) {
    tab = d.t;
    view = null;
    closeM();
    draw();
    window.scrollTo(0, 0);
    if (tab === 'dub' && !dubData.loadedOnce && !dubData.loading) {
      loadThaiDub({ platform: 'all', append: false });
    }
  }
  else if (d.pl) { plat = d.pl; draw(); }
  else if (d.dpl) { loadThaiDub({ platform: d.dpl, append: false }); }
  else if (d.dsort) { loadThaiDub({ sort: d.dsort, append: false }); }
  else if (d.pv) { openPlatformView(d.pv, d.pvn); }
  else if (d.g) { view = { g: d.g }; draw(); }
  else if (d.fv) {
    var id = d.fv;
    toggleFav(id);
    if ($('#ov.on')) {
      var cur = ser(id);
      if (cur) renderDetailModal(cur, false, '');
    } else {
      var y = window.scrollY;
      draw();
      window.scrollTo(0, y);
    }
  }
  else if (d.d) { detail(d.d); }
  else if (d.pe) {
    var parts = d.pe.split(':');
    player(parts[0], parts[1]);
  }
  else if (d.h) { slide(+d.h); }
  else if (d.hi != null) { slide(+d.hi - hi); }
  else if (d.a === 'x') { closeM(); }
  else if (d.a === 'sr') { search(); }
  else if (d.a === 'bk') { view = null; draw(); }
  else if (d.a === 'reload') { closeM(); loadHome(); }
  else if (d.a === 'dubreload') { loadThaiDub({ append: false }); }
  else if (d.a === 'moredub') { loadThaiDub({ append: true }); }
  else if (d.a === 'morepv') { loadPlatformPage(pvData.platform, pvData.page + 1, true); }
  else if (d.a === 'th') {
    var t = ct() === 'dark' ? 'light' : 'dark';
    R.setAttribute('data-theme', t);
    ls('bl-t', t);
    draw();
  }
  else if (d.a === 'lo') { logout(); }
  else if (d.a === 'ch') { P.hist = []; savePrefs(); draw(); }
  else if (d.a === 'more') {
    $('#ds').classList.toggle('f');
    b.textContent = $('#ds').classList.contains('f') ? 'ย่อ' : 'อ่านเพิ่ม';
  }
  else if (d.a === 'mn') {
    openM(XB + '<div style="padding:18px"><h3 style="margin-bottom:8px">เมนู</h3>' +
      NAV.map(function (n) { return '<button class="st" style="width:100%;text-align:left" data-t="' + n[0] + '">' + n[1] + '</button>'; }).join('') +
      '<button class="st" style="width:100%;text-align:left" data-t="set">ตั้งค่า</button>' +
      '<button class="st" style="width:100%;text-align:left" data-a="reload">รีเฟรชข้อมูลซีรีส์</button>' +
      '<button class="st" style="width:100%;text-align:left" data-a="th">สลับธีมสว่าง/มืด</button>' +
      '<button class="st" style="width:100%;text-align:left;color:var(--accent);border:0" data-a="lo">ออกจากระบบ</button></div>');
  }
  else if (d.a === 'eye') {
    var i2 = $('#pw');
    var t2 = i2.type === 'password' ? 'text' : 'password';
    i2.type = t2;
    var q = $('#pw2');
    if (q) q.type = t2;
  }
  else if (d.a === 'fg') { toast('ติดต่อผู้ดูแลระบบเพื่อรีเซ็ตรหัสผ่าน'); }
  else if (d.a === 'oa') { toast('เข้าสู่ระบบด้วยอีเมลและรหัสผ่านได้ทันที'); }
});

$('#ov').addEventListener('click', function (e) {
  if (e.target.id === 'ov') closeM();
});
document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape') closeM();
});

var tx = 0;
document.addEventListener('touchstart', function (e) {
  if (e.target.closest('#hero')) tx = e.touches[0].clientX;
}, { passive: true });
document.addEventListener('touchend', function (e) {
  if (!e.target.closest('#hero')) return;
  var dx = e.changedTouches[0].clientX - tx;
  if (Math.abs(dx) > 40) slide(dx < 0 ? 1 : -1);
}, { passive: true });

draw();
api('/api/auth/me')
  .then(function (data) {
    booting = false;
    if (data && data.user) {
      U = data.user;
      return loadHome();
    }
    U = null;
    draw();
  })
  .catch(function () {
    booting = false;
    U = null;
    draw();
  });
