<?php
require APP_PATH . '/Views/partials/site-header.php';
$cats = App\Repos\Places::CATEGORIES;
$all = array_sum($counts);
?>
<style>
.chead{padding:6px 0 20px}
.chead h1{margin:0;font-size:clamp(32px,4.6vw,50px);letter-spacing:-.035em;line-height:1.08}
.chead p{margin:10px 0 0;color:var(--muted);font-size:17px}
.filters{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0 24px}
.filters a{padding:9px 15px;border-radius:99px;border:1px solid var(--line);font-weight:700;font-size:14px;color:var(--ink);text-decoration:none;min-height:40px;display:inline-flex;align-items:center;gap:6px}
.filters a small{color:var(--muted);font-weight:600}
.filters a:hover{border-color:var(--hibiscus)}
.filters a[aria-current]{background:var(--ink);border-color:var(--ink);color:#fff}
.filters a[aria-current] small{color:#C9CBD6}
@media (max-width:560px){.filters{flex-wrap:nowrap;overflow-x:auto;margin-inline:-20px;padding:0 20px 4px;scrollbar-width:none}.filters a{flex:none}}
</style>
<main class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><a href="/destinations">Destinations</a><span>/</span><a href="/destinations#<?= e(slugify($country['continent'])) ?>"><?= e($country['continent']) ?></a></nav>
  <section class="chead">
    <h1>Top places to visit in <?= e($country['name']) ?></h1>
    <p><?= $all ?> destinations<?= $country['capital'] ? ' · Capital: ' . e($country['capital']) : '' ?></p>
  </section>
  <nav class="filters" aria-label="Filter by type">
    <a href="/destinations/<?= e($country['slug']) ?>"<?= $type === null ? ' aria-current="true"' : '' ?>>All <small><?= $all ?></small></a>
    <?php foreach ($cats as $key => $label): if (empty($counts[$key])) continue; ?>
      <a href="/destinations/<?= e($country['slug']) ?>?type=<?= e($key) ?>"<?= $type === $key ? ' aria-current="true"' : '' ?>><?= e($label) ?> <small><?= (int) $counts[$key] ?></small></a>
    <?php endforeach; ?>
  </nav>
  <div class="cards">
    <?php $countrySlug = $country['slug']; $showRank = $type === null;
    foreach ($places as $d) { require APP_PATH . '/Views/partials/dest-card.php'; } ?>
  </div>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
