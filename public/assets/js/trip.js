/* inoutin trip page: map sketch, day navigation, keep, share, AI overview and editing the plan. */
(() => {
  'use strict';
  const main = document.querySelector('main.trip');
  if (!main) return;
  const token = main.dataset.token;
  const canEdit = main.dataset.edit === '1';
  const T = window.TRIP || {};
  const $ = (id) => document.getElementById(id);
  const toastEl = $('toast');
  let toastTimer = null;
  function toast(msg, ms) {
    toastEl.textContent = msg; toastEl.classList.add('on');
    clearTimeout(toastTimer); toastTimer = setTimeout(() => toastEl.classList.remove('on'), ms || 2600);
  }
  async function post(path, body) {
    const r = await fetch(path, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body || {}) });
    let j = {}; try { j = await r.json(); } catch (e) { /* empty */ }
    return { status: r.status, ok: r.ok, data: j };
  }

  /* ---------------- map sketch ---------------- */
  let M = null;
  try { M = JSON.parse($('trip-map').textContent); } catch (e) { /* none */ }
  const svgNS = 'http://www.w3.org/2000/svg';
  const mk = (tag, attrs, parent) => { const n = document.createElementNS(svgNS, tag); for (const [k, v] of Object.entries(attrs)) n.setAttribute(k, v); if (parent) parent.appendChild(n); return n; };
  const shown = new Set();
  function drawMap() {
    const svg = $('map');
    if (!svg || !M) return;
    svg.textContent = '';
    const W = 400, H = 320, P = 34;
    const cos = Math.cos((M.c[0] * Math.PI) / 180);
    const all = [M.c];
    M.days.forEach((d, i) => { if (shown.has(i)) d.forEach((p) => all.push([p.lat, p.lon])); });
    let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
    all.forEach(([la, lo]) => { const x = lo * cos, y = -la; minX = Math.min(minX, x); maxX = Math.max(maxX, x); minY = Math.min(minY, y); maxY = Math.max(maxY, y); });
    const span = Math.max(maxX - minX, maxY - minY, 0.01);
    const s = Math.min((W - 2 * P) / Math.max(maxX - minX, span * 0.3), (H - 2 * P) / Math.max(maxY - minY, span * 0.3));
    const ox = (W - (maxX - minX) * s) / 2, oy = (H - (maxY - minY) * s) / 2;
    const pt = (la, lo) => [ox + (lo * cos - minX) * s, oy + (-la - minY) * s];
    const g = mk('g', { stroke: '#E1ECE7', 'stroke-width': 1 }, svg);
    for (let x = 20; x < W; x += 40) mk('line', { x1: x, y1: 0, x2: x, y2: H }, g);
    for (let y = 20; y < H; y += 40) mk('line', { x1: 0, y1: y, x2: W, y2: y }, g);
    // scale bar
    const kmPerPx = 111 / s; const nice = [0.5, 1, 2, 5, 10, 20, 50, 100, 200].find((k) => k / kmPerPx >= 50) || 200;
    const bar = nice / kmPerPx;
    mk('line', { x1: 14, y1: H - 14, x2: 14 + bar, y2: H - 14, stroke: '#5A5F7A', 'stroke-width': 2 }, svg);
    const tx = mk('text', { x: 14, y: H - 20, 'font-size': 11, fill: '#5A5F7A', 'font-weight': 700 }, svg); tx.textContent = nice + ' km';
    const [cx, cy] = pt(M.c[0], M.c[1]);
    M.days.forEach((d, i) => {
      if (!shown.has(i) || !d.length) return;
      const col = M.colors[i % M.colors.length];
      const pts = [[cx, cy]].concat(d.map((p) => pt(p.lat, p.lon)));
      mk('polyline', { points: pts.map((p) => p.join(',')).join(' '), fill: 'none', stroke: col, 'stroke-width': 3, 'stroke-dasharray': '6 5', 'stroke-linecap': 'round', opacity: 0.75 }, svg);
    });
    mk('circle', { cx, cy, r: 9, fill: '#0E1024', stroke: '#fff', 'stroke-width': 3 }, svg);
    const cl = mk('text', { x: cx + 13, y: cy + 4, 'font-size': 12, 'font-weight': 800, fill: '#0E1024', 'paint-order': 'stroke', stroke: '#F2F7F5', 'stroke-width': 4 }, svg);
    cl.textContent = M.name;
    M.days.forEach((d, i) => {
      if (!shown.has(i)) return;
      const col = M.colors[i % M.colors.length];
      d.forEach((p, n) => {
        const [x, y] = pt(p.lat, p.lon);
        const grp = mk('g', { class: 'mp', 'data-key': p.k, style: 'cursor:pointer' }, svg);
        const title = mk('title', {}, grp); title.textContent = 'Day ' + (i + 1) + ': ' + p.n;
        mk('circle', { cx: x, cy: y, r: 11, fill: col, stroke: '#fff', 'stroke-width': 2.5 }, grp);
        const t = mk('text', { x, y: y + 4, 'font-size': 11, 'font-weight': 800, fill: '#fff', 'text-anchor': 'middle' }, grp); t.textContent = String(n + 1);
        grp.addEventListener('click', () => { const el = document.querySelector('.stop[data-key="' + p.k + '"]'); if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); flash(p.k); } });
      });
    });
  }
  function flash(k) {
    document.querySelectorAll('.stop.hl').forEach((e) => e.classList.remove('hl'));
    const el = document.querySelector('.stop[data-key="' + k + '"]'); if (el) el.classList.add('hl');
    document.querySelectorAll('#map .mp circle').forEach((c) => c.setAttribute('r', 11));
    const c = document.querySelector('#map .mp[data-key="' + k + '"] circle'); if (c) c.setAttribute('r', 15);
  }
  function legend() {
    const lg = $('legend'); if (!lg || !M) return;
    lg.textContent = '';
    M.days.forEach((d, i) => {
      const b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-pressed', String(shown.has(i)));
      const dot = document.createElement('i'); dot.style.background = M.colors[i % M.colors.length]; b.appendChild(dot);
      b.appendChild(document.createTextNode('Day ' + (i + 1)));
      b.addEventListener('click', () => { if (shown.has(i) && shown.size > 1) shown.delete(i); else shown.add(i); legend(); drawMap(); });
      lg.appendChild(b);
    });
  }
  if (M) { M.days.forEach((_, i) => shown.add(i)); legend(); drawMap(); }
  document.querySelectorAll('.stop').forEach((el) => el.addEventListener('mouseenter', () => flash(el.dataset.key)));

  /* ---------------- day navigation ---------------- */
  const navLinks = [...document.querySelectorAll('.daynav a[data-day]')];
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        const i = +en.target.dataset.day;
        navLinks.forEach((a) => a.classList.toggle('on', +a.dataset.day === i));
      });
    }, { rootMargin: '-40% 0px -55% 0px' });
    document.querySelectorAll('.day').forEach((d) => io.observe(d));
  }

  /* ---------------- keep, share, remove ---------------- */
  const keep = $('keep');
  if (keep) keep.addEventListener('click', async () => {
    if (keep.getAttribute('aria-pressed') === 'true') { window.location.href = '/account#trips'; return; }
    const r = await post('/api/trip/' + token + '/save');
    if (r.status === 401 && r.data.signin) { toast('Sign in or create a free account to keep trips'); setTimeout(() => { window.location.href = r.data.signin; }, 900); return; }
    if (!r.ok) { toast(r.data.error || 'Could not keep this trip. Please try again.'); return; }
    if (r.data.url) { window.location.href = r.data.url; return; }
    keep.setAttribute('aria-pressed', 'true'); keep.querySelector('span').textContent = 'Kept in My trips'; toast('Kept in My trips');
  });
  const share = $('share');
  if (share) share.addEventListener('click', async () => {
    const url = window.location.href.split('#')[0];
    if (navigator.share) { try { await navigator.share({ title: document.title, url }); return; } catch (e) { /* cancelled */ } }
    try { await navigator.clipboard.writeText(url); toast('Link copied. Anyone with it can see this plan.'); } catch (e) { window.prompt('Copy this link', url); }
  });
  const pr = $('print');
  if (pr) pr.addEventListener('click', () => window.print());
  const del = $('del');
  if (del) del.addEventListener('click', async () => {
    if (!window.confirm('Remove this trip from My trips? It cannot be undone.')) return;
    const r = await post('/api/trip/' + token + '/delete');
    if (r.ok) window.location.href = r.data.url || '/account'; else toast('Could not remove it. Please try again.');
  });

  /* ---------------- AI overview ---------------- */
  const ai = $('ai');
  if (ai && T.ai) {
    ai.hidden = false;
    post('/api/plan/summary', { id: token }).then((r) => {
      if (r.ok && r.data.text) { ai.classList.remove('load'); ai.querySelector('p').textContent = r.data.text; } else ai.remove();
    }).catch(() => ai.remove());
  }

  /* ---------------- editing ---------------- */
  if (!canEdit) return;
  const EKEY = 'inoutin.edit.' + token;
  const editBtn = $('editbtn');
  function setEditing(on) {
    main.classList.toggle('editing', on);
    editBtn.setAttribute('aria-pressed', String(on));
    editBtn.querySelector('span').textContent = on ? 'Done changing' : 'Change the plan';
    document.querySelectorAll('.edit-only').forEach((b) => { b.hidden = !on; });
    try { if (on) sessionStorage.setItem(EKEY, '1'); else sessionStorage.removeItem(EKEY); } catch (e) { /* ignore */ }
  }
  editBtn.addEventListener('click', () => setEditing(!main.classList.contains('editing')));
  try { if (sessionStorage.getItem(EKEY)) setEditing(true); } catch (e) { /* ignore */ }
  try { const y = sessionStorage.getItem(EKEY + '.y'); if (y) { sessionStorage.removeItem(EKEY + '.y'); window.scrollTo(0, +y); } } catch (e) { /* ignore */ }

  const layout = () => [...document.querySelectorAll('#days .day')].map((d) => [...d.querySelectorAll('.stop')].map((s) => s.dataset.key));
  let busy = false;
  async function apply(lay, msg) {
    if (busy) return; busy = true;
    toast(msg || 'Updating times...', 20000);
    const r = await post('/api/trip/' + token + '/edit', { layout: lay });
    if (r.ok) { try { sessionStorage.setItem(EKEY + '.y', String(window.scrollY)); } catch (e) { /* ignore */ } window.location.reload(); return; }
    busy = false; toast(r.data.error || 'Could not change the plan. Please try again.');
  }
  document.getElementById('days').addEventListener('click', (e) => {
    const b = e.target.closest('button[data-act]'); if (!b) return;
    const lay = layout();
    const day = b.closest('.day'); const di = +day.dataset.day;
    if (b.dataset.act === 'dropday') { if (lay.length <= 1) { toast('A trip needs at least one day'); return; } lay.splice(di, 1); apply(lay, 'Removing the day...'); return; }
    const key = b.closest('.stop').dataset.key; const ii = lay[di].indexOf(key);
    if (b.dataset.act === 'remove') { lay[di].splice(ii, 1); apply(lay, 'Removing it...'); }
    if (b.dataset.act === 'up' && ii > 0) { [lay[di][ii - 1], lay[di][ii]] = [lay[di][ii], lay[di][ii - 1]]; apply(lay); }
    if (b.dataset.act === 'down' && ii < lay[di].length - 1) { [lay[di][ii + 1], lay[di][ii]] = [lay[di][ii], lay[di][ii + 1]]; apply(lay); }
  });
  document.getElementById('days').addEventListener('change', (e) => {
    const s = e.target.closest('select[data-act="move"]'); if (!s || s.value === '') return;
    const lay = layout(); const di = +s.closest('.day').dataset.day; const key = s.closest('.stop').dataset.key;
    lay[di] = lay[di].filter((k) => k !== key); const to = +s.value;
    if (lay[to].length >= 6) { toast('That day is full (6 places)'); s.value = ''; return; }
    lay[to].push(key); apply(lay, 'Moving it to day ' + (to + 1) + '...');
  });
  const ideas = $('ideas');
  if (ideas) ideas.addEventListener('change', (e) => {
    const s = e.target.closest('select[data-act="add"]'); if (!s || s.value === '') return;
    const lay = layout(); const to = +s.value;
    if (lay[to].length >= 6) { toast('That day is full (6 places)'); s.value = ''; return; }
    lay[to].push(s.closest('.sp').dataset.key); apply(lay, 'Adding it to day ' + (to + 1) + '...');
  });
  const addday = $('addday');
  if (addday) addday.addEventListener('click', () => { const lay = layout(); if (lay.length >= 14) { toast('Up to 14 days'); return; } lay.push([]); apply(lay, 'Adding a day...'); });
})();
