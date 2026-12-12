<?php
/**
 * "Tours and experiences" from Viator. Loaded after the page from /api/tours; photos come from our own server,
 * so nothing from Viator reaches the visitor's browser until they click through.
 * @var string $toursName  place in the heading; @var string $toursParam 'd' or 'a'; @var int $toursId
 */
if (\App\Services\Viator::visible()): ?>
<style>
.tours{margin-top:48px}
.tours .sechead p{margin:4px 0 0;color:var(--muted);font-size:15px}
.tours .sechead{align-items:flex-end}
.twrap{position:relative}
.trow{display:grid;grid-auto-flow:column;grid-auto-columns:calc((100% - 48px) / 4);gap:16px;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;padding:4px 2px 14px;scrollbar-width:none;-ms-overflow-style:none}
.trow::-webkit-scrollbar{display:none}
.twrap::before,.twrap::after{content:"";position:absolute;top:0;bottom:14px;width:48px;z-index:1;pointer-events:none;opacity:0;transition:opacity .25s}
.twrap::before{left:0;background:linear-gradient(90deg,#fff,rgba(255,255,255,0))}
.twrap::after{right:0;background:linear-gradient(270deg,#fff,rgba(255,255,255,0))}
.twrap.more-l::before,.twrap.more-r::after{opacity:1}
.tnav{display:flex;align-items:center;gap:8px}
.tnav button{display:grid;place-items:center;width:46px;height:46px;border-radius:50%;border:1.5px solid var(--line);background:#fff;color:var(--ink);font-size:22px;line-height:1;cursor:pointer;transition:border-color .2s,background .2s,color .2s}
.tnav button:hover:not(:disabled){border-color:var(--ink);background:var(--ink);color:#fff}
.tnav button:disabled{opacity:.35;cursor:default}
.tbar{height:4px;border-radius:99px;background:#F0F1F5;overflow:hidden;margin-top:2px}
.tbar i{display:block;height:100%;width:30%;border-radius:99px;background:var(--hibiscus);transition:transform .2s,width .2s}
@media (max-width:1000px){.trow{grid-auto-columns:calc((100% - 32px) / 3)}}
@media (max-width:640px){.trow{grid-auto-columns:78%;gap:12px}.tnav{display:none}}
.tcard{scroll-snap-align:start;display:flex;flex-direction:column;border:1px solid var(--line);border-radius:20px;overflow:hidden;background:#fff;text-decoration:none;color:var(--ink);transition:transform .2s,box-shadow .2s;min-height:330px}
.tcard:hover{transform:translateY(-3px);box-shadow:0 14px 30px -18px rgba(14,16,36,.35);color:var(--ink)}
.tcard .tph{position:relative;aspect-ratio:3/2;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/34% no-repeat}
.tcard .tph img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.tcard .fc{position:absolute;left:10px;bottom:10px;background:#fff;color:#0B6B4F;font-size:12px;font-weight:800;padding:3px 9px;border-radius:99px}
.tcard .tb{padding:12px 14px 14px;display:flex;flex-direction:column;gap:6px;flex:1}
.tcard h3{margin:0;font-size:16px;line-height:1.3;letter-spacing:-.005em;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.tcard .tr{font-size:13.5px;font-weight:700;display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.tcard .tr .st{color:#0B6B4F}
.tcard .tr small{color:var(--muted);font-weight:600}
.tcard .tp{margin-top:auto;display:flex;align-items:baseline;justify-content:space-between;gap:8px}
.tcard .tp b{font-size:17px}
.tcard .tp small{color:var(--muted);font-size:12.5px;font-weight:600}
.tcard .tp span{font-size:13px;font-weight:800;color:var(--hibiscus-dark)}
.tours .disc{margin:14px 0 0;font-size:13px;color:var(--muted);line-height:1.5}
.tours .sk{border-radius:20px;background:#F4F4F8;min-height:330px;animation:tpulse 1.2s ease-in-out infinite}
@keyframes tpulse{50%{opacity:.55}}
</style>
<section class="tours" id="tours" aria-labelledby="tours-h" hidden data-src="/api/tours?<?= e($toursParam) ?>=<?= (int) $toursId ?>&amp;src=<?= $toursParam === 'a' ? 'attraction' : 'destination' ?>">
  <div class="sechead"><div><h2 id="tours-h">Tours and experiences<?= $toursParam === 'a' ? ' at ' : ' in ' ?><?= e($toursName) ?></h2>
    <p>Guided tours, activities and day trips you can book on Viator.</p></div>
    <div class="tnav"><button type="button" id="tours-prev" aria-label="Previous tours" disabled>&lsaquo;</button><button type="button" id="tours-next" aria-label="More tours">&rsaquo;</button></div></div>
  <div class="twrap" id="tours-wrap"><div class="trow" id="tours-row" tabindex="0" aria-label="Tours, scroll sideways for more"><div class="sk"></div><div class="sk"></div><div class="sk"></div><div class="sk"></div></div></div>
  <div class="tbar" aria-hidden="true"><i id="tours-bar"></i></div>
  <p class="disc">Tours, ratings and from-prices come from Viator and were checked within the last day; the final price is shown on Viator. inoutin may earn a commission if you book, at no extra cost to you. <a href="/terms#money">How inoutin makes money</a></p>
</section>
<script>
(function () {
  var box = document.getElementById('tours'), row = document.getElementById('tours-row');
  if (!box || !window.fetch) return;
  box.hidden = false;
  fetch(box.getAttribute('data-src'), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
    var list = (j && j.tours) || [];
    if (!list.length) { gone(); return; }
    row.textContent = '';
    list.forEach(function (t) {
      var a = document.createElement('a');
      a.className = 'tcard'; a.href = t.go; a.target = '_blank'; a.rel = 'sponsored noopener';
      var ph = document.createElement('div'); ph.className = 'tph';
      if (t.photo) { var im = new Image(); im.src = t.photo; im.alt = ''; im.loading = 'lazy'; im.decoding = 'async'; im.onerror = function () { im.remove(); }; ph.appendChild(im); }
      if (t.free_cancel) { var fc = document.createElement('span'); fc.className = 'fc'; fc.textContent = 'Free cancellation'; ph.appendChild(fc); }
      var b = document.createElement('div'); b.className = 'tb';
      var h = document.createElement('h3'); h.textContent = t.title; b.appendChild(h);
      var r = document.createElement('div'); r.className = 'tr';
      if (t.rating) { var s = document.createElement('span'); s.className = 'st'; s.textContent = '★ ' + t.rating.toFixed(1); r.appendChild(s);
        var n = document.createElement('small'); n.textContent = '(' + t.reviews.toLocaleString() + ' reviews)'; r.appendChild(n); }
      if (t.duration) { var du = document.createElement('small'); du.textContent = (t.rating ? '· ' : '') + t.duration; r.appendChild(du); }
      b.appendChild(r);
      var p = document.createElement('div'); p.className = 'tp';
      var pr = document.createElement('div');
      if (t.price) { var sm = document.createElement('small'); sm.textContent = 'from '; pr.appendChild(sm); var bb = document.createElement('b'); bb.textContent = t.price; pr.appendChild(bb); }
      p.appendChild(pr);
      var go = document.createElement('span'); go.textContent = 'See on Viator ↗'; p.appendChild(go);
      b.appendChild(p);
      a.appendChild(ph); a.appendChild(b); row.appendChild(a);
    });
    state();
  }).catch(gone);
  var wrap = document.getElementById('tours-wrap'), bar = document.getElementById('tours-bar'),
      prev = document.getElementById('tours-prev'), next = document.getElementById('tours-next');
  function state() {
    var max = row.scrollWidth - row.clientWidth, x = row.scrollLeft;
    wrap.classList.toggle('more-l', x > 4); wrap.classList.toggle('more-r', x < max - 4);
    prev.disabled = x <= 4; next.disabled = x >= max - 4;
    var w = row.scrollWidth ? row.clientWidth / row.scrollWidth : 1;
    bar.parentNode.style.visibility = w >= 0.99 ? 'hidden' : 'visible';
    bar.style.width = (w * 100) + '%'; bar.style.transform = 'translateX(' + (max > 0 ? (x / max) * (1 / w - 1) * 100 : 0) + '%)';
  }
  function step(dir) {
    var card = row.querySelector('.tcard'), by = card ? card.getBoundingClientRect().width + 16 : row.clientWidth;
    row.scrollBy({ left: dir * by * Math.max(1, Math.floor(row.clientWidth / by)), behavior: 'smooth' });
  }
  prev.addEventListener('click', function () { step(-1); });
  next.addEventListener('click', function () { step(1); });
  row.addEventListener('scroll', function () { window.requestAnimationFrame(state); }, { passive: true });
  window.addEventListener('resize', state);
  function gone() { box.remove(); var t = document.querySelector('a[href="#tours"]'); if (t && t.closest('.dtabs')) t.remove(); }
})();
</script>
<?php endif; ?>
