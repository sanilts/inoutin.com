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
/* a tidy grid, no sideways scrolling: 8 tours, then "Show more" */
.trow{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}
.tcard{position:relative;display:flex;flex-direction:column;border:1px solid var(--line);border-radius:22px;overflow:hidden;background:#fff;text-decoration:none;color:var(--ink);transition:transform .3s cubic-bezier(.2,.8,.2,1),box-shadow .3s,border-color .2s}
.tcard[hidden]{display:none}
.tcard:hover{transform:translateY(-5px);box-shadow:0 22px 40px -26px rgba(14,16,36,.5);border-color:transparent;color:var(--ink)}
.tcard.new{animation:tin .5s cubic-bezier(.2,.8,.2,1) both}
@keyframes tin{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
.tcard .tph{position:relative;aspect-ratio:4/3;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/34% no-repeat}
.tcard .tph img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform 1s cubic-bezier(.2,.8,.2,1)}
.tcard:hover .tph img{transform:scale(1.07)}
.tcard .fc{position:absolute;left:10px;top:10px;background:#fff;color:#0B6B4F;font-size:12px;font-weight:800;padding:4px 10px;border-radius:99px}
.tcard .du{position:absolute;right:10px;bottom:10px;display:inline-flex;align-items:center;gap:5px;background:rgba(14,16,36,.72);color:#fff;font-size:12px;font-weight:700;padding:4px 9px;border-radius:99px}
.tcard .du svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round}
.tcard .tb{padding:13px 15px 15px;display:flex;flex-direction:column;gap:7px;flex:1}
.tcard h3{margin:0;font-size:16px;line-height:1.3;letter-spacing:-.005em;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.6em}
.tcard .tr{font-size:13.5px;font-weight:700;display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.tcard .tr .st{color:#0B6B4F}
.tcard .tr small{color:var(--muted);font-weight:600}
.tcard .tr .dl{display:none}
.tcard .tp{margin-top:auto;display:flex;align-items:baseline;justify-content:space-between;gap:8px;padding-top:9px;border-top:1px solid var(--line)}
.tcard .tp b{font-size:18px}
.tcard .tp small{color:var(--muted);font-size:12.5px;font-weight:600}
.tcard .tp span{font-size:13px;font-weight:800;color:var(--hibiscus-dark)}
.tmore{display:flex;justify-content:center;margin-top:22px}
.tmore[hidden]{display:none}
.tmore button{display:inline-flex;align-items:center;gap:8px;min-height:50px;padding:0 24px;border-radius:99px;border:2px solid var(--ink);background:#fff;color:var(--ink);font:inherit;font-weight:800;font-size:15px;cursor:pointer;transition:background .2s,color .2s}
.tmore button:hover{background:var(--ink);color:#fff}
@media (max-width:1000px){.trow{grid-template-columns:repeat(2,minmax(0,1fr))}}
/* phones: one tour per row, photo on the left, so a list is easy to read */
@media (max-width:640px){
  .trow{grid-template-columns:minmax(0,1fr);gap:12px}
  .tcard{flex-direction:row;border-radius:18px}
  .tcard .tph{flex:none;width:118px;aspect-ratio:auto;min-height:100%}
  .tcard .fc{left:6px;top:6px;font-size:10.5px;padding:3px 7px}
  .tcard .du{display:none}
  .tcard .tr .dl{display:inline}
  .tcard .tb{padding:11px 12px 12px;gap:5px;min-width:0}
  .tcard h3{font-size:14.5px;min-height:0}
  .tcard .tp{padding-top:6px}.tcard .tp b{font-size:16px}
  .tours .sk{min-height:118px}
}
.tours .disc{margin:14px 0 0;font-size:13px;color:var(--muted);line-height:1.5}
.tours .sk{border-radius:22px;background:#F4F4F8;min-height:330px;animation:tpulse 1.2s ease-in-out infinite}
@keyframes tpulse{50%{opacity:.55}}
</style>
<section class="tours" id="tours" aria-labelledby="tours-h" hidden data-src="/api/tours?<?= e($toursParam) ?>=<?= (int) $toursId ?>&amp;src=<?= $toursParam === 'a' ? 'attraction' : 'destination' ?>">
  <div class="sechead"><div><h2 id="tours-h">Tours and experiences<?= $toursParam === 'a' ? ' at ' : ' in ' ?><?= e($toursName) ?></h2>
    <p>Guided tours, activities and day trips you can book on Viator.</p></div></div>
  <div class="trow" id="tours-row"><div class="sk"></div><div class="sk"></div><div class="sk"></div><div class="sk"></div></div>
  <div class="tmore" id="tours-more" hidden><button type="button">Show more tours <span aria-hidden="true">&darr;</span></button></div>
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
      if (t.duration) { var dc = document.createElement('span'); dc.className = 'du'; dc.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>'; dc.appendChild(document.createTextNode(t.duration)); ph.appendChild(dc); }
      var b = document.createElement('div'); b.className = 'tb';
      var h = document.createElement('h3'); h.textContent = t.title; b.appendChild(h);
      var r = document.createElement('div'); r.className = 'tr';
      if (t.rating) { var s = document.createElement('span'); s.className = 'st'; s.textContent = '★ ' + t.rating.toFixed(1); r.appendChild(s);
        var n = document.createElement('small'); n.textContent = '(' + t.reviews.toLocaleString() + ' reviews)'; r.appendChild(n); }
      if (t.duration) { var du = document.createElement('small'); du.className = 'dl'; du.textContent = (t.rating ? '· ' : '') + t.duration; r.appendChild(du); }
      b.appendChild(r);
      var p = document.createElement('div'); p.className = 'tp';
      var pr = document.createElement('div');
      if (t.price) { var sm = document.createElement('small'); sm.textContent = 'from '; pr.appendChild(sm); var bb = document.createElement('b'); bb.textContent = t.price; pr.appendChild(bb); }
      p.appendChild(pr);
      var go = document.createElement('span'); go.textContent = 'See on Viator ↗'; p.appendChild(go);
      b.appendChild(p);
      a.appendChild(ph); a.appendChild(b); row.appendChild(a);
    });
    page(true);
  }).catch(gone);
  /* show a few tours, then more on request: no sideways scrolling */
  var more = document.getElementById('tours-more'), shown = 0;
  function page(first) {
    var cards = row.querySelectorAll('.tcard'), step = window.matchMedia('(max-width:640px)').matches ? 4 : 8, upto = shown + step;
    var cols = getComputedStyle(row).gridTemplateColumns.split(' ').length || 1;
    if (first && cards.length < upto && cards.length >= cols) upto = Math.floor(cards.length / cols) * cols; // whole rows only
    [].forEach.call(cards, function (c, i) {
      if (i < upto) { if (c.hidden || first) { c.hidden = false; if (!first) c.classList.add('new'); } } else c.hidden = true;
    });
    shown = Math.min(upto, cards.length);
    var left = cards.length - shown;
    more.hidden = left <= 0;
    if (left > 0) more.querySelector('button').firstChild.nodeValue = 'Show ' + Math.min(left, step) + ' more tours ';
  }
  more.querySelector('button').addEventListener('click', function () { page(false); });
  function gone() { box.remove(); var t = document.querySelector('a[href="#tours"]'); if (t && t.closest('.dtabs')) t.remove(); }
})();
</script>
<?php endif; ?>
