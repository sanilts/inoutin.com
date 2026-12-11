<?php
/** @var array $country @var array $place @var array $things @var array $nearby @var array $photos @var array $counts */
require APP_PATH . '/Views/partials/site-header.php';
$d = $place;
$cat = \App\Repos\Places::CATEGORIES[$d['category']] ?? '';
$osm = $d['lat'] !== null ? sprintf('https://www.openstreetmap.org/?mlat=%1$s&mlon=%2$s#map=11/%1$s/%2$s', $d['lat'], $d['lon']) : null;
$thingsUrl = '/destinations/' . $country['slug'] . '/' . $d['slug'] . '/things-to-do';
$shown = array_slice($photos, 0, 5);
$tcats = \App\Repos\Things::CATEGORIES;
$hasTours = \App\Services\Viator::visible();
$hasStay = (bool) \App\Repos\Partners::live('hotels');
$hasExtras = (bool) \App\Repos\Partners::extras();
?>
<style>
.dtop{display:flex;align-items:flex-end;justify-content:space-between;gap:16px 24px;flex-wrap:wrap;margin:4px 0 18px}
.dtop h1{margin:0;font-size:clamp(34px,4.6vw,54px);letter-spacing:-.035em;line-height:1.04}
.dtop .sub{margin:6px 0 0;color:var(--muted);font-size:17px}
.dtop .acts{display:flex;gap:10px;flex-wrap:wrap}
.dtop .acts button{display:inline-flex;align-items:center;gap:8px;min-height:50px;padding:0 18px;border-radius:16px;border:2px solid var(--line);background:#fff;font:inherit;font-weight:800;font-size:15px;color:var(--ink);cursor:pointer}
.dtop .acts button:hover{border-color:var(--hibiscus);color:var(--hibiscus-dark)}
.dtop .acts svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.mosaic{position:relative;display:grid;grid-template-columns:2fr 1fr 1fr;grid-template-rows:200px 200px;gap:8px;border-radius:24px;overflow:hidden}
.mosaic.n1{grid-template-columns:1fr;grid-template-rows:420px}
.mosaic.n2{grid-template-columns:2fr 1fr;grid-template-rows:410px}
.mosaic.n3{grid-template-columns:2fr 1fr;grid-template-rows:200px 200px}
.mosaic.n4{grid-template-columns:2fr 1fr 1fr;grid-template-rows:200px 200px}
.mosaic .m{position:relative;border:0;padding:0;margin:0;background:var(--hibiscus-soft);cursor:zoom-in;overflow:hidden;font:inherit}
.mosaic .m img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .5s}
.mosaic .m:hover img{transform:scale(1.04)}
.mosaic .m:first-child{grid-row:1/3}
.mosaic.n1 .m:first-child,.mosaic.n2 .m:first-child{grid-row:auto}
.mosaic.n4 .m:nth-child(4){grid-column:2/4}
.mosaic .m span{position:absolute;left:8px;bottom:8px;max-width:calc(100% - 16px);background:rgba(14,16,36,.62);color:#fff;font-size:12.5px;font-weight:700;padding:4px 9px;border-radius:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mosaic .all{position:absolute;right:14px;bottom:14px;display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 16px;border-radius:12px;border:0;background:#fff;font:inherit;font-weight:800;font-size:14px;color:var(--ink);box-shadow:0 6px 18px rgba(14,16,36,.2);cursor:pointer}
.mosaic.none{display:flex;align-items:center;justify-content:center;height:220px;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/90px no-repeat}
details.credits{margin:8px 2px 0;font-size:12.5px;color:var(--muted)}
details.credits summary{cursor:pointer;width:max-content}
details.credits ol{margin:6px 0 0;padding-left:18px;line-height:1.6}
details.credits a{color:var(--muted)}
.dtabs{position:sticky;top:64px;z-index:5;background:#fff;border-bottom:1px solid var(--line);margin:22px 0 0;display:flex;gap:4px;overflow-x:auto;scrollbar-width:none}
.dtabs a{flex:none;padding:14px 14px;font-weight:800;font-size:15px;color:var(--muted);text-decoration:none;border-bottom:3px solid transparent}
.dtabs a:hover{color:var(--ink)}
.dtabs a.on{color:var(--ink);border-bottom-color:var(--hibiscus)}
.dsec{scroll-margin-top:130px}
.ov{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(280px,1fr);gap:32px;align-items:start;margin-top:30px}
.ov h2{margin:0 0 10px;font-size:26px;letter-spacing:-.02em}
.ov .summary{margin:0;font-size:17px;line-height:1.7}
.ov .src{margin:8px 0 0;font-size:12.5px;color:var(--muted)}
.ov .goodfor{margin-top:22px}
.ov .goodfor h3{margin:0 0 10px;font-size:15px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}
.ov .goodfor div{display:flex;flex-wrap:wrap;gap:8px}
.ov .goodfor a{display:inline-flex;align-items:center;gap:6px;min-height:40px;padding:0 14px;border-radius:99px;background:#F4F4F8;font-weight:700;font-size:14px;color:var(--ink);text-decoration:none}
.ov .goodfor a b{color:var(--hibiscus-dark)}
.ov .goodfor a:hover{background:var(--hibiscus-soft)}
.pcard{background:var(--bg-soft);border:1px solid #F6D3DF;border-radius:24px;padding:22px}
.pcard h3{margin:0 0 4px;font-size:20px;letter-spacing:-.01em}
.pcard p{margin:0 0 16px;color:var(--muted);font-size:14.5px}
.pcard form{display:flex;flex-direction:column;gap:10px}
.pcard .row{display:flex;gap:8px;flex-wrap:wrap}
.pcard .row label{flex:1;min-width:72px}
.pcard .row input{position:absolute;opacity:0;pointer-events:none}
.pcard .row span{display:flex;align-items:center;justify-content:center;min-height:46px;border-radius:12px;border:2px solid #F1C6D5;background:#fff;font-weight:800;font-size:14.5px;cursor:pointer}
.pcard .row input:checked+span{border-color:var(--hibiscus);background:var(--hibiscus);color:#fff}
.pcard .row input:focus-visible+span{outline:3px solid var(--ink);outline-offset:2px}
.pcard button{min-height:54px;border-radius:16px;border:0;background:var(--hibiscus);color:#fff;font:inherit;font-weight:800;font-size:16px;cursor:pointer}
.pcard button:hover{background:var(--hibiscus-dark)}
.pcard ul{list-style:none;margin:16px 0 0;padding:14px 0 0;border-top:1px solid #F6D3DF;display:flex;flex-direction:column;gap:8px;font-size:14.5px}
.pcard ul li{display:flex;justify-content:space-between;gap:10px}
.pcard ul li span{color:var(--muted)}
.pcard ul a{font-weight:800;color:var(--hibiscus-dark);text-decoration:none}
.lb{position:fixed;inset:0;z-index:60;background:rgba(14,16,36,.94);display:none;flex-direction:column}
.lb.on{display:flex}
.lb .bar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;color:#fff}
.lb .bar b{font-size:15px}
.lb button{border:0;background:rgba(255,255,255,.12);color:#fff;border-radius:12px;min-width:48px;min-height:48px;font:inherit;font-size:22px;cursor:pointer}
.lb button:hover{background:rgba(255,255,255,.22)}
.lb .stage{flex:1;display:flex;align-items:center;justify-content:center;gap:12px;padding:0 12px;min-height:0}
.lb .stage img{max-width:100%;max-height:100%;object-fit:contain;border-radius:8px}
.lb .cap{padding:12px 16px 18px;color:#D9DAE3;font-size:13.5px;text-align:center}
.lb .cap a{color:#fff}
.lb .thumbs{display:flex;gap:6px;overflow-x:auto;padding:0 16px 16px;justify-content:center}
.lb .thumbs button{flex:none;width:64px;height:48px;padding:0;border-radius:8px;overflow:hidden;opacity:.55;border:2px solid transparent}
.lb .thumbs button.on{opacity:1;border-color:#fff}
.lb .thumbs img{width:100%;height:100%;object-fit:cover}
@media (max-width:860px){.ov{grid-template-columns:1fr}}
@media (max-width:700px){
  .mosaic,.mosaic.n1,.mosaic.n2,.mosaic.n3,.mosaic.n4{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;border-radius:20px;gap:6px;height:260px}
  .mosaic .m{flex:none;width:86%;scroll-snap-align:start;border-radius:16px}
  .mosaic .m:first-child{grid-row:auto}
  .mosaic .all{right:10px;bottom:10px}
  .dtop .acts{width:100%}.dtop .acts a,.dtop .acts button{flex:1;justify-content:center}
}
</style>
<main class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><a href="/destinations">Destinations</a><span>/</span><a href="/destinations/<?= e($country['slug']) ?>"><?= e($country['name']) ?></a></nav>

  <div class="dtop">
    <div>
      <h1><?= e($d['name']) ?></h1>
      <p class="sub"><?= e($d['description'] ? ucfirst($d['description']) : $country['name']) ?><?= $d['description'] ? ' · ' . e($country['name']) : '' ?></p>
    </div>
    <div class="acts">
      <a class="btn primary" href="/plan?to=<?= (int) $d['id'] ?>">Plan a trip here</a>
      <button type="button" id="dshare"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>Share</button>
    </div>
  </div>

  <?php if ($shown): ?>
    <div class="mosaic n<?= min(5, count($shown)) ?>" id="mosaic">
      <?php foreach ($shown as $i => $ph): ?>
        <button type="button" class="m" data-i="<?= $i ?>" aria-label="Open photo: <?= e($ph['name']) ?>">
          <img src="<?= e($ph['src']) ?>" alt="<?= e($ph['name']) ?>" <?= $i ? 'loading="lazy" ' : '' ?>decoding="async" onerror="this.parentNode.remove()">
          <?php if ($ph['href']): ?><span><?= e($ph['name']) ?></span><?php endif; ?>
        </button>
      <?php endforeach; ?>
      <?php if (count($photos) > 1): ?><button type="button" class="all" data-i="0"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>All <?= count($photos) ?> photos</button><?php endif; ?>
    </div>
    <details class="credits"><summary>Photo credits</summary><ol>
      <?php foreach ($photos as $ph): ?><li><?= e($ph['name']) ?>: <?= e($ph['author']) ?>, <?php if ($ph['license_url']): ?><a href="<?= e($ph['license_url']) ?>" rel="noopener license"><?= e($ph['license']) ?></a><?php else: ?><?= e($ph['license']) ?><?php endif; ?>, via <a href="<?= e($ph['page']) ?>" rel="noopener">Wikimedia Commons</a></li><?php endforeach; ?>
    </ol></details>
  <?php else: ?>
    <div class="mosaic none" role="img" aria-label="No photo yet"></div>
  <?php endif; ?>

  <nav class="dtabs" id="dtabs" aria-label="On this page">
    <a href="#overview">Overview</a>
    <?php if ($things): ?><a href="#things">Things to do</a><?php endif; ?>
    <?php if ($hasTours): ?><a href="#tours">Tours</a><?php endif; ?>
    <?php if ($hasStay): ?><a href="#stay">Where to stay</a><?php endif; ?>
    <?php if ($hasExtras): ?><a href="#extras">Getting around</a><?php endif; ?>
    <?php if ($nearby): ?><a href="#nearby">Nearby</a><?php endif; ?>
  </nav>

  <section class="dsec ov" id="overview" aria-labelledby="ov-h">
    <div>
      <h2 id="ov-h">About <?= e($d['name']) ?></h2>
      <?php if ($d['summary']): ?>
        <p class="summary"><?= e($d['summary']) ?></p>
        <p class="src">From the <a href="<?= e(\App\Services\Wikivoyage::pageUrl($d['wikivoyage_title'])) ?>" rel="noopener">Wikivoyage guide to <?= e($d['wikivoyage_title']) ?></a>, CC BY-SA 4.0.<?php if ($d['wikivoyage_title']): ?> <a href="<?= e(\App\Services\Wikivoyage::pageUrl($d['wikivoyage_title'])) ?>" rel="noopener">Read the full travel guide</a>.<?php endif; ?></p>
      <?php else: ?>
        <p class="summary"><?= e($d['name']) ?> is <?= $cat ? 'one of the ' . e(mb_strtolower($cat)) . ' to visit' : 'a place to visit' ?> in <?= e($country['name']) ?><?= (int) $d['attr_count'] > 0 ? ', with ' . (int) $d['attr_count'] . ' things to do listed on inoutin' : '' ?>.</p>
      <?php endif; ?>
      <?php if ($counts): arsort($counts); ?>
        <div class="goodfor"><h3>Good for</h3><div>
          <?php foreach ($counts as $k => $n): if (!isset($tcats[$k])) continue; ?><a href="<?= e($thingsUrl) ?>?type=<?= e($k) ?>"><?= e($tcats[$k]) ?> <b><?= (int) $n ?></b></a><?php endforeach; ?>
        </div></div>
      <?php endif; ?>
    </div>
    <aside class="pcard" aria-labelledby="pc-h">
      <h3 id="pc-h">Plan your days in <?= e($d['name']) ?></h3>
      <p>A day-by-day plan with travel times, tours and places to stay.</p>
      <form action="/plan" method="get">
        <input type="hidden" name="to" value="<?= (int) $d['id'] ?>">
        <div class="row" role="radiogroup" aria-label="How many days">
          <?php foreach ([1 => '1 day', 2 => '2 days', 3 => '3 days', 5 => '5 days'] as $n => $l): ?><label><input type="radio" name="days" value="<?= $n ?>"<?= $n === 3 ? ' checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?>
        </div>
        <button type="submit">Build my plan</button>
      </form>
      <ul>
        <li><span>Country</span><a href="/destinations/<?= e($country['slug']) ?>"><?= e($country['name']) ?></a></li>
        <?php if ($cat): ?><li><span>Type</span><b><?= e($cat) ?></b></li><?php endif; ?>
        <?php if ((int) $d['rank_in_country'] > 0): ?><li><span>Popularity</span><b>#<?= (int) $d['rank_in_country'] ?> in <?= e($country['name']) ?></b></li><?php endif; ?>
        <?php if ((int) $d['attr_count'] > 0): ?><li><span>Things to do</span><a href="<?= e($thingsUrl) ?>"><?= (int) $d['attr_count'] ?></a></li><?php endif; ?>
        <?php if ($osm): ?><li><span>Map</span><a href="<?= e($osm) ?>" rel="noopener">OpenStreetMap &#8599;</a></li><?php endif; ?>
      </ul>
    </aside>
  </section>

  <?php if ($things): ?>
    <section class="dsec near" id="things">
      <div class="sechead"><h2>Top things to do in <?= e($d['name']) ?></h2>
        <a href="<?= e($thingsUrl) ?>">See all <?= (int) $d['attr_count'] ?></a></div>
      <div class="cards">
        <?php $countrySlug = $country['slug']; $showRank = true; $showPlace = false;
        foreach ($things as $i => $t) { $t['rank'] = $i + 1; require APP_PATH . '/Views/partials/thing-card.php'; } ?>
      </div>
    </section>
  <?php endif; ?>

  <div class="dsec"><?php $toursName = $d['name']; $toursParam = 'd'; $toursId = (int) $d['id']; require APP_PATH . '/Views/partials/tours.php'; ?></div>
  <div class="dsec"><?php $stayName = $d['name']; $stayParam = 'd'; $stayId = (int) $d['id']; require APP_PATH . '/Views/partials/stay.php'; ?></div>
  <div class="dsec" id="extras"><?php $exName = $d['name']; $exQuery = 'd=' . (int) $d['id']; $exSrc = 'destination'; require APP_PATH . '/Views/partials/extras.php'; ?></div>

  <?php if ($nearby): ?>
    <section class="dsec near" id="nearby">
      <h2>Also near <?= e($d['name']) ?></h2>
      <div class="cards">
        <?php $countrySlug = $country['slug']; $showRank = false;
        foreach ($nearby as $nd) { $d = $nd; require APP_PATH . '/Views/partials/dest-card.php'; } $d = $place; ?>
      </div>
    </section>
  <?php endif; ?>
</main>

<?php if ($photos): ?>
<div class="lb" id="lb" role="dialog" aria-modal="true" aria-label="Photos of <?= e($place['name']) ?>" hidden>
  <div class="bar"><b id="lb-t"></b><button type="button" id="lb-x" aria-label="Close">&times;</button></div>
  <div class="stage"><button type="button" id="lb-p" aria-label="Previous photo">&lsaquo;</button><img id="lb-i" alt=""><button type="button" id="lb-n" aria-label="Next photo">&rsaquo;</button></div>
  <div class="cap" id="lb-c"></div>
  <div class="thumbs" id="lb-th"></div>
</div>
<script type="application/json" id="photos"><?= json_encode($photos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endif; ?>
<script>
(function () {
  var P = []; try { P = JSON.parse(document.getElementById('photos').textContent); } catch (e) {}
  var lb = document.getElementById('lb'), cur = 0, last = null;
  function txt(el, s) { el.textContent = s; }
  function show(i) {
    cur = (i + P.length) % P.length; var p = P[cur];
    document.getElementById('lb-i').src = p.src; document.getElementById('lb-i').alt = p.name;
    txt(document.getElementById('lb-t'), (cur + 1) + ' / ' + P.length + '  ' + p.name);
    var c = document.getElementById('lb-c'); c.textContent = 'Photo: ' + p.author + ', ' + p.license + ', via ';
    var a = document.createElement('a'); a.href = p.page; a.rel = 'noopener'; a.textContent = 'Wikimedia Commons'; c.appendChild(a);
    if (p.href) { c.appendChild(document.createTextNode(' · ')); var g = document.createElement('a'); g.href = p.href; g.textContent = 'About ' + p.name; c.appendChild(g); }
    [].forEach.call(document.querySelectorAll('#lb-th button'), function (b, k) { b.classList.toggle('on', k === cur); });
  }
  function open(i) {
    if (!lb || !P.length) return; last = document.activeElement;
    var th = document.getElementById('lb-th');
    if (!th.children.length) P.forEach(function (p, k) { var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', p.name);
      var im = new Image(); im.src = p.src; im.alt = ''; im.loading = 'lazy'; b.appendChild(im); b.addEventListener('click', function () { show(k); }); th.appendChild(b); });
    lb.hidden = false; lb.classList.add('on'); document.body.style.overflow = 'hidden'; show(i); document.getElementById('lb-x').focus();
  }
  function close() { lb.classList.remove('on'); lb.hidden = true; document.body.style.overflow = ''; if (last) last.focus(); }
  [].forEach.call(document.querySelectorAll('#mosaic [data-i]'), function (b) { b.addEventListener('click', function () { open(+b.getAttribute('data-i')); }); });
  if (lb) {
    document.getElementById('lb-x').addEventListener('click', close);
    document.getElementById('lb-p').addEventListener('click', function () { show(cur - 1); });
    document.getElementById('lb-n').addEventListener('click', function () { show(cur + 1); });
    lb.addEventListener('click', function (e) { if (e.target === lb || e.target.classList.contains('stage')) close(); });
    document.addEventListener('keydown', function (e) { if (!lb.classList.contains('on')) return;
      if (e.key === 'Escape') close(); if (e.key === 'ArrowLeft') show(cur - 1); if (e.key === 'ArrowRight') show(cur + 1); });
    var sx = null; lb.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) { if (sx === null) return; var dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 40) show(cur + (dx < 0 ? 1 : -1)); sx = null; });
  }
  var sh = document.getElementById('dshare');
  if (sh) sh.addEventListener('click', function () { var u = location.href.split('#')[0];
    if (navigator.share) { navigator.share({ title: document.title, url: u }).catch(function () {}); return; }
    if (navigator.clipboard) navigator.clipboard.writeText(u).then(function () { sh.lastChild.textContent = 'Link copied'; setTimeout(function () { sh.lastChild.textContent = 'Share'; }, 2000); }); });
  // highlight the tab of the section in view
  var tabs = [].slice.call(document.querySelectorAll('#dtabs a'));
  if ('IntersectionObserver' in window && tabs.length) {
    var io = new IntersectionObserver(function (en) { en.forEach(function (x) { if (!x.isIntersecting) return;
      tabs.forEach(function (a) { a.classList.toggle('on', a.getAttribute('href') === '#' + x.target.id); }); }); }, { rootMargin: '-35% 0px -60% 0px' });
    tabs.forEach(function (a) { var s = document.getElementById(a.getAttribute('href').slice(1)); if (s) io.observe(s); });
  }
})();
</script>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
