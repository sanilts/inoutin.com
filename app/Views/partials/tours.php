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
.trow{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(250px,1fr);gap:16px;overflow-x:auto;scroll-snap-type:x mandatory;padding:2px 2px 10px;scrollbar-width:thin}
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
.tours .disc{margin:10px 0 0;font-size:13px;color:var(--muted);line-height:1.5}
.tours .sk{border-radius:20px;background:#F4F4F8;min-height:330px;animation:tpulse 1.2s ease-in-out infinite}
@keyframes tpulse{50%{opacity:.55}}
</style>
<section class="tours" id="tours" aria-labelledby="tours-h" hidden data-src="/api/tours?<?= e($toursParam) ?>=<?= (int) $toursId ?>&amp;src=<?= $toursParam === 'a' ? 'attraction' : 'destination' ?>">
  <div class="sechead"><div><h2 id="tours-h">Tours and experiences<?= $toursParam === 'a' ? ' at ' : ' in ' ?><?= e($toursName) ?></h2>
    <p>Guided tours, activities and day trips you can book on Viator.</p></div></div>
  <div class="trow" id="tours-row"><div class="sk"></div><div class="sk"></div><div class="sk"></div></div>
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
  }).catch(gone);
  function gone() { box.remove(); var t = document.querySelector('a[href="#tours"]'); if (t && t.closest('.dtabs')) t.remove(); }
})();
</script>
<?php endif; ?>
