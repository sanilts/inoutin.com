<?php
require APP_PATH . '/Views/partials/site-header.php';
$cats = App\Repos\Places::CATEGORIES;
$all = array_sum($counts);
?>
<main class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><a href="/destinations">Destinations</a><span>/</span><a href="/destinations#<?= e(slugify($country['continent'])) ?>"><?= e($country['continent']) ?></a></nav>
  <section class="chead">
    <h1>Top places to visit in <?= e($country['name']) ?></h1>
    <p><?= $all ?> destinations<?= $country['capital'] ? ' · Capital: ' . e($country['capital']) : '' ?><?php if ((int) $country['attr_count'] > 0): ?> · <a href="/destinations/<?= e($country['slug']) ?>/things-to-do"><?= (int) $country['attr_count'] ?> things to do</a><?php endif; ?></p>
  </section>
  <nav class="filters" aria-label="Filter by type">
    <a href="/destinations/<?= e($country['slug']) ?>"<?= $type === null ? ' aria-current="true"' : '' ?>>All <small><?= $all ?></small></a>
    <?php foreach ($cats as $key => $label): if (empty($counts[$key])) continue; ?>
      <a href="/destinations/<?= e($country['slug']) ?>?type=<?= e($key) ?>"<?= $type === $key ? ' aria-current="true"' : '' ?>><?= e($label) ?> <small><?= (int) $counts[$key] ?></small></a>
    <?php endforeach; ?>
  </nav>
  <h2 class="sr-only">Places</h2>
  <div class="cards">
    <?php $countrySlug = $country['slug']; $showRank = $type === null;
    foreach ($places as $d) { require APP_PATH . '/Views/partials/dest-card.php'; } ?>
  </div>
  <?php if ($things): ?>
    <section class="near">
      <div class="sechead"><h2>Top things to do in <?= e($country['name']) ?></h2>
        <a href="/destinations/<?= e($country['slug']) ?>/things-to-do">See all <?= (int) $country['attr_count'] ?></a></div>
      <div class="cards">
        <?php $showRank = true; $showPlace = true;
        foreach ($things as $i => $t) { $t['rank'] = $i + 1; require APP_PATH . '/Views/partials/thing-card.php'; } ?>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
