<?php
require APP_PATH . '/Views/partials/site-header.php';
$d = $place;
$cat = \App\Repos\Places::CATEGORIES[$d['category']] ?? '';
$osm = $d['lat'] !== null ? sprintf('https://www.openstreetmap.org/?mlat=%1$s&mlon=%2$s#map=11/%1$s/%2$s', $d['lat'], $d['lon']) : null;
?>
<style>
.dhead{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:36px;align-items:start;margin-top:8px}
.dphoto{border-radius:24px;overflow:hidden;background:var(--hibiscus-soft);aspect-ratio:4/3}
.dphoto img{width:100%;height:100%;object-fit:cover}
.dphoto.noimg{background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/30% no-repeat}
.credit{margin:8px 2px 0;font-size:12.5px;color:var(--muted)}
.credit a{color:var(--muted)}
.dinfo h1{margin:0;font-size:clamp(34px,4.6vw,52px);letter-spacing:-.035em;line-height:1.05}
.dinfo .sub{margin:8px 0 0;color:var(--muted);font-size:17px}
.dinfo .summary{margin:20px 0 0;font-size:17px;line-height:1.65}
.dinfo .src{margin:8px 0 0;font-size:12.5px;color:var(--muted)}
.facts{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0 0}
.facts span,.facts a{font-size:13.5px;font-weight:700;padding:6px 12px;border-radius:99px;background:#F4F4F8;color:var(--ink);text-decoration:none}
.facts a:hover{background:var(--hibiscus-soft);color:var(--hibiscus-dark)}
.actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:24px}
.btn{display:inline-flex;align-items:center;min-height:50px;padding:0 22px;border-radius:16px;font-weight:800;text-decoration:none;font-size:16px}
.btn.primary{background:var(--hibiscus);color:#fff}.btn.primary:hover{background:var(--hibiscus-dark);color:#fff}
.btn.ghost{border:2px solid var(--line);color:var(--ink)}.btn.ghost:hover{border-color:var(--hibiscus);color:var(--hibiscus-dark)}
.near{margin-top:56px}
.near h2{margin:0 0 16px;font-size:26px;letter-spacing:-.02em}
@media (max-width:820px){.dhead{grid-template-columns:1fr;gap:22px}}
</style>
<main class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><a href="/destinations">Destinations</a><span>/</span><a href="/destinations/<?= e($country['slug']) ?>"><?= e($country['name']) ?></a></nav>
  <section class="dhead">
    <div>
      <div class="dphoto<?= $d['image_file'] ? '' : ' noimg' ?>">
        <?php if ($d['image_file']): ?><img src="/media/d/<?= (int) $d['id'] ?>" alt="<?= e($d['name']) ?>" width="720" height="540" onerror="this.parentNode.classList.add('noimg');this.remove()"><?php endif; ?>
      </div>
      <?php if ($d['image_file']): ?>
        <p class="credit">Photo: <?= e($d['image_author'] ?: 'Unknown author') ?>,
          <?php if ($d['image_license_url']): ?><a href="<?= e($d['image_license_url']) ?>" rel="noopener license"><?= e($d['image_license']) ?></a><?php else: ?><?= e($d['image_license']) ?><?php endif; ?>,
          via <a href="<?= e(\App\Services\Commons::pageUrl($d['image_file'])) ?>" rel="noopener">Wikimedia Commons</a></p>
      <?php endif; ?>
    </div>
    <div class="dinfo">
      <h1><?= e($d['name']) ?></h1>
      <p class="sub"><?= e($d['description'] ? ucfirst($d['description']) : $country['name']) ?></p>
      <div class="facts">
        <?php if ($cat): ?><span><?= e($cat) ?></span><?php endif; ?>
        <span>#<?= (int) $d['rank_in_country'] ?> in <?= e($country['name']) ?></span>
        <?php if ($osm): ?><a href="<?= e($osm) ?>" rel="noopener">View on map</a><?php endif; ?>
      </div>
      <?php if ($d['summary']): ?>
        <p class="summary"><?= e($d['summary']) ?></p>
        <p class="src">From the <a href="<?= e(\App\Services\Wikivoyage::pageUrl($d['wikivoyage_title'])) ?>" rel="noopener">Wikivoyage guide to <?= e($d['wikivoyage_title']) ?></a>, CC BY-SA 4.0.</p>
      <?php endif; ?>
      <div class="actions">
        <a class="btn primary" href="/plan?to=<?= (int) $d['id'] ?>">Plan a trip here</a>
        <?php if ($d['wikivoyage_title']): ?><a class="btn ghost" href="<?= e(\App\Services\Wikivoyage::pageUrl($d['wikivoyage_title'])) ?>" rel="noopener">Full travel guide</a><?php endif; ?>
      </div>
    </div>
  </section>

  <?php if ($nearby): ?>
    <section class="near">
      <h2>Also near <?= e($d['name']) ?></h2>
      <div class="cards">
        <?php $countrySlug = $country['slug']; $showRank = false;
        foreach ($nearby as $d) { require APP_PATH . '/Views/partials/dest-card.php'; } ?>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
