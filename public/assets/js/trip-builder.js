/* inoutin trip builder: four quick steps, then a day-by-day plan (no framework, no third-party calls). */
(() => {
  'use strict';
  const $ = (id) => document.getElementById(id);
  const card = $('tb');
  if (!card) return;
  const steps = [...card.querySelectorAll('.tb-step')];
  const bars = [...document.querySelectorAll('.tb-steps li')];
  const next = $('next'), back = $('back'), err = $('err');
  const KEY = 'inoutin.trip.v1';

  const S = { step: 0, dest: null, days: 3, start: null, who: null, vibe: [], pace: 'balanced' };
  try { Object.assign(S, JSON.parse(sessionStorage.getItem(KEY) || '{}'), { step: 0 }); } catch (e) { /* storage off */ }
  const save = () => { try { sessionStorage.setItem(KEY, JSON.stringify(S)); } catch (e) { /* ignore */ } };
  let jump = false, ready = false;
  try {
    const p = $('tb-prefill');
    if (p) { const v = JSON.parse(p.textContent); if (v.days) { S.days = v.days; jump = true; } delete v.days; S.dest = v; }
  } catch (e) { /* ignore */ }

  const ICON = {
    solo: '<circle cx="12" cy="7" r="3.2"/><path d="M5.5 21v-2.5a6.5 6.5 0 0113 0V21"/>',
    couple: '<circle cx="8.5" cy="7.5" r="2.8"/><circle cx="16" cy="7.5" r="2.8"/><path d="M3 20v-1.5A5.5 5.5 0 0113.5 16M11 20v-1.5a5 5 0 0110 0V20"/>',
    family: '<circle cx="7" cy="6.5" r="2.5"/><circle cx="17" cy="6.5" r="2.5"/><circle cx="12" cy="12" r="2"/><path d="M2.5 20v-2a4.5 4.5 0 019 0M12.5 18a4.5 4.5 0 019 0v2M9 21v-1a3 3 0 016 0v1"/>',
    friends: '<circle cx="6" cy="8" r="2.4"/><circle cx="12" cy="6.5" r="2.4"/><circle cx="18" cy="8" r="2.4"/><path d="M2 19a4 4 0 018 0M8 17.5a4 4 0 018 0M14 19a4 4 0 018 0"/>',
    nature: '<path d="M3 20l6-10 4 6 3-4 5 8z"/><circle cx="17" cy="6" r="2"/>',
    beach: '<path d="M2 18c2 1.5 4 1.5 6 0s4-1.5 6 0 4 1.5 6 0"/><path d="M12 14V4"/><path d="M12 4c-4 0-7 2-8 5h16c-1-3-4-5-8-5z"/>',
    culture: '<path d="M3 21h18M5 21V10M10 21V10M14 21V10M19 21V10M2 10l10-6 10 6z"/>',
    food: '<path d="M4 10h13v3a6 6 0 01-6 6h-1a6 6 0 01-6-6z"/><path d="M17 11h2a2 2 0 010 4h-2.5"/><path d="M8 3v4M12 3v4"/>',
    spiritual: '<path d="M12 3c2 3 2 5 0 7-2-2-2-4 0-7z"/><path d="M4 15c2.5 3 5 4 8 4s5.5-1 8-4c-3-1-5.5-1-8 1-2.5-2-5-2-8-1z"/>',
    adventure: '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
    wildlife: '<circle cx="7" cy="9" r="1.8"/><circle cx="12" cy="6.5" r="1.8"/><circle cx="17" cy="9" r="1.8"/><path d="M12 12c-3 0-5.5 3-5.5 5.5 0 1.5 1.2 2.5 2.7 2.5 1 0 1.8-.5 2.8-.5s1.8.5 2.8.5c1.5 0 2.7-1 2.7-2.5C17.5 15 15 12 12 12z"/>',
    waterfall: '<path d="M4 4h16"/><path d="M7 4v10M12 4v13M17 4v10"/><path d="M3 19c2 1.2 4 1.2 6 0s4-1.2 6 0 4 1.2 6 0"/>',
    relax: '<path d="M12 20c-4 0-8-3-8-7 3 0 6 1 8 4 2-3 5-4 8-4 0 4-4 7-8 7z"/><path d="M12 17c-2-3-2-7 0-11 2 4 2 8 0 11z"/>',
    kids: '<circle cx="12" cy="7" r="3"/><path d="M6 21v-3a6 6 0 0112 0v3"/><path d="M9 13l-3-2M15 13l3-2"/>',
    shopping: '<path d="M5 8h14l-1 12H6z"/><path d="M9 8V6a3 3 0 016 0v2"/>',
    night: '<path d="M20 14.5A8 8 0 119.5 4a6.5 6.5 0 0010.5 10.5z"/><path d="M17 3v3M15.5 4.5h3"/>'
  };
  const svg = (k) => `<svg viewBox="0 0 24 24" aria-hidden="true">${ICON[k] || ''}</svg>`;

  /* ---------------- step 0: where ---------------- */
  const q = $('q'), sugg = $('sugg'), picked = $('picked'), where = $('where'), ideas = $('ideas');
  let timer = null, results = [], active = -1, seq = 0;

  function thumb(photo) {
    const d = document.createElement('div'); d.className = 'th';
    if (photo) { const i = new Image(); i.src = photo; i.alt = ''; i.decoding = 'async'; d.appendChild(i); }
    return d;
  }
  function showPicked() {
    if (!S.dest) { picked.hidden = true; where.hidden = false; if (ideas) ideas.hidden = false; return; }
    picked.textContent = '';
    picked.appendChild(thumb(S.dest.photo));
    const t = document.createElement('div');
    const b = document.createElement('b'); b.textContent = S.dest.label; t.appendChild(b);
    const s = document.createElement('small'); s.textContent = S.dest.detail || ''; t.appendChild(s);
    picked.appendChild(t);
    const c = document.createElement('button'); c.type = 'button'; c.textContent = 'Change';
    c.addEventListener('click', () => { S.dest = null; save(); showPicked(); refresh(); q.value = ''; q.focus(); });
    picked.appendChild(c);
    picked.hidden = false; where.hidden = true; if (ideas) ideas.hidden = true;
  }
  function choose(p) { S.dest = p; save(); sugg.hidden = true; showPicked(); refresh(); }
  function renderSugg(list, osm) {
    results = list; active = -1; sugg.textContent = '';
    if (!list.length) { sugg.hidden = true; return; }
    list.forEach((p, i) => {
      const b = document.createElement('button'); b.type = 'button'; b.setAttribute('role', 'option'); b.id = 'sg' + i;
      b.appendChild(thumb(p.photo));
      const t = document.createElement('div');
      const n = document.createElement('b'); n.textContent = p.label; t.appendChild(n);
      const d = document.createElement('small'); d.textContent = [p.detail, p.things ? p.things + ' things to do' : ''].filter(Boolean).join(' · '); t.appendChild(d);
      b.appendChild(t);
      b.addEventListener('click', () => choose(p));
      sugg.appendChild(b);
    });
    if (osm) { const o = document.createElement('div'); o.className = 'osm'; o.textContent = 'Place search © OpenStreetMap contributors'; sugg.appendChild(o); }
    sugg.hidden = false;
  }
  async function search(text) {
    const my = ++seq;
    try {
      const r = await fetch('/api/destinations/search?q=' + encodeURIComponent(text), { headers: { Accept: 'application/json' } });
      const j = await r.json();
      const list = j.results || [];
      if (my !== seq) return;
      renderSugg(list, false);
      if (list.length < 3 && text.length >= 3) { // not in our list: add places from the map search
        const g = await fetch('/api/geo/search?q=' + encodeURIComponent(text), { headers: { Accept: 'application/json' } }).then((x) => x.json()).catch(() => ({}));
        const extra = (g.results || []).slice(0, 4).map((p) => ({ label: p.label, detail: p.detail, lat: p.lat, lon: p.lon, country: p.country }));
        if (extra.length && my === seq) renderSugg(list.concat(extra), true);
      }
    } catch (e) { /* offline */ }
  }
  q.addEventListener('input', () => { clearTimeout(timer); const t = q.value.trim(); if (t.length < 2) { sugg.hidden = true; return; } timer = setTimeout(() => search(t), 220); });
  q.addEventListener('keydown', (e) => {
    const opts = [...sugg.querySelectorAll('button')];
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault(); if (!opts.length) return;
      active = (active + (e.key === 'ArrowDown' ? 1 : -1) + opts.length) % opts.length;
      opts.forEach((o, i) => o.classList.toggle('act', i === active)); q.setAttribute('aria-activedescendant', 'sg' + active);
    } else if (e.key === 'Enter') { e.preventDefault(); if (results.length) choose(results[Math.max(0, active)]); }
    else if (e.key === 'Escape') { sugg.hidden = true; }
  });
  document.addEventListener('click', (e) => { if (!where.contains(e.target)) sugg.hidden = true; });
  document.querySelectorAll('.idea').forEach((b) => b.addEventListener('click', () => { try { choose(JSON.parse(b.getAttribute('data-place'))); go(1); } catch (e) { /* ignore */ } }));

  /* ---------------- step 1: how long ---------------- */
  const dout = $('dout'), dminus = $('dminus'), dplus = $('dplus'), hasdate = $('hasdate'), start = $('start');
  const pad = (n) => String(n).padStart(2, '0');
  const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  start.min = iso(new Date());
  function days() {
    dout.textContent = S.days === 1 ? '1 day' : S.days + ' days';
    dminus.disabled = S.days <= 1; dplus.disabled = S.days >= 14;
    document.querySelectorAll('#quick button').forEach((b) => b.setAttribute('aria-pressed', String(+b.dataset.d === S.days)));
    hasdate.checked = !!S.start; start.hidden = !S.start; if (S.start) start.value = S.start;
    save(); if (ready) summary();
  }
  dminus.addEventListener('click', () => { S.days = Math.max(1, S.days - 1); days(); });
  dplus.addEventListener('click', () => { S.days = Math.min(14, S.days + 1); days(); });
  document.querySelectorAll('#quick button').forEach((b) => b.addEventListener('click', () => { S.days = +b.dataset.d; days(); }));
  hasdate.addEventListener('change', () => {
    if (hasdate.checked) { const d = new Date(); d.setDate(d.getDate() + ((6 - d.getDay() + 7) % 7 || 7)); S.start = iso(d); } else S.start = null;
    days(); if (S.start) start.focus();
  });
  start.addEventListener('change', () => { S.start = start.value || null; save(); summary(); });

  /* ---------------- step 2 and 3: who, interests, pace ---------------- */
  const WHO = [['solo', 'Solo', ''], ['couple', 'Couple', ''], ['family', 'Family', 'with kids'], ['friends', 'Friends', '']];
  const VIBES = [['culture', 'History'], ['nature', 'Nature'], ['beach', 'Beaches'], ['food', 'Food'], ['spiritual', 'Temples'], ['adventure', 'Adventure'],
    ['wildlife', 'Wildlife'], ['waterfall', 'Lakes and falls'], ['relax', 'Relaxing'], ['kids', 'Kids'], ['shopping', 'Shopping'], ['night', 'Nightlife']];
  const PACE = [['relaxed', 'Relaxed', '2 places a day'], ['balanced', 'Balanced', '3 places a day'], ['packed', 'Packed', '4 places a day']];
  function tile(k, label, small, pressed, onClick) {
    const b = document.createElement('button'); b.type = 'button'; b.className = 'tile'; b.setAttribute('aria-pressed', String(pressed));
    b.innerHTML = svg(k); const t = document.createElement('span'); t.textContent = label; b.appendChild(t);
    if (small) { const s = document.createElement('small'); s.textContent = small; b.appendChild(s); }
    b.addEventListener('click', onClick); return b;
  }
  function drawWho() {
    const box = $('who'); box.textContent = '';
    WHO.forEach(([k, l, s]) => box.appendChild(tile(k, l, s, S.who === k, () => { S.who = k; save(); drawWho(); refresh(); setTimeout(() => go(3), 260); })));
  }
  function drawVibes() {
    const box = $('vibes'); box.textContent = '';
    VIBES.forEach(([k, l]) => box.appendChild(tile(k, l, '', S.vibe.includes(k), () => {
      if (S.vibe.includes(k)) S.vibe = S.vibe.filter((v) => v !== k);
      else if (S.vibe.length < 4) S.vibe.push(k);
      else { err.textContent = 'Up to four, please'; setTimeout(() => { err.textContent = ''; }, 1800); }
      save(); drawVibes();
    })));
    const p = $('pace'); p.textContent = '';
    PACE.forEach(([k, l, s]) => { const b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-pressed', String(S.pace === k));
      b.innerHTML = '<span></span><small></small>'; b.firstChild.textContent = l; b.lastChild.textContent = s;
      b.addEventListener('click', () => { S.pace = k; save(); drawVibes(); }); p.appendChild(b); });
    if (ready) summary();
  }

  /* ---------------- moving between steps ---------------- */
  function refresh() {
    const ok = [!!S.dest, true, !!S.who, true][S.step];
    next.disabled = !ok;
    next.innerHTML = S.step === 3 ? 'Build my trip <span aria-hidden="true">&rarr;</span>' : 'Next <span aria-hidden="true">&rarr;</span>';
    back.hidden = S.step === 0;
    bars.forEach((b, i) => {
      b.classList.toggle('cur', i === S.step); b.classList.toggle('done', i < S.step || done(i));
      const btn = b.querySelector('button'); btn.disabled = !canGo(i);
      if (i === S.step) btn.setAttribute('aria-current', 'step'); else btn.removeAttribute('aria-current');
    });
    summary();
  }
  /* which steps can be opened from the step list or the summary */
  function canGo(i) { return i === 0 || (!!S.dest && (i <= 2 || !!S.who)); }
  function done(i) { return [!!S.dest, !!S.dest, !!S.who, !!S.who && S.step > 3][i]; }
  /* the "Your trip" panel beside the steps */
  function summary() {
    const ph = $('sum-ph'); if (!ph) return;
    const row = (i, text, set) => { const b = $('sum-' + i); b.querySelector('b').textContent = text; b.className = set ? 'set' : 'unset'; b.disabled = !canGo(i); };
    ph.textContent = '';
    const cap = document.createElement('span'), t = document.createElement('b'), d = document.createElement('small');
    if (S.dest) {
      ph.className = 'sum-ph';
      if (S.dest.photo) { const im = new Image(); im.src = S.dest.photo; im.alt = ''; im.onerror = () => im.remove(); ph.appendChild(im); }
      t.textContent = S.dest.label; d.textContent = S.dest.detail || '';
    } else { ph.className = 'sum-ph empty'; t.textContent = 'Your trip'; d.textContent = 'Pick a place to start'; }
    cap.appendChild(t); cap.appendChild(d); ph.appendChild(cap);
    row(0, S.dest ? S.dest.label : 'Not chosen yet', !!S.dest);
    let len = S.days === 1 ? 'A day trip' : S.days + ' days';
    if (S.start) { try { len += ', from ' + new Date(S.start + 'T12:00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }); } catch (e) { /* ignore */ } }
    row(1, len, S.step > 1 || !!S.start);
    const who = WHO.find((w) => w[0] === S.who);
    row(2, who ? who[1] + (who[2] ? ' ' + who[2] : '') : 'Not chosen yet', !!who);
    const vib = S.vibe.map((v) => (VIBES.find((x) => x[0] === v) || [v, v])[1]);
    const pace = (PACE.find((x) => x[0] === S.pace) || ['', ''])[1];
    row(3, (vib.length ? vib.join(', ') : 'A bit of everything') + (pace ? ' · ' + pace : ''), vib.length > 0);
  }
  document.querySelectorAll('[data-go]').forEach((b) => b.addEventListener('click', () => { const i = +b.dataset.go; if (canGo(i) && i !== S.step) go(i); }));
  function go(n) {
    const backwards = n < S.step;
    S.step = Math.max(0, Math.min(3, n));
    steps.forEach((s, i) => { s.classList.toggle('on', i === S.step); s.classList.toggle('back', backwards); });
    err.textContent = '';
    refresh();
    const h = steps[S.step].querySelector('h1,h2'); if (h) { h.setAttribute('tabindex', '-1'); h.focus({ preventScroll: true }); }
    if (S.step === 0 && !S.dest) q.focus();
  }
  next.addEventListener('click', () => { if (S.step < 3) go(S.step + 1); else build(); });
  back.addEventListener('click', () => go(S.step - 1));

  async function build() {
    const box = $('building'), msg = $('bmsg');
    $('btitle').textContent = 'Building ' + (S.days === 1 ? 'your day' : 'your ' + S.days + ' days') + ' in ' + S.dest.label;
    box.classList.add('on');
    const lines = ['Finding the best things to do', 'Grouping places by area', 'Checking traffic for ' + (S.start ? 'your dates' : 'a typical day'), 'Looking for tours', 'Putting it in order'];
    let i = 0; const t = setInterval(() => { i = (i + 1) % lines.length; msg.style.opacity = 0; setTimeout(() => { msg.textContent = lines[i]; msg.style.opacity = 1; }, 250); }, 1600);
    try {
      const r = await fetch('/api/trip', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, credentials: 'same-origin',
        body: JSON.stringify({ dest: S.dest, days: S.days, start: S.start, who: S.who, vibe: S.vibe, pace: S.pace }) });
      const j = await r.json();
      if (!r.ok || !j.url) throw new Error(j.error || 'Something went wrong. Please try again.');
      window.location.href = j.url;
    } catch (e) {
      clearInterval(t); box.classList.remove('on'); err.textContent = e.message || 'Something went wrong. Please try again.';
    }
  }

  showPicked(); days(); drawWho(); drawVibes(); ready = true; refresh();
  if (jump) { go(2); } // place and days chosen on the destination page: straight to who's going
  else if (!S.dest) q.focus({ preventScroll: true });
})();
