<?php
require APP_PATH . '/Views/partials/site-header.php';
$a = $thing;
$cat = App\Repos\Things::CATEGORIES[$a['category']] ?? '';
$osm = $a['lat'] !== null ? sprintf('https://www.openstreetmap.org/?mlat=%1$s&mlon=%2$s#map=15/%1$s/%2$s', $a['lat'], $a['lon']) : null;
$site = $a['website'] ? preg_replace('~^https?://~i', '', rtrim($a['website'], '/')) : null;
?>
<main class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb">
    <a href="/destinations/<?= e($country['slug']) ?>"><?= e($country['name']) ?></a><span>/</span>
    <?php if ($a['dest_slug']): ?><a href="/destinations/<?= e($country['slug']) ?>/<?= e($a['dest_slug']) ?>"><?= e($a['dest_name']) ?></a><span>/</span>
      <a href="/destinations/<?= e($country['slug']) ?>/<?= e($a['dest_slug']) ?>/things-to-do">Things to do</a>
    <?php else: ?><a href="/destinations/<?= e($country['slug']) ?>/things-to-do">Things to do</a><?php endif; ?>
  </nav>
  <section class="dhead">
    <div>
      <div class="dphoto<?= $a['image_file'] ? '' : ' noimg' ?>">
        <?php if ($a['image_file']): ?><img src="/media/a/<?= (int) $a['id'] ?>" alt="<?= e($a['name']) ?>" width="720" height="540" fetchpriority="high" decoding="async" onerror="this.parentNode.classList.add('noimg');this.remove()"><?php endif; ?>
      </div>
      <?php if ($a['image_file'] || $a['summary']): ?>
        <details class="credits"><summary>Sources and credits</summary><ol>
          <?php if ($a['summary']): ?><li>Text: from the <a href="<?= e(\App\Services\Wikipedia::pageUrl($a['wikipedia_title'])) ?>" rel="noopener">Wikipedia article <?= e($a['wikipedia_title']) ?></a>, <a href="https://creativecommons.org/licenses/by-sa/4.0/" rel="noopener license">CC BY-SA 4.0</a>, shortened</li><?php endif; ?>
          <?php if ($a['image_file']): ?><li>Photo: <?= e($a['image_author'] ?: 'Unknown author') ?>, <?php if ($a['image_license_url']): ?><a href="<?= e($a['image_license_url']) ?>" rel="noopener license"><?= e($a['image_license']) ?></a><?php else: ?><?= e($a['image_license']) ?><?php endif; ?>, via <a href="<?= e(\App\Services\Commons::pageUrl($a['image_file'])) ?>" rel="noopener">Wikimedia Commons</a></li><?php endif; ?>
        </ol></details>
      <?php endif; ?>
    </div>
    <div class="dinfo">
      <h1><?= e($a['name']) ?></h1>
      <p class="sub"><?= e($a['description'] ? ucfirst($a['description']) : ($a['type_label'] ? ucfirst($a['type_label']) : $country['name'])) ?></p>
      <div class="facts">
        <?php if ((int) $a['heritage'] === 1): ?><span class="badge">UNESCO World Heritage Site</span><?php endif; ?>
        <?php if ($cat): ?><a href="/destinations/<?= e($country['slug']) ?>/things-to-do?type=<?= e($a['category']) ?>"><?= e($cat) ?></a><?php endif; ?>
        <?php if ($a['dest_name']): ?><span><?= $a['distance_km'] !== null && (float) $a['distance_km'] >= 3 ? e(\App\Services\Locale::distance((float) $a['distance_km'])) . ' from ' : 'In ' ?><?= e($a['dest_name']) ?></span><?php endif; ?>
        <?php if ($a['dest_name'] && (int) $a['rank_in_dest'] <= 30): ?><span>#<?= (int) $a['rank_in_dest'] ?> of things to do in <?= e($a['dest_name']) ?></span><?php endif; ?>
        <?php if ($osm): ?><a href="<?= e($osm) ?>" rel="noopener">View on map</a><?php endif; ?>
      </div>
      <?php if ((int) $a['rating_count'] > 0): ?><p style="margin:14px 0 0"><a class="rating-line" href="#reviews"><?php $value = (float) $a['rating_avg']; require APP_PATH . '/Views/partials/stars.php'; ?> <?= e(number_format((float) $a['rating_avg'], 1)) ?> <small><?= (int) $a['rating_count'] ?> <?= (int) $a['rating_count'] === 1 ? 'review' : 'reviews' ?></small></a></p><?php endif; ?>
      <?php if ($a['summary']): ?>
        <p class="summary"><?= e($a['summary']) ?></p>
      <?php endif; ?>
      <div class="actions">
        <?php if ($a['dest_id']): ?><a class="btn primary" href="/plan?to=<?= (int) $a['dest_id'] ?>">Plan a trip to <?= e($a['dest_name']) ?></a><?php endif; ?>
        <?php if ($site): ?><a class="btn ghost" href="<?= e($a['website']) ?>" rel="noopener nofollow">Official website</a><?php endif; ?>
      </div>
    </div>
  </section>

  <?php $toursName = $a['name']; $toursParam = 'a'; $toursId = (int) $a['id']; require APP_PATH . '/Views/partials/tours.php'; ?>
  <?php $stayName = $a['name']; $stayParam = 'a'; $stayId = (int) $a['id']; require APP_PATH . '/Views/partials/stay.php'; ?>
  <?php $exName = $a['name']; $exQuery = 'a=' . (int) $a['id']; $exSrc = 'attraction'; require APP_PATH . '/Views/partials/extras.php'; ?>

  <?php $rvSubject = ['name' => $thing['name'], 'url' => "/things-to-do/{$country['slug']}/{$thing['slug']}", 'avg' => $thing['rating_avg'], 'count' => $thing['rating_count']];
        require APP_PATH . '/Views/partials/reviews.php'; ?>

  <?php if ($nearby): ?>
    <section class="near">
      <h2>Nearby things to do</h2>
      <div class="cards">
        <?php $countrySlug = $country['slug']; $showRank = false; $showPlace = false;
        foreach ($nearby as $t) { require APP_PATH . '/Views/partials/thing-card.php'; } ?>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
