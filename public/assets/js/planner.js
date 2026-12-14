/* inoutin trip planner: tap-driven conversational flow (no framework). */
(() => {
  'use strict';

  const chat = document.getElementById('chat');
  const dock = document.getElementById('dock');
  const prog = document.getElementById('prog');
  const KEY = 'inoutin.plan.v1';
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------------- state ---------------- */
  let S = { history: [], state: {} };
  try { const saved = JSON.parse(sessionStorage.getItem(KEY) || 'null'); if (saved && Array.isArray(saved.history)) S = saved; } catch (e) { /* storage unavailable */ }
  const save = () => { try { sessionStorage.setItem(KEY, JSON.stringify(S)); } catch (e) { /* ignore */ } };

  /* a destination handed over from a destination page (/plan?to=ID) */
  let PREFILL = null;
  try { const n = document.getElementById('plan-prefill'); if (n) PREFILL = JSON.parse(n.textContent); } catch (e) { /* ignore */ }
  if (PREFILL && S.prefillId !== PREFILL.id) { S = { history: [], state: {}, prefillId: PREFILL.id }; save(); }

  /* ---------------- helpers ---------------- */
  function el(tag, attrs, ...kids) {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs || {})) {
      if (v === null || v === undefined || v === false) continue;
      if (k === 'class') n.className = v;
      else if (k === 'html') n.innerHTML = v;
      else if (k.startsWith('on')) n.addEventListener(k.slice(2), v);
      else if (k === 'style' && typeof v === 'object') { for (const [sk, sv] of Object.entries(v)) { if (sk.startsWith('--')) n.style.setProperty(sk, String(sv)); else n.style[sk] = sv; } }
      else n.setAttribute(k, v === true ? '' : v);
    }
    for (const kid of kids.flat()) if (kid !== null && kid !== undefined && kid !== false) n.append(kid.nodeType ? kid : document.createTextNode(String(kid)));
    return n;
  }
  const sleep = (ms) => new Promise((r) => setTimeout(r, reduceMotion ? 0 : ms));
  const pad = (n) => String(n).padStart(2, '0');
  const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  const addDays = (d, n) => { const x = new Date(d); x.setDate(x.getDate() + n); return x; };
  const nice = (s) => new Date(s + 'T12:00:00').toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' });
  // scroll to the end of the conversation (not the page: the site footer sits below it)
  const scrollDown = () => {
    const app = document.querySelector('.app');
    const top = app ? app.getBoundingClientRect().bottom + window.scrollY - window.innerHeight : document.body.scrollHeight;
    window.scrollTo({ top: Math.max(0, top), behavior: reduceMotion ? 'auto' : 'smooth' });
  };

  const AVATAR = '<svg viewBox="0 0 80 64" aria-hidden="true"><path d="M4 50 C10 45 16 45 22 49.5 C27 53 33 52.5 37 46.5 C42 40 58 34 58 22 A18 18 0 0 0 22 22 C22 34 38 40 43 46.5 C47 52.5 53 53 58 49.5 C64 45 70 45 76 50" fill="none" stroke="#F0306E" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/></svg>';

  const ICON = {
    nature: '<path d="M3 20l6-10 4 6 3-4 5 8z"/><circle cx="17" cy="6" r="2"/>',
    beach: '<path d="M2 18c2 1.5 4 1.5 6 0s4-1.5 6 0 4 1.5 6 0"/><path d="M12 14V4"/><path d="M12 4c-4 0-7 2-8 5h16c-1-3-4-5-8-5z"/>',
    food: '<path d="M4 10h13v3a6 6 0 01-6 6h-1a6 6 0 01-6-6z"/><path d="M17 11h2a2 2 0 010 4h-2.5"/><path d="M8 3v4M12 3v4"/>',
    culture: '<path d="M3 21h18M5 21V10M10 21V10M14 21V10M19 21V10M2 10l10-6 10 6z"/>',
    adventure: '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
    relax: '<path d="M12 20c-4 0-8-3-8-7 3 0 6 1 8 4 2-3 5-4 8-4 0 4-4 7-8 7z"/><path d="M12 17c-2-3-2-7 0-11 2 4 2 8 0 11z"/>',
    shopping: '<path d="M5 8h14l-1 12H6z"/><path d="M9 8V6a3 3 0 016 0v2"/>',
    night: '<path d="M20 14.5A8 8 0 119.5 4a6.5 6.5 0 0010.5 10.5z"/><path d="M17 3v3M15.5 4.5h3"/>',
    wildlife: '<circle cx="7" cy="9" r="1.8"/><circle cx="12" cy="6.5" r="1.8"/><circle cx="17" cy="9" r="1.8"/><path d="M12 12c-3 0-5.5 3-5.5 5.5 0 1.5 1.2 2.5 2.7 2.5 1 0 1.8-.5 2.8-.5s1.8.5 2.8.5c1.5 0 2.7-1 2.7-2.5C17.5 15 15 12 12 12z"/>',
    spiritual: '<path d="M12 3c2 3 2 5 0 7-2-2-2-4 0-7z"/><path d="M4 15c2.5 3 5 4 8 4s5.5-1 8-4c-3-1-5.5-1-8 1-2.5-2-5-2-8-1z"/>',
    waterfall: '<path d="M4 4h16"/><path d="M7 4v10M12 4v13M17 4v10"/><path d="M3 19c2 1.2 4 1.2 6 0s4-1.2 6 0 4 1.2 6 0"/>',
    kids: '<circle cx="12" cy="7" r="3"/><path d="M6 21v-3a6 6 0 0112 0v3"/><path d="M9 13l-3-2M15 13l3-2"/>'
  };
  const icon = (k) => `<svg viewBox="0 0 24 24" aria-hidden="true">${ICON[k] || ''}</svg>`;

  /* ---------------- the conversation ---------------- */
  const today = new Date();
  const nextSat = (() => { const d = new Date(today); const delta = (6 - d.getDay() + 7) % 7; return addDays(d, delta); })();

  const STEPS = {
    start: {
      ask: () => [PREFILL ? `Hi! Let's plan your trip to ${PREFILL.label}.` : "Hi! I'll help you plan a trip that fits your time, budget and mood.", 'First, where are you starting from?'],
      type: 'location',
      next: () => 'mode'
    },
    mode: {
      ask: () => ['What are you planning?'],
      type: 'choice', key: 'mode',
      options: () => [
        { v: 'day', label: 'A day out nearby', sub: 'Back home the same day' },
        { v: 'short', label: 'A short break', sub: '1 to 3 nights away' },
        { v: 'long', label: 'A longer holiday', sub: '4 nights or more' }
      ],
      next: (s) => (s.mode === 'day' ? 'when' : 'dest')
    },
    when: {
      ask: () => ['Which day?'],
      type: 'choice', key: 'date',
      options: () => [
        { v: iso(today), label: 'Today' },
        { v: iso(addDays(today, 1)), label: 'Tomorrow' },
        { v: iso(nextSat), label: 'This weekend', sub: nice(iso(nextSat)) },
        { v: '__pick', label: 'Pick a date' }
      ],
      next: () => 'slot'
    },
    slot: {
      ask: () => ['Which part of the day?'],
      type: 'choice', key: 'slot',
      options: () => [
        { v: 'morning', label: 'Morning' }, { v: 'afternoon', label: 'Afternoon' },
        { v: 'evening', label: 'Evening' }, { v: 'full', label: 'The whole day' }
      ],
      next: () => 'reach'
    },
    reach: {
      ask: () => ['How long are you happy to travel each way?', { small: 'We plan by real travel time with traffic for that day and hour, not by kilometres.' }],
      type: 'choice', key: 'reach',
      options: () => [
        { v: 30, label: 'Up to 30 min' }, { v: 60, label: 'About 1 hour' },
        { v: 120, label: 'Up to 2 hours' }, { v: 180, label: '3 hours or more' }
      ],
      next: () => 'how'
    },
    how: {
      ask: () => ['How will you get around?'],
      type: 'choice', key: 'transport',
      options: () => [
        { v: 'car', label: 'Own car' }, { v: 'two-wheeler', label: 'Two-wheeler' },
        { v: 'transit', label: 'Public transport' }, { v: 'cab', label: 'Cab' }
      ],
      next: () => 'who'
    },
    dest: {
      ask: () => ['Do you already have a place in mind?'],
      type: 'choice', key: 'destMode',
      options: () => [
        ...(PREFILL ? [{ v: 'prefill', label: `Yes, ${PREFILL.label}`, sub: PREFILL.detail, values: { destMode: 'known', dest: PREFILL } }] : []),
        { v: 'known', label: PREFILL ? 'Somewhere else' : 'Yes, I know where' },
        { v: 'surprise', label: 'Surprise me', sub: 'Suggest places that fit' }
      ],
      next: (s) => (s.destMode === 'known' && !s.dest ? 'destSearch' : 'dates')
    },
    destSearch: {
      ask: () => ['Lovely. Where to?'],
      type: 'search', key: 'dest',
      next: () => 'dates'
    },
    dates: {
      ask: () => ['When are you thinking of going?'],
      type: 'dates',
      next: () => 'who'
    },
    who: {
      ask: () => ["Who's coming along?"],
      type: 'choice', key: 'who',
      options: () => [
        { v: 'solo', label: 'Just me' }, { v: 'couple', label: 'Couple' },
        { v: 'family-kids', label: 'Family with kids' }, { v: 'family', label: 'Family, adults only' },
        { v: 'friends', label: 'Friends' }
      ],
      next: () => 'vibe'
    },
    vibe: {
      ask: () => ['What sounds fun? Pick up to 3.'],
      type: 'tiles', key: 'vibe', max: 3,
      options: () => [
        { v: 'nature', label: 'Nature and hills' }, { v: 'beach', label: 'Beaches' },
        { v: 'waterfall', label: 'Lakes and waterfalls' }, { v: 'food', label: 'Food and cafes' },
        { v: 'culture', label: 'History and culture' }, { v: 'spiritual', label: 'Temples and spiritual' },
        { v: 'adventure', label: 'Adventure' }, { v: 'relax', label: 'Relax and unwind' },
        { v: 'wildlife', label: 'Wildlife' }, { v: 'kids', label: 'Fun for kids' },
        { v: 'shopping', label: 'Shopping' }, { v: 'night', label: 'Nightlife' }
      ],
      next: () => 'budget'
    },
    budget: {
      ask: () => ['Last one: how should we think about budget?'],
      type: 'choice', key: 'budget',
      options: () => [
        { v: 'low', label: 'Easy on the wallet' }, { v: 'mid', label: 'Comfortable' }, { v: 'high', label: 'Treat ourselves' }
      ],
      next: () => 'done'
    },
    done: { ask: () => ["Here's your trip brief."], type: 'done' }
  };

  const PATH_LEN = (s) => (s.mode === 'day' ? 9 : s.destMode === 'known' ? 9 : 8);

  /* ---------------- rendering ---------------- */
  function bot(lines, anim) {
    const bub = el('div', { class: 'bub' });
    lines.forEach((l, i) => {
      if (typeof l === 'object') bub.append(el('small', {}, l.small));
      else { if (i) bub.append(el('br')); bub.append(l); }
    });
    const m = el('div', { class: 'msg bot' + (anim ? ' anim' : '') }, el('span', { class: 'av', html: AVATAR }), bub);
    chat.append(m);
    return m;
  }
  function me(label, anim) {
    chat.append(el('div', { class: 'msg me' + (anim ? ' anim' : '') }, el('div', { class: 'bub' }, label)));
  }
  async function typing(ms) {
    const t = el('div', { class: 'msg bot typing anim' }, el('span', { class: 'av', html: AVATAR }), el('div', { class: 'bub' }, el('i'), el('i'), el('i')));
    chat.append(t); scrollDown();
    await sleep(ms);
    t.remove();
  }

  function currentStep() {
    if (!S.history.length) return 'start';
    const last = S.history[S.history.length - 1];
    return STEPS[last.step].next(S.state);
  }

  function setProgress() {
    const pct = Math.min(100, Math.round((S.history.length / PATH_LEN(S.state)) * 100));
    prog.style.width = pct + '%';
    prog.parentElement.setAttribute('aria-valuenow', String(pct));
  }

  function replay() {
    chat.innerHTML = '';
    let id = 'start';
    for (const h of S.history) {
      bot(STEPS[h.step].ask(S.state), false);
      me(h.label, false);
      id = STEPS[h.step].next(S.state);
    }
    return id;
  }

  let busy = false;
  async function ask(id, animate) {
    dock.innerHTML = '';
    setProgress();
    const step = STEPS[id];
    if (animate) await typing(550);
    bot(step.ask(S.state), animate);
    if (step.type === 'done') renderBrief(animate);
    renderDock(id, step);
    scrollDown();
  }

  async function answer(id, values, label) {
    if (busy) return;
    busy = true;
    Object.assign(S.state, values);
    S.history.push({ step: id, label, keys: Object.keys(values) });
    save();
    dock.innerHTML = '';
    me(label, true);
    scrollDown();
    await sleep(250);
    await ask(STEPS[id].next(S.state), true);
    busy = false;
  }

  function back() {
    const h = S.history.pop();
    if (!h) return;
    (h.keys || []).forEach((k) => delete S.state[k]);
    save();
    const id = replay();
    ask(id, false);
  }

  function footer(extra) {
    const row = el('div', { class: 'row' });
    row.append(S.history.length ? el('button', { type: 'button', class: 'back', onclick: back }, '← Back') : el('span'));
    if (extra) row.append(extra);
    return row;
  }

  /* ---------------- dock widgets ---------------- */
  function renderDock(id, step) {
    if (step.type === 'choice') return choiceDock(id, step);
    if (step.type === 'tiles') return tilesDock(id, step);
    if (step.type === 'location') return locationDock(id);
    if (step.type === 'search') return searchDock(id, step.key, (p) => answer(id, { [step.key]: p }, p.label));
    if (step.type === 'dates') return datesDock(id);
    if (step.type === 'done') return doneDock();
  }

  function choiceDock(id, step) {
    const wrap = el('div', { class: 'opts' });
    step.options(S.state).forEach((o, i) => {
      wrap.append(el('button', {
        type: 'button', class: 'chip', style: { '--i': i },
        onclick: () => {
          if (o.v === '__pick') return pickDateDock(id, step.key);
          if (o.values) return answer(id, o.values, o.label);
          answer(id, { [step.key]: o.v }, o.sub && step.key === 'date' ? `${o.label} (${o.sub})` : o.label);
        }
      }, o.label, o.sub ? el('small', {}, o.sub) : null));
    });
    dock.append(wrap, footer());
  }

  function pickDateDock(id, key) {
    dock.innerHTML = '';
    const input = el('input', { type: 'date', class: 'input', min: iso(today), value: iso(addDays(today, 2)), 'aria-label': 'Date' });
    const go = el('button', { type: 'button', class: 'chip primary', onclick: () => input.value && answer(id, { [key]: input.value }, nice(input.value)) }, 'Continue');
    dock.append(el('div', { class: 'field' }, input, go), footer());
    input.focus();
  }

  function tilesDock(id, step) {
    const picked = new Set();
    const grid = el('div', { class: 'tiles' });
    const opts = step.options(S.state);
    const cont = el('button', { type: 'button', class: 'chip primary', disabled: true }, 'Continue');
    const hint = el('span', { class: 'hint' }, `Pick up to ${step.max}`);
    opts.forEach((o, i) => {
      const b = el('button', { type: 'button', class: 'tile', 'aria-pressed': 'false', style: { '--i': i }, html: icon(o.v) });
      b.append(o.label);
      b.addEventListener('click', () => {
        if (picked.has(o.v)) picked.delete(o.v);
        else { if (picked.size >= step.max) return; picked.add(o.v); }
        b.setAttribute('aria-pressed', picked.has(o.v) ? 'true' : 'false');
        cont.disabled = picked.size === 0;
        hint.textContent = picked.size ? `${picked.size} of ${step.max} picked` : `Pick up to ${step.max}`;
      });
      grid.append(b);
    });
    cont.addEventListener('click', () => {
      const vals = [...picked];
      answer(id, { [step.key]: vals }, opts.filter((o) => picked.has(o.v)).map((o) => o.label).join(', '));
    });
    dock.append(grid, footer(el('span', { style: { display: 'flex', gap: '12px', alignItems: 'center' } }, hint, cont)));
  }

  function locationDock(id) {
    const status = el('p', { class: 'hint', style: { margin: '10px 0 0' } }, 'Your location is only used to plan this trip. We do not store it.');
    const gps = el('button', { type: 'button', class: 'chip primary', style: { '--i': 0 } }, 'Use my current location', el('small', {}, 'Most accurate'));
    const type = el('button', { type: 'button', class: 'chip', style: { '--i': 1 } }, 'Type a place instead');
    gps.addEventListener('click', () => useGps(id, status, gps));
    type.addEventListener('click', () => { dock.innerHTML = ''; searchDock(id, 'origin', (p) => answer(id, { origin: p }, `From ${p.label}`), true); });
    dock.append(el('div', { class: 'opts' }, gps, type), status);
  }

  function useGps(id, status, btn) {
    if (!('geolocation' in navigator)) { status.textContent = "This browser can't share a location. Please type a place."; return; }
    btn.disabled = true;
    status.textContent = 'Finding you…';
    navigator.geolocation.getCurrentPosition(async (pos) => {
      const lat = +pos.coords.latitude.toFixed(5), lon = +pos.coords.longitude.toFixed(5);
      let label = 'your current location', detail = '';
      try {
        const r = await fetch(`/api/geo/reverse?lat=${lat}&lon=${lon}`, { headers: { Accept: 'application/json' } });
        if (r.ok) { const j = await r.json(); if (j.place) { label = j.place.label; detail = j.place.detail; } }
      } catch (e) { /* keep generic label */ }
      const origin = { label, detail, lat, lon, accuracy: Math.round(pos.coords.accuracy), source: 'gps' };
      answer(id, { origin }, detail ? `From ${label}, ${detail}` : `From ${label}`);
    }, (err) => {
      btn.disabled = false;
      status.textContent = err.code === 1
        ? 'Location access was blocked. You can allow it in your browser, or type a place.'
        : "I couldn't get your location just now. Try again, or type a place.";
    }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
  }

  function searchDock(id, key, onPick, isOrigin) {
    const input = el('input', { type: 'search', class: 'input', placeholder: isOrigin ? 'Area, city or landmark' : 'City, region or place', autocomplete: 'off', 'aria-label': 'Search for a place' });
    const list = el('div', { class: 'results', role: 'listbox' });
    const attr = el('p', { class: 'attr' }, 'Place data © OpenStreetMap contributors');
    let t, seq = 0;
    input.addEventListener('input', () => {
      clearTimeout(t);
      const q = input.value.trim();
      if (q.length < 2) { list.innerHTML = ''; return; }
      t = setTimeout(async () => {
        const my = ++seq;
        list.innerHTML = '<span class="hint">Searching…</span>';
        try {
          const r = await fetch('/api/geo/search?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
          const j = await r.json();
          if (my !== seq) return;
          list.innerHTML = '';
          if (!j.results || !j.results.length) { list.innerHTML = '<span class="hint">No places found. Try another spelling.</span>'; return; }
          j.results.forEach((p) => list.append(el('button', { type: 'button', role: 'option', onclick: () => onPick({ ...p, source: 'search' }) }, el('b', {}, p.label), el('span', {}, p.detail))));
        } catch (e) {
          if (my === seq) list.innerHTML = '<span class="hint">Search is not available right now. Please try again.</span>';
        }
      }, 450);
    });
    dock.append(el('div', { class: 'field' }, input), list, attr, footer(isOrigin ? el('button', { type: 'button', class: 'back', onclick: () => { dock.innerHTML = ''; locationDock(id); } }, 'Use my location instead') : null));
    input.focus();
  }

  function datesDock(id) {
    let nights = S.state.mode === 'short' ? 2 : 5;
    const min = S.state.mode === 'short' ? 1 : 4, max = S.state.mode === 'short' ? 3 : 30;
    const start = el('input', { type: 'date', class: 'input', min: iso(today), value: iso(addDays(nextSat, 7)), 'aria-label': 'Start date' });
    const out = el('output', {}, `${nights} nights`);
    const step = (d) => { nights = Math.max(min, Math.min(max, nights + d)); out.textContent = `${nights} night${nights > 1 ? 's' : ''}`; };
    const stepper = el('div', { class: 'stepper' },
      el('button', { type: 'button', 'aria-label': 'Fewer nights', onclick: () => step(-1) }, '−'), out,
      el('button', { type: 'button', 'aria-label': 'More nights', onclick: () => step(1) }, '+'));
    const go = el('button', { type: 'button', class: 'chip primary', onclick: () => {
      if (!start.value) return;
      answer(id, { start: start.value, nights, flexible: false }, `${nice(start.value)}, ${nights} night${nights > 1 ? 's' : ''}`);
    } }, 'Continue');
    const flex = el('button', { type: 'button', class: 'back', onclick: () => monthsDock(id, nights) }, 'My dates are flexible');
    dock.append(el('div', { class: 'field' }, el('label', {}, 'From'), start, stepper), footer(el('span', { style: { display: 'flex', gap: '12px', alignItems: 'center' } }, flex, go)));
  }

  function monthsDock(id, nights) {
    dock.innerHTML = '';
    const wrap = el('div', { class: 'opts' });
    for (let i = 0; i < 6; i++) {
      const d = new Date(today.getFullYear(), today.getMonth() + i, 1);
      const label = d.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
      wrap.append(el('button', { type: 'button', class: 'chip', style: { '--i': i }, onclick: () => answer(id, { month: iso(d).slice(0, 7), nights, flexible: true }, `Sometime in ${label}, about ${nights} nights`) }, label));
    }
    dock.append(wrap, footer());
  }

  /* ---------------- summary ---------------- */
  const WHO = { solo: 'Just me', couple: 'Couple', 'family-kids': 'Family with kids', family: 'Family, adults only', friends: 'Friends' };
  const BUDGET = { low: 'Easy on the wallet', mid: 'Comfortable', high: 'Treat ourselves' };
  const MODE = { day: 'A day out nearby', short: 'A short break', long: 'A longer holiday' };
  const SLOT = { morning: 'Morning', afternoon: 'Afternoon', evening: 'Evening', full: 'Whole day' };
  const TRANS = { car: 'Own car', 'two-wheeler': 'Two-wheeler', transit: 'Public transport', cab: 'Cab' };

  function renderBrief(anim) {
    const s = S.state;
    const rows = [['Starting', s.origin ? [s.origin.label, s.origin.detail].filter(Boolean).join(', ') : '']];
    rows.push(['Plan', MODE[s.mode]]);
    if (s.mode === 'day') {
      rows.push(['When', `${nice(s.date)}, ${SLOT[s.slot] || ''}`]);
      rows.push(['Travel', `Up to ${s.reach >= 60 ? (s.reach / 60) + ' h' : s.reach + ' min'} each way by ${(TRANS[s.transport] || '').toLowerCase()}`]);
    } else {
      rows.push(['Where', s.destMode === 'known' && s.dest ? [s.dest.label, s.dest.detail].filter(Boolean).join(', ') : 'Open to ideas']);
      rows.push(['When', s.flexible ? `Sometime in ${new Date(s.month + '-01T12:00:00').toLocaleDateString(undefined, { month: 'long', year: 'numeric' })}, ~${s.nights} nights` : `${nice(s.start)}, ${s.nights} nights`]);
    }
    rows.push(['Who', WHO[s.who]]);
    rows.push(['Into', (s.vibe || []).map((v) => STEPS.vibe.options().find((o) => o.v === v)?.label).join(', ')]);
    rows.push(['Budget', BUDGET[s.budget]]);
    const card = el('div', { class: 'brief' + (anim ? ' anim' : '') }, el('h3', {}, 'Your trip brief'), el('ul', {}, rows.filter((r) => r[1]).map(([k, v]) => el('li', {}, el('b', {}, k), el('span', {}, v)))));
    chat.append(el('div', { class: 'msg bot', style: { maxWidth: '100%', width: '100%' } }, card));
  }

  const dur = (m) => (m < 60 ? `${m} min` : `${Math.floor(m / 60)} h${m % 60 ? ' ' + (m % 60) + ' min' : ''}`);
  const HOW = { car: 'by car', cab: 'by cab', 'two-wheeler': 'by two-wheeler', transit: 'by public transport' };

  function renderPlan(p) {
    const s = S.state;
    bot([p.headline, ...(p.notes || []).map((n) => ({ small: n }))], true);
    if (p.place && p.place.drive) {
      const d = p.place.drive;
      bot([`Getting there: about ${dur(d.min)} by road (${d.km} km) leaving ${d.leave}${d.source === 'estimate' ? ', estimated' : ' with expected traffic'}.`], true);
    }
    if (!p.results || !p.results.length) return;
    const list = el('div', { class: 'picks' }, p.results.map((r, i) => {
      const travel = r.travel ? el('span', { class: 'pt' + (r.travel.source === 'estimate' ? ' est' : '') },
        `${dur(r.travel.min)} ${HOW[s.transport] || 'by road'}`, r.travel.source === 'live' ? el('small', {}, r.travel.min_empty && r.travel.min > r.travel.min_empty + 4 ? ` with traffic (${dur(r.travel.min_empty)} on empty roads)` : ' with traffic') : el('small', {}, ' estimated'))
        : el('span', { class: 'pt est' }, p.place ? `${r.km.toLocaleString()} km from ${p.place.name} centre` : `${r.km.toLocaleString()} km away`);
      let cmp = null;
      if (r.compare) {
        const best = Math.min(...r.compare.filter((o) => o.min != null).map((o) => o.min));
        cmp = el('div', { class: 'cmp' }, el('b', {}, 'Leave at'), r.compare.map((o) => el('span', { class: (o.min === best ? 'best' : '') + (o.chosen ? ' chosen' : '') }, `${o.at} `, el('em', {}, o.min != null ? dur(o.min) : 'n/a'))));
      }
      return el('article', { class: 'pick', style: { '--i': i } },
        el('a', { class: 'ph', href: r.url, target: '_blank' }, r.photo ? el('img', { src: r.photo, alt: '', loading: 'lazy', onerror: (e) => e.target.remove() }) : null, el('span', { class: 'n' }, String(i + 1))),
        el('div', { class: 'pb' },
          el('a', { class: 'pn', href: r.url, target: '_blank' }, r.name),
          el('div', { class: 'ps' }, r.sub, r.heritage ? ' · World Heritage' : '', r.rating ? ` · ${r.rating.avg}\u2605 (${r.rating.count})` : ''),
          travel,
          r.why && r.why.length ? el('div', { class: 'pw' }, r.why.map((w) => el('span', {}, w))) : null,
          cmp,
          r.plan && s.mode !== 'day' ? el('a', { class: 'pp', href: `/plan?to=${r.plan}` }, 'Plan a trip here \u2192') : null));
    }));
    chat.append(el('div', { class: 'msg bot wide' + (reduceMotion ? '' : ' anim') }, list));
    scrollDown();
  }

  async function aiSummary(id) {
    const wait = el('div', { class: 'msg bot typing' }, el('span', { class: 'av', html: AVATAR }), el('div', { class: 'bub' }, el('i'), el('i'), el('i')));
    chat.append(wait); scrollDown();
    try {
      const r = await fetch('/api/plan/summary', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ id }) });
      const j = await r.json();
      wait.remove();
      if (r.ok && j.text) bot([j.text, { small: 'Written by AI from the facts above. Check opening times before you go.' }], true);
    } catch (e) { wait.remove(); }
  }

  /** Hotel partner buttons for a trip with a known place and fixed dates */
  function stayLinks() {
    const s = S.state;
    const node = document.getElementById('plan-stay');
    if (!node || s.mode === 'day' || s.destMode !== 'known' || !s.dest || s.flexible || !s.start) return;
    let partners = [];
    try { partners = JSON.parse(node.textContent) || []; } catch (e) { return; }
    if (!partners.length) return;
    const start = new Date(s.start + 'T12:00:00');
    const end = new Date(start.getTime() + (s.nights || 2) * 864e5);
    const ymd = (d) => d.toISOString().slice(0, 10);
    const q = new URLSearchParams({ in: ymd(start), out: ymd(end), ad: s.who === 'solo' ? '1' : '2', src: 'planner' });
    if (s.dest.source === 'destination' && s.dest.id) q.set('d', s.dest.id);
    else {
      q.set('place', [s.dest.label, s.dest.detail].filter(Boolean).join(', '));
      if (s.dest.lat != null) { q.set('lat', s.dest.lat); q.set('lng', s.dest.lon); }
    }
    const links = partners.map((p) => el('a', { href: `/go/${encodeURIComponent(p.slug)}?${q}`, target: '_blank', rel: 'noopener sponsored' }, `${p.name} \u2197`));
    chat.append(el('div', { class: 'msg bot', style: { maxWidth: '100%', width: '100%' } },
      el('div', { class: 'staybox' }, el('b', {}, `Where to stay in ${s.dest.label}, ${nice(s.start)} for ${s.nights} night${s.nights === 1 ? '' : 's'}`),
        el('div', { class: 'links' }, links),
        el('small', {}, 'Opens the partner site in a new tab. inoutin may earn a commission if you book, at no extra cost to you.'))));
  }

  function doneDock() {
    const go = el('button', { type: 'button', class: 'chip primary', style: { '--i': 0 } }, 'Find my plan');
    go.addEventListener('click', async () => {
      dock.innerHTML = '';
      me('Find my plan', true);
      const s = S.state;
      const wait = el('div', { class: 'msg bot typing' }, el('span', { class: 'av', html: AVATAR }), el('div', { class: 'bub' }, el('i'), el('i'), el('i')));
      chat.append(wait); scrollDown();
      let plan = null, err = null;
      try {
        const body = Object.assign({}, s, { tz: Intl.DateTimeFormat().resolvedOptions().timeZone });
        const r = await fetch('/api/plan', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body) });
        const j = await r.json();
        if (r.ok) plan = j; else err = j.error;
      } catch (e) { err = 'We could not reach inoutin just now.'; }
      wait.remove();
      if (!plan) {
        bot([err || 'Something went wrong making your plan.', { small: 'Please try again in a moment.' }], true);
      } else {
        renderPlan(plan);
        if (s.mode !== 'day' && s.destMode === 'known') stayLinks();
        if (plan.ai) await aiSummary(plan.id);
      }
      dock.append(footer(el('button', { type: 'button', class: 'chip', onclick: restart }, 'Plan another trip')));
      scrollDown();
    });
    dock.append(el('div', { class: 'opts' }, go), footer());
  }

  function restart() {
    S = { history: [], state: {}, prefillId: PREFILL ? PREFILL.id : undefined };
    save();
    chat.innerHTML = '';
    ask('start', true);
  }
  document.getElementById('restart').addEventListener('click', restart);

  /* ---------------- boot ---------------- */
  if (S.history.length) { const id = replay(); ask(id, false); }
  else ask('start', true);
})();
