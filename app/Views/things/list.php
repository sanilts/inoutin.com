<?php
require APP_PATH . '/Views/partials/site-header.php';
$cats = App\Repos\Things::CATEGORIES;
$all = array_sum($counts);
$link = static fn(?string $t, int $p = 1) => $base . ($t || $p > 1 ? '?' . http_build_query(array_filter(['type' => $t, 'page' => $p > 1 ? $p : null])) : '');
?>
<main class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb">
    <a href="/destinations">Destinations</a><span>/</span>
    <a href="/destinations/<?= e($country['slug']) ?>"><?= e($country['name']) ?></a>
    <?php if ($place): ?><span>/</span><a href="/destinations/<?= e($country['slug']) ?>/<?= e($place['slug']) ?>"><?= e($place['name']) ?></a><?php endif; ?>
  </nav>
  <section class="chead">
    <h1>Things to do in <?= e($name) ?></h1>
    <p><?= $all ?> <?= $all === 1 ? 'place' : 'places' ?> to see, ranked by how well known they are<?= $place ? '' : ' across ' . e($country['name']) ?></p>
  </section>
  <?php if ($all === 0): ?>
    <p>We have not listed things to do here yet. <a href="/destinations/<?= e($country['slug']) ?><?= $place ? '/' . e($place['slug']) : '' ?>">Back to <?= e($name) ?></a></p>
  <?php else: ?>
  <nav class="filters" aria-label="Filter by type">
    <a href="<?= e($link(null)) ?>"<?= $type === null ? ' aria-current="true"' : '' ?>>All <small><?= $all ?></small></a>
    <?php foreach ($cats as $key => $label): if (empty($counts[$key])) continue; ?>
      <a href="<?= e($link($key)) ?>"<?= $type === $key ? ' aria-current="true"' : '' ?>><?= e($label) ?> <small><?= (int) $counts[$key] ?></small></a>
    <?php endforeach; ?>
  </nav>
  <h2 class="sr-only">Things to do</h2>
  <div class="cards">
    <?php $countrySlug = $country['slug']; $showRank = $type === null; $showPlace = $place === null;
    foreach ($things as $i => $t) { $t['rank'] = ($page - 1) * App\Repos\Things::PER_PAGE + $i + 1; require APP_PATH . '/Views/partials/thing-card.php'; } ?>
  </div>
  <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Pages">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <?php if ($p === $page): ?><span aria-current="page"><?= $p ?></span><?php else: ?><a href="<?= e($link($type, $p)) ?>"><?= $p ?></a><?php endif; ?>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
  <?php endif; ?>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
