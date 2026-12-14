<?php
/**
 * @var array $country @var array $place @var array $things @var array $nearby @var array $photos @var array $counts
 * @var array $reviews @var int $rtotal @var int $rpage @var string $sort @var array $dist @var ?array $mine
 */
require APP_PATH . '/Views/partials/site-header.php';
$d = $place;
$cat = \App\Repos\Places::CATEGORIES[$d['category']] ?? '';
// what kind of place it is, as one word for the tag above the name
$kind = ['cities' => 'City', 'regions' => 'Region', 'nature' => 'Nature spot', 'beaches' => 'Beach', 'islands' => 'Island', 'mountains' => 'Hills and mountains', 'sights' => 'Landmark'][$d['category']] ?? '';
$osm = $d['lat'] !== null ? sprintf('https://www.openstreetmap.org/?mlat=%1$s&mlon=%2$s#map=11/%1$s/%2$s', $d['lat'], $d['lon']) : null;
$base = '/destinations/' . $country['slug'] . '/' . $d['slug'];
$thingsUrl = $base . '/things-to-do';
$shown = array_slice($photos, 0, 5);
$tcats = \App\Repos\Things::CATEGORIES;
$hasTours = \App\Services\Viator::visible();
$hasStay = (bool) \App\Repos\Partners::live('hotels');
$hasExtras = (bool) \App\Repos\Partners::extras();
$nThings = (int) $d['attr_count'];
$nRev = (int) $d['rating_count'];
$avg = $d['rating_avg'] !== null ? (float) $d['rating_avg'] : null;
// one line under the name, without saying the country twice
$sub = $d['description'] ? ucfirst((string) $d['description']) : '';
if ($sub !== '' && !str_contains(mb_strtolower($sub), mb_strtolower($country['name']))) {
    $sub .= ', ' . $country['name'];
}
$sub = $sub !== '' ? $sub : $country['name'];
// quick guide
arsort($counts);
$best = array_slice(array_keys(array_filter($counts, static fn($k) => isset($tcats[$k]), ARRAY_FILTER_USE_KEY)), 0, 2);
$days = $nThings >= 20 ? 3 : ($nThings >= 8 ? 2 : 1);
$catIcon = [
    'landmarks' => '<path d="M12 3l2 5h5l-4 3 1.5 5L12 13l-4.5 3L9 11 5 8h5z"/>',
    'historic' => '<path d="M4 21V9l4-3 4 3 4-3 4 3v12z"/><path d="M9 21v-5h6v5"/>',
    'museums' => '<path d="M3 21h18M5 21V10M10 21V10M14 21V10M19 21V10M2 10l10-6 10 6z"/>',
    'religious' => '<path d="M12 3c2 3 2 5 0 7-2-2-2-4 0-7z"/><path d="M4 15c2.5 3 5 4 8 4s5.5-1 8-4c-3-1-5.5-1-8 1-2.5-2-5-2-8-1z"/>',
    'nature' => '<path d="M3 20l6-10 4 6 3-4 5 8z"/>',
    'beaches' => '<path d="M2 18c2 1.5 4 1.5 6 0s4-1.5 6 0 4 1.5 6 0"/><path d="M12 14V4M12 4c-4 0-7 2-8 5h16c-1-3-4-5-8-5z"/>',
    'family' => '<circle cx="12" cy="7" r="3"/><path d="M6 21v-3a6 6 0 0112 0v3"/>',
    'markets' => '<path d="M5 8h14l-1 12H6z"/><path d="M9 8V6a3 3 0 016 0v2"/>',
    'venues' => '<path d="M4 10h16v10H4z"/><path d="M4 10l8-6 8 6"/>',
];
$ico = static fn(string $path) => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $path . '</svg>';
?>
<style>
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
/* the top of the page: name, one line about it, three quick facts, and what you can do */
.dtop{display:flex;align-items:flex-end;justify-content:space-between;gap:18px 28px;flex-wrap:wrap;margin:16px 0 18px}
.dtop .tag{display:inline-flex;align-items:center;gap:6px;margin:0 0 10px;padding:5px 11px 5px 9px;border-radius:99px;background:var(--hibiscus-soft);color:var(--hibiscus-dark);font-size:13px;font-weight:800}
.dtop .tag svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
.dtop h1{margin:0;font-size:clamp(40px,5.4vw,64px);letter-spacing:-.045em;line-height:.98}
.dtop .sub{margin:10px 0 0;color:#3E4260;font-size:18px;line-height:1.4}
.dtop .acts{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.dtop .acts .ib{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:52px;padding:0 16px;border-radius:16px;border:1.5px solid var(--line);background:#fff;font:inherit;font-weight:800;font-size:15px;color:var(--ink);text-decoration:none;cursor:pointer;transition:border-color .15s,color .15s,transform .15s}
.dtop .acts .ib:hover{border-color:var(--hibiscus);color:var(--hibiscus-dark);transform:translateY(-1px)}
.dtop .acts .btn{min-height:52px;gap:9px;box-shadow:0 8px 22px -10px rgba(240,48,110,.7)}
.dtop .acts .btn:hover{transform:translateY(-1px)}
.dtop .acts svg{width:19px;height:19px;flex:none;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.dfacts{display:flex;flex-wrap:wrap;gap:10px;list-style:none;margin:0 0 20px;padding:0}
.dfacts a{display:flex;align-items:center;gap:10px;min-height:48px;padding:6px 16px 6px 6px;border-radius:99px;background:#fff;border:1.5px solid var(--line);color:var(--ink);text-decoration:none;font-size:14.5px;line-height:1.2;transition:border-color .15s,transform .15s}
.dfacts a:hover{border-color:currentColor;transform:translateY(-1px)}
.dfacts i{flex:none;display:grid;place-items:center;width:36px;height:36px;border-radius:50%}
.dfacts i svg{width:18px;height:18px;fill:none;stroke-width:2.1;stroke-linecap:round;stroke-linejoin:round}
.dfacts b{font-weight:800}
.dfacts span{color:var(--muted);font-weight:600}
.dfacts .f-rate i{background:#FFF1CC}.dfacts .f-rate svg{stroke:#D99A00;fill:#FFC933}
.dfacts .f-rate a:hover{color:#B37F00}
.dfacts .f-rank i{background:var(--hibiscus-soft)}.dfacts .f-rank svg{stroke:var(--hibiscus-dark)}
.dfacts .f-rank a:hover{color:var(--hibiscus-dark)}
.dfacts .f-todo i{background:#DDF6EA}.dfacts .f-todo svg{stroke:#14915A}
.dfacts .f-todo a:hover{color:#14915A}
.dfacts .f-new a{border-style:dashed}
.dfacts .f-new span{color:var(--hibiscus-dark);font-weight:800}
.dfacts .stars{display:inline-flex}
.mosaic{position:relative;display:grid;grid-template-columns:2fr 1fr 1fr;grid-template-rows:repeat(2,clamp(170px,17vw,250px));gap:8px;border-radius:24px;overflow:hidden}
.mosaic.n1{grid-template-columns:1fr;grid-template-rows:clamp(300px,36vw,520px)}
.mosaic.n2{grid-template-columns:2fr 1fr;grid-template-rows:clamp(300px,34vw,508px)}
.mosaic.n3{grid-template-columns:2fr 1fr}
.mosaic .m{position:relative;border:0;padding:0;margin:0;background:var(--hibiscus-soft);cursor:zoom-in;overflow:hidden;font:inherit}
.mosaic .m img{width:100%;height:100%;object-fit:cover;object-position:center 45%;display:block;transition:transform .8s cubic-bezier(.2,.8,.2,1)}
.mosaic .m:hover img{transform:scale(1.04)}
.mosaic .m:first-child{grid-row:1/3}
.mosaic.n1 .m:first-child,.mosaic.n2 .m:first-child{grid-row:auto}
.mosaic.n4 .m:nth-child(4){grid-column:2/4}
.mosaic .m span{position:absolute;left:8px;bottom:8px;max-width:calc(100% - 16px);background:rgba(14,16,36,.62);color:#fff;font-size:12.5px;font-weight:700;padding:4px 9px;border-radius:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mosaic .all{position:absolute;right:14px;bottom:14px;display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 16px;border-radius:12px;border:0;background:#fff;font:inherit;font-weight:800;font-size:14px;color:var(--ink);box-shadow:0 6px 18px rgba(14,16,36,.2);cursor:pointer}
.mosaic.none{display:flex;align-items:center;justify-content:center;height:200px;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/80px no-repeat}
.dtabs{position:sticky;top:68px;z-index:6;background:#fff;border-bottom:1px solid var(--line);margin:20px 0 0;display:flex;gap:2px;overflow-x:auto;scrollbar-width:none}
.dtabs a{flex:none;padding:14px 14px;font-weight:800;font-size:15px;color:var(--muted);text-decoration:none;border-bottom:3px solid transparent}
.dtabs a:hover{color:var(--ink)}
.dtabs a.on{color:var(--ink);border-bottom-color:var(--hibiscus)}
.dtabs a small{font-weight:700;color:var(--muted);margin-left:5px}
.dgrid{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:40px;align-items:start;margin-top:28px}
.dmain>section,.dmain>div{scroll-margin-top:130px}
.dmain>section{margin:0 0 52px}
.dmain h2{margin:0 0 14px;font-size:26px;letter-spacing:-.02em}
.guide{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin:0 0 28px}
.gcard{display:flex;flex-direction:column;gap:5px;padding:16px;border-radius:18px;border:1px solid var(--line);background:#fff;text-decoration:none;color:var(--ink);min-width:0;transition:border-color .15s,transform .15s}
a.gcard:hover{border-color:var(--hibiscus);transform:translateY(-2px)}
.gcard svg{width:28px;height:28px;stroke:var(--hibiscus-dark);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;margin-bottom:2px}
.gcard small{font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}
.gcard b{font-size:16.5px;line-height:1.25}
.gcard span{font-size:13px;color:var(--muted);line-height:1.35}
.about p.summary{margin:0;font-size:17px;line-height:1.7}
.about .clamp{display:-webkit-box;-webkit-line-clamp:5;-webkit-box-orient:vertical;overflow:hidden}
.about button.more{margin-top:6px;border:0;background:none;padding:6px 0;font:inherit;font-weight:800;color:var(--hibiscus-dark);cursor:pointer}
.chips{display:flex;gap:8px;overflow-x:auto;padding:2px 0 14px;scrollbar-width:none}
.chips button{flex:none;display:inline-flex;align-items:center;gap:6px;min-height:42px;padding:0 15px;border-radius:99px;border:1.5px solid var(--line);background:#fff;font:inherit;font-weight:800;font-size:14px;color:var(--ink);cursor:pointer}
.chips button small{color:var(--muted);font-weight:700}
.chips button[aria-pressed="true"]{background:var(--ink);border-color:var(--ink);color:#fff}
.chips button[aria-pressed="true"] small{color:#C9CBD6}
.dmain .cards{grid-template-columns:repeat(auto-fill,minmax(220px,1fr))}
.dmain .seeall{display:inline-flex;align-items:center;min-height:48px;margin-top:16px;padding:0 20px;border-radius:14px;border:2px solid var(--line);font-weight:800;color:var(--ink);text-decoration:none}
.dmain .seeall:hover{border-color:var(--hibiscus);color:var(--hibiscus-dark)}
.dmain section.rv,.dmain .tours,.dmain .stay,.dmain .extras,.dmain .near{margin-top:0;margin-bottom:52px}
.side{position:sticky;top:130px;display:flex;flex-direction:column;gap:16px}
.pcard{background:var(--bg-soft);border:1px solid #F6D3DF;border-radius:24px;padding:22px}
.pcard h3{margin:0 0 4px;font-size:20px;letter-spacing:-.01em}
.pcard p{margin:0 0 14px;color:var(--muted);font-size:14.5px}
.pcard .lbl{display:block;font-size:13px;font-weight:800;margin:0 0 6px}
.pcard .row{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-bottom:12px}
.pcard .row label{position:relative}
.pcard .row input{position:absolute;opacity:0;pointer-events:none}
.pcard .row span{display:flex;align-items:center;justify-content:center;min-height:46px;border-radius:12px;border:2px solid #F1C6D5;background:#fff;font-weight:800;font-size:14px;cursor:pointer}
.pcard .row input:checked+span{border-color:var(--hibiscus);background:var(--hibiscus-btn);color:#fff}
.pcard .row input:focus-visible+span{outline:3px solid var(--ink);outline-offset:2px}
.pcard button{width:100%;min-height:54px;border-radius:16px;border:0;background:var(--hibiscus-btn);color:#fff;font:inherit;font-weight:800;font-size:16px;cursor:pointer}
.pcard button:hover{background:var(--hibiscus-dark)}
.gtk{background:#fff;border:1px solid var(--line);border-radius:24px;padding:18px 20px}
.gtk h3{margin:0 0 10px;font-size:16px}
.gtk ul{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:9px;font-size:14.5px}
.gtk li{display:flex;justify-content:space-between;gap:12px}
.gtk li span{color:var(--muted)}
.gtk a{font-weight:800;color:var(--hibiscus-dark);text-decoration:none}
.revcta{display:flex;flex-direction:column;gap:8px;background:#fff;border:1px solid var(--line);border-radius:24px;padding:18px 20px}
.revcta b{font-size:16px}
.revcta span{font-size:14px;color:var(--muted)}
.revcta a{align-self:flex-start;display:inline-flex;align-items:center;min-height:44px;padding:0 16px;border-radius:12px;border:2px solid var(--ink);font-weight:800;color:var(--ink);text-decoration:none}
.revcta a:hover{background:var(--ink);color:#fff}
.lb{position:fixed;inset:0;z-index:60;background:rgba(14,16,36,.95);display:none;flex-direction:column}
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
@media (max-width:1060px){.dgrid{grid-template-columns:minmax(0,1fr)}.side{position:static;display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr))}.guide{grid-template-columns:repeat(2,1fr)}}
@media (max-width:700px){
  .mosaic,.mosaic.n1,.mosaic.n2,.mosaic.n3,.mosaic.n4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));grid-template-rows:auto 64px;border-radius:20px;gap:6px;height:auto}
  .mosaic .m:first-child{grid-column:1/-1;grid-row:1;aspect-ratio:4/3;border-radius:0}
  .mosaic .m:nth-child(n+6){display:none}
  .mosaic .m:not(:first-child){grid-column:auto!important;grid-row:2!important}
  .mosaic .m:not(:first-child) span{display:none}
  .mosaic.n1{grid-template-rows:auto}
  .mosaic .all{right:10px;bottom:80px;min-height:40px;padding:0 13px;font-size:13px}
  .mosaic.n1 .all{bottom:10px}
  .dtop .acts{width:100%}.dtop .acts .btn{order:-1;flex:1 1 100%;justify-content:center}.dtop .acts .ib{flex:1}
  .dfacts{gap:8px}.dfacts a{min-height:42px;padding-right:13px;font-size:13.5px}.dfacts i{width:30px;height:30px}
  .gcard{padding:13px}
  .dmain .cards{grid-template-columns:repeat(2,1fr)}
}
</style>
<main class="wrap dp">
  <nav class="crumbs" aria-label="Breadcrumb"><a href="/destinations">Destinations</a><span>/</span><a href="/destinations/<?= e($country['slug']) ?>"><?= e($country['name']) ?></a><span>/</span><span aria-current="page"><?= e($d['name']) ?></span></nav>

  <header class="dtop">
    <div>
      <?php if ($kind): ?><p class="tag"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-5.5-7-11a7 7 0 0114 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg><?= e($kind) ?> in <?= e($country['name']) ?></p><?php endif; ?>
      <h1><?= e($d['name']) ?></h1>
      <p class="sub"><?= e($sub) ?></p>
    </div>
    <div class="acts">
      <button type="button" class="ib" id="dshare"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg><span>Share</span></button>
      <?php if ($osm): ?><a class="ib" href="<?= e($osm) ?>" rel="noopener" target="_blank"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4L3 6.5v13.5l6-2.5 6 2.5 6-2.5V4l-6 2.5z"/><path d="M9 4v13.5M15 6.5V20"/></svg><span>Map</span></a><?php endif; ?>
      <a class="btn primary" href="/plan?to=<?= (int) $d['id'] ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="3"/><path d="M8 3v4M16 3v4M3.5 10h17M12 13v5M9.5 15.5h5"/></svg>Plan a trip here</a>
    </div>
  </header>
  <ul class="dfacts" aria-label="Quick facts">
    <?php if ($nRev > 0): ?>
      <li class="f-rate"><a href="#reviews"><i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 2.6l2.8 6.1 6.6.7-5 4.5 1.4 6.5L12 17.1l-5.8 3.3 1.4-6.5-5-4.5 6.6-.7z"/></svg></i><b><?= e(number_format($avg, 1)) ?></b><span><?= $nRev ?> <?= $nRev === 1 ? 'review' : 'reviews' ?></span></a></li>
    <?php else: ?>
      <li class="f-rate f-new"><a href="<?= e($base) ?>/review"><i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 2.6l2.8 6.1 6.6.7-5 4.5 1.4 6.5L12 17.1l-5.8 3.3 1.4-6.5-5-4.5 6.6-.7z"/></svg></i><b>No reviews yet</b><span>Write the first</span></a></li>
    <?php endif; ?>
    <?php if ((int) $d['rank_in_country'] > 0): ?>
      <li class="f-rank"><a href="/destinations/<?= e($country['slug']) ?>"><i aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="6"/><path d="M8.5 13.8L7 22l5-3 5 3-1.5-8.2"/></svg></i><b>#<?= (int) $d['rank_in_country'] ?></b><span>of <?= (int) ($country['dest_count'] ?? 0) > (int) $d['rank_in_country'] ? (int) $country['dest_count'] . ' ' : '' ?>places to visit in <?= e($country['name']) ?></span></a></li>
    <?php endif; ?>
    <?php if ($nThings > 0): ?>
      <li class="f-todo"><a href="#things"><i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 11l3 3 8-8"/><path d="M20 12v6a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h9"/></svg></i><b><?= $nThings ?></b><span>things to do</span></a></li>
    <?php endif; ?>
  </ul>

  <?php if ($shown): ?>
    <div class="mosaic n<?= min(5, count($shown)) ?>" id="mosaic">
      <?php foreach ($shown as $i => $ph): ?>
        <button type="button" class="m" data-i="<?= $i ?>" aria-label="Open photo: <?= e($ph['name']) ?>">
          <img <?= $i ? 'src="' . e($ph['src']) . '"' : wide_img($ph['src']) ?> alt="<?= e($ph['name']) ?>" <?= $i ? 'loading="lazy" ' : 'fetchpriority="high" ' ?>decoding="async" onerror="this.parentNode.remove()">
          <?php if ($ph['href']): ?><span><?= e($ph['name']) ?></span><?php endif; ?>
        </button>
      <?php endforeach; ?>
      <?php if (count($photos) > 1): ?><button type="button" class="all" data-i="0"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>See all <?= count($photos) ?> photos</button><?php endif; ?>
    </div>
  <?php else: ?>
    <div class="mosaic none" role="img" aria-label="No photo yet"></div>
  <?php endif; ?>
  <?php if ($photos || $d['summary']): ?>
    <details class="credits"><summary>Sources and credits</summary><ol>
      <?php if ($d['summary']): ?><li>Text: from the <a href="<?= e(\App\Services\Wikivoyage::pageUrl($d['wikivoyage_title'])) ?>" rel="noopener">Wikivoyage guide to <?= e($d['wikivoyage_title']) ?></a>, <a href="https://creativecommons.org/licenses/by-sa/4.0/" rel="noopener license">CC BY-SA 4.0</a>, shortened</li><?php endif; ?>
      <?php foreach ($photos as $ph): ?><li><?= e($ph['name']) ?>: <?= e($ph['author']) ?>, <?php if ($ph['license_url']): ?><a href="<?= e($ph['license_url']) ?>" rel="noopener license"><?= e($ph['license']) ?></a><?php else: ?><?= e($ph['license']) ?><?php endif; ?>, via <a href="<?= e($ph['page']) ?>" rel="noopener">Wikimedia Commons</a></li><?php endforeach; ?>
    </ol></details>
  <?php endif; ?>

  <nav class="dtabs" id="dtabs" aria-label="On this page">
    <a href="#overview">Overview</a>
    <?php if ($things): ?><a href="#things">Things to do<small><?= $nThings ?></small></a><?php endif; ?>
    <?php if (!empty($food)): ?><a href="#food">Where to eat<small><?= (int) ($foodTotal ?? $d['rest_count']) ?></small></a><?php endif; ?>
    <a href="#reviews">Reviews<small><?= $nRev ?></small></a>
    <?php if ($hasTours): ?><a href="#tours">Tours</a><?php endif; ?>
    <?php if ($hasStay): ?><a href="#stay">Where to stay</a><?php endif; ?>
    <?php if ($hasExtras): ?><a href="#extras">Getting around</a><?php endif; ?>
    <?php if ($nearby): ?><a href="#nearby">Nearby</a><?php endif; ?>
  </nav>

  <div class="dgrid">
    <div class="dmain">
      <section id="overview" aria-labelledby="ov-h">
        <h2 id="ov-h" class="sr">Overview</h2>
        <div class="guide">
          <?php if ($best): ?>
            <a class="gcard" href="<?= e($thingsUrl) ?>?type=<?= e($best[0]) ?>"><?= $ico($catIcon[$best[0]] ?? $catIcon['landmarks']) ?><small>Best for</small>
              <b><?= e(implode(' and ', array_map(static fn($k) => $tcats[$k], $best))) ?></b><span><?= (int) $counts[$best[0]] ?> <?= e(mb_strtolower($tcats[$best[0]])) ?> to see</span></a>
          <?php endif; ?>
          <a class="gcard" href="/plan?to=<?= (int) $d['id'] ?>&amp;days=<?= $days ?>"><?= $ico('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>') ?><small>Time to spend</small>
            <b><?= $days === 1 ? 'A day' : $days . ' days' ?></b><span>to see the highlights. Build a plan</span></a>
          <a class="gcard" href="#reviews"><?= $ico('<path d="M12 2.6l2.8 6.1 6.6.7-5 4.5 1.4 6.5L12 17.1l-5.8 3.3 1.4-6.5-5-4.5 6.6-.7z"/>') ?><small>Travellers say</small>
            <?php if ($nRev > 0): ?><b><?= e(number_format($avg, 1)) ?> out of 5</b><span>from <?= $nRev ?> <?= $nRev === 1 ? 'review' : 'reviews' ?></span>
            <?php else: ?><b>No reviews yet</b><span>Been there? Share your tips</span><?php endif; ?></a>
          <?php if ($things): $top = $things[0]; ?>
            <a class="gcard" href="/things-to-do/<?= e($country['slug']) ?>/<?= e($top['slug']) ?>"><?= $ico('<path d="M12 21s-7-5.5-7-11a7 7 0 0114 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>') ?><small>Must see</small>
              <b><?= e($top['name']) ?></b><span><?= e($tcats[$top['category']] ?? 'Top sight') ?></span></a>
          <?php endif; ?>
        </div>
        <div class="about">
          <h2>About <?= e($d['name']) ?></h2>
          <?php if ($d['summary']): ?>
            <p class="summary clamp" id="about-t"><?= e($d['summary']) ?></p>
            <button type="button" class="more" id="about-m" hidden>Read more</button>
          <?php else: ?>
            <p class="summary"><?= e($d['name']) ?> is in <?= e($country['name']) ?><?= $nThings > 0 ? ', with ' . $nThings . ' things to do listed on inoutin' : '' ?>.</p>
          <?php endif; ?>
        </div>
      </section>

      <?php if ($things): $present = array_values(array_unique(array_column($things, 'category'))); ?>
        <section id="things" aria-labelledby="th-h">
          <h2 id="th-h">Top things to do in <?= e($d['name']) ?></h2>
          <?php if (count($present) > 1): ?>
            <div class="chips" role="group" aria-label="Show only">
              <button type="button" aria-pressed="true" data-cat="">All</button>
              <?php foreach ($tcats as $k => $label): if (!in_array($k, $present, true)) continue; ?><button type="button" aria-pressed="false" data-cat="<?= e($k) ?>" data-label="<?= e(mb_strtolower($label)) ?>"><?= e($label) ?> <small><?= (int) ($counts[$k] ?? 0) ?></small></button><?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="cards" id="thcards">
            <?php $countrySlug = $country['slug']; $showRank = true; $showPlace = false;
            foreach ($things as $i => $t) { $t['rank'] = $i + 1; echo '<div data-cat="' . e($t['category']) . '" style="display:contents">'; require APP_PATH . '/Views/partials/thing-card.php'; echo '</div>'; } ?>
          </div>
          <a class="seeall" id="seeall" href="<?= e($thingsUrl) ?>" data-base="<?= e($thingsUrl) ?>" data-all="See all <?= $nThings ?> things to do">See all <?= $nThings ?> things to do</a>
        </section>
      <?php endif; ?>

      <?php if (!empty($food)): ?>
        <section id="food" class="near" aria-labelledby="food-h">
          <div class="sechead"><h2 id="food-h"><?= !empty($foodAround) ? 'Where to eat around ' : 'Where to eat in ' ?><?= e($d['name']) ?></h2><a href="<?= e($base) ?>/restaurants">See all <?= (int) ($foodTotal ?? $d['rest_count']) ?> restaurants</a></div>
          <div class="cards">
            <?php $countrySlug = $country['slug']; $showRank = true;
            foreach ($food as $i => $rc) { $rc['rank'] = $i + 1; require APP_PATH . '/Views/partials/restaurant-card.php'; } ?>
          </div>
        </section>
      <?php endif; ?>

      <?php if (!empty($blogPosts)): ?>
        <section class="near" aria-labelledby="blog-h">
          <div class="sechead"><h2 id="blog-h">From the blog</h2><a href="/blog">More travel stories</a></div>
          <div class="cards">
            <?php foreach ($blogPosts as $bp): ?>
              <a class="card" href="/blog/<?= e($bp['slug']) ?>">
                <div class="ph"><?php if ($bp['cover_file']): ?><img src="/media/b/<?= e($bp['cover_file']) ?>.jpg?s=m" alt="<?= e((string) $bp['cover_alt']) ?>" loading="lazy" decoding="async" width="360" height="270"><?php endif; ?></div>
                <div class="body"><h3><?= e($bp['title']) ?></h3><p><?= (int) $bp['reading_min'] ?> min read<?= $bp['category'] ? ' · ' . e($bp['category']) : '' ?></p></div>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

      <?php $rvSubject = ['name' => $d['name'], 'url' => $base, 'avg' => $avg, 'count' => $nRev]; require APP_PATH . '/Views/partials/reviews.php'; ?>

      <?php $toursName = $d['name']; $toursParam = 'd'; $toursId = (int) $d['id']; require APP_PATH . '/Views/partials/tours.php'; ?>
      <?php $stayName = $d['name']; $stayParam = 'd'; $stayId = (int) $d['id']; require APP_PATH . '/Views/partials/stay.php'; ?>
      <?php $flName = $d['name']; $flLat = $d['lat']; $flLon = $d['lon']; require APP_PATH . '/Views/partials/flights-box.php'; ?>
      <div id="extras"><?php $exName = $d['name']; $exQuery = 'd=' . (int) $d['id']; $exSrc = 'destination'; require APP_PATH . '/Views/partials/extras.php'; ?></div>

      <?php if ($nearby): ?>
        <section class="near" id="nearby">
          <h2>Also near <?= e($d['name']) ?></h2>
          <div class="cards">
            <?php $countrySlug = $country['slug']; $showRank = false;
            foreach ($nearby as $nd) { $d = $nd; require APP_PATH . '/Views/partials/dest-card.php'; } $d = $place; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>

    <aside class="side" aria-label="Plan and facts">
      <div class="pcard">
        <h3>Plan your days in <?= e($d['name']) ?></h3>
        <p>A day-by-day plan with travel times, tours and places to stay. Free.</p>
        <form action="/plan" method="get">
          <input type="hidden" name="to" value="<?= (int) $d['id'] ?>">
          <span class="lbl" id="dlbl">How many days?</span>
          <div class="row" role="radiogroup" aria-labelledby="dlbl">
            <?php foreach ([1, 2, 3, 5] as $n): ?><label><input type="radio" name="days" value="<?= $n ?>"<?= $n === $days ? ' checked' : '' ?>><span><?= $n ?></span></label><?php endforeach; ?>
          </div>
          <button type="submit">Build my plan</button>
        </form>
      </div>
      <div class="gtk">
        <h3>Good to know</h3>
        <ul>
          <li><span>Country</span><a href="/destinations/<?= e($country['slug']) ?>"><?= e($country['name']) ?></a></li>
          <?php if ($cat): ?><li><span>Type of place</span><b><?= e($cat) ?></b></li><?php endif; ?>
          <?php if ($nRev > 0): ?><li><span>Traveller rating</span><a href="#reviews"><?= e(number_format($avg, 1)) ?> / 5</a></li><?php endif; ?>
          <?php if ($nThings > 0): ?><li><span>Things to do</span><a href="<?= e($thingsUrl) ?>"><?= $nThings ?></a></li><?php endif; ?>
          <?php if ($osm): ?><li><span>Map</span><a href="<?= e($osm) ?>" rel="noopener">Open map &#8599;</a></li><?php endif; ?>
        </ul>
      </div>
      <div class="revcta">
        <b><?= $mine ? 'Thanks for your review' : 'Been to ' . e($d['name']) . '?' ?></b>
        <span><?= $mine ? 'You can change it any time.' : 'Help other travellers with a short review.' ?></span>
        <a href="<?= e($base) ?>/review"><?= $mine ? 'Edit your review' : 'Write a review' ?></a>
      </div>
    </aside>
  </div>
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
  /* photo gallery */
  var P = []; try { P = JSON.parse(document.getElementById('photos').textContent); } catch (e) {}
  var lb = document.getElementById('lb'), cur = 0, last = null;
  function show(i) {
    cur = (i + P.length) % P.length; var p = P[cur];
    var im = document.getElementById('lb-i'); im.src = /^\/media\/[ad]\/\d+$/.test(p.src) ? p.src + '?s=l' : p.src; im.alt = p.name;
    document.getElementById('lb-t').textContent = (cur + 1) + ' / ' + P.length + '  ' + p.name;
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
  /* share */
  var sh = document.getElementById('dshare');
  if (sh) sh.addEventListener('click', function () { var u = location.href.split('#')[0], t = sh.querySelector('span');
    if (navigator.share) { navigator.share({ title: document.title, url: u }).catch(function () {}); return; }
    if (navigator.clipboard) navigator.clipboard.writeText(u).then(function () { t.textContent = 'Link copied'; setTimeout(function () { t.textContent = 'Share'; }, 2000); }); });
  /* read more */
  var at = document.getElementById('about-t'), am = document.getElementById('about-m');
  if (at && am && at.scrollHeight > at.clientHeight + 4) { am.hidden = false;
    am.addEventListener('click', function () { var shut = at.classList.toggle('clamp'); am.textContent = shut ? 'Read more' : 'Show less'; }); }
  /* things to do filter */
  var chips = [].slice.call(document.querySelectorAll('.chips button')), seeall = document.getElementById('seeall');
  chips.forEach(function (b) { b.addEventListener('click', function () {
    var c = b.getAttribute('data-cat');
    chips.forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
    [].forEach.call(document.querySelectorAll('#thcards [data-cat]'), function (el) { el.style.display = !c || el.getAttribute('data-cat') === c ? 'contents' : 'none'; });
    if (seeall) { seeall.href = seeall.getAttribute('data-base') + (c ? '?type=' + c : ''); seeall.textContent = c ? 'See all ' + b.getAttribute('data-label') : seeall.getAttribute('data-all'); }
  }); });
  /* highlight the tab of the section in view */
  var tabs = [].slice.call(document.querySelectorAll('#dtabs a'));
  if ('IntersectionObserver' in window && tabs.length) {
    var io = new IntersectionObserver(function (en) { en.forEach(function (x) { if (!x.isIntersecting) return;
      tabs.forEach(function (a) { a.classList.toggle('on', a.getAttribute('href') === '#' + x.target.id); }); }); }, { rootMargin: '-30% 0px -65% 0px' });
    tabs.forEach(function (a) { var s = document.getElementById(a.getAttribute('href').slice(1)); if (s) io.observe(s); });
  }
})();
</script>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
