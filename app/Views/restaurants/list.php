<?php
require APP_PATH . '/Views/partials/site-header.php';
use App\Repos\Restaurants;

$link = static function (array $over = []) use ($base, $f): string {
    $q = array_filter(array_merge($f, $over), static fn($v) => $v !== null && $v !== '' && $v !== 1);
    return $base . ($q ? '?' . http_build_query($q) : '');
};
$filtered = array_filter($f) !== [];
?>
<style>
.rfil{display:grid;gap:10px;margin:4px 0 24px}
.rfil .filters{margin:0}
.rfil .lbl{font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);align-self:center;margin-right:4px}
.osmnote{margin:36px 0 0;font-size:13px;color:var(--muted);line-height:1.55}
.osmnote a{color:var(--muted)}
</style>
<main class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb">
    <a href="/destinations">Destinations</a><span>/</span>
    <a href="/destinations/<?= e($country['slug']) ?>"><?= e($country['name']) ?></a><span>/</span>
    <a href="/destinations/<?= e($country['slug']) ?>/<?= e($place['slug']) ?>"><?= e($place['name']) ?></a>
  </nav>
  <section class="chead">
    <h1>Restaurants <?= !empty($around) ? 'around' : 'in' ?> <?= e($place['name']) ?></h1>
    <p><?= $total ?> <?= $filtered ? 'matching ' : '' ?><?= $total === 1 ? 'place' : 'places' ?> to eat, with traveller reviews first, then the best known</p>
  </section>
  <?php if ((int) $place['rest_count'] === 0 && empty($around)): ?>
    <p>We have not listed restaurants here yet. <a href="/destinations/<?= e($country['slug']) ?>/<?= e($place['slug']) ?>">Back to <?= e($place['name']) ?></a></p>
  <?php else: ?>
    <div class="rfil">
      <?php if ($cuisines): ?>
        <nav class="filters" aria-label="Filter by cuisine">
          <a href="<?= e($link(['cuisine' => null, 'page' => null])) ?>"<?= $f['cuisine'] === null ? ' aria-current="true"' : '' ?>>All cuisines</a>
          <?php foreach ($cuisines as $k => $n): ?>
            <a href="<?= e($link(['cuisine' => $k, 'page' => null])) ?>"<?= $f['cuisine'] === $k ? ' aria-current="true"' : '' ?>><?= e(Restaurants::cuisineLabel($k)) ?> <small><?= (int) $n ?></small></a>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>
      <nav class="filters" aria-label="More filters">
        <a href="<?= e($link(['kind' => $f['kind'] === 'restaurant' ? null : 'restaurant', 'page' => null])) ?>"<?= $f['kind'] === 'restaurant' ? ' aria-current="true"' : '' ?>>Restaurants</a>
        <a href="<?= e($link(['kind' => $f['kind'] === 'cafe' ? null : 'cafe', 'page' => null])) ?>"<?= $f['kind'] === 'cafe' ? ' aria-current="true"' : '' ?>>Cafes</a>
        <?php foreach ($diets as $k => $n): ?>
          <a href="<?= e($link(['diet' => $f['diet'] === $k ? null : $k, 'page' => null])) ?>"<?= $f['diet'] === $k ? ' aria-current="true"' : '' ?>><?= e(Restaurants::DIETS[$k]) ?> <small><?= (int) $n ?></small></a>
        <?php endforeach; ?>
      </nav>
    </div>
    <h2 class="sr-only">Restaurants</h2>
    <?php if (!$rows): ?>
      <p>Nothing matches those filters. <a href="<?= e($base) ?>">Show all restaurants</a></p>
    <?php else: ?>
      <div class="cards">
        <?php $countrySlug = $country['slug']; $showRank = !$filtered;
        foreach ($rows as $i => $rc) { $rc['rank'] = ($page - 1) * Restaurants::PER_PAGE + $i + 1; require APP_PATH . '/Views/partials/restaurant-card.php'; } ?>
      </div>
    <?php endif; ?>
    <?php if ($pages > 1): ?>
      <nav class="pager" aria-label="Pages">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
          <?php if ($p === $page): ?><span aria-current="page"><?= $p ?></span><?php else: ?><a href="<?= e($link(['page' => $p])) ?>"><?= $p ?></a><?php endif; ?>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
    <p class="osmnote">Restaurant details from <a href="https://www.openstreetmap.org/copyright" rel="noopener">OpenStreetMap</a> contributors (ODbL). Something wrong or missing? Anyone can fix it on OpenStreetMap and it shows here after our next update. Reviews are written by inoutin members.</p>
  <?php endif; ?>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
