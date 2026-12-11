<?php
require APP_PATH . '/Views/partials/site-header.php';
$d = $place;
$cat = \App\Repos\Places::CATEGORIES[$d['category']] ?? '';
$osm = $d['lat'] !== null ? sprintf('https://www.openstreetmap.org/?mlat=%1$s&mlon=%2$s#map=11/%1$s/%2$s', $d['lat'], $d['lon']) : null;
?>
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

  <?php $toursName = $d['name']; $toursParam = 'd'; $toursId = (int) $d['id']; require APP_PATH . '/Views/partials/tours.php'; ?>
  <?php $stayName = $d['name']; $stayParam = 'd'; $stayId = (int) $d['id']; require APP_PATH . '/Views/partials/stay.php'; ?>
  <?php $exName = $d['name']; $exQuery = 'd=' . (int) $d['id']; $exSrc = 'destination'; require APP_PATH . '/Views/partials/extras.php'; ?>

  <?php if ($things): $place = $d; ?>
    <section class="near">
      <div class="sechead"><h2>Top things to do in <?= e($place['name']) ?></h2>
        <a href="/destinations/<?= e($country['slug']) ?>/<?= e($place['slug']) ?>/things-to-do">See all <?= (int) $place['attr_count'] ?></a></div>
      <div class="cards">
        <?php $countrySlug = $country['slug']; $showRank = true; $showPlace = false;
        foreach ($things as $i => $t) { $t['rank'] = $i + 1; require APP_PATH . '/Views/partials/thing-card.php'; } ?>
      </div>
    </section>
  <?php endif; ?>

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
