<?php require APP_PATH . '/Views/partials/site-header.php'; ?>
<style>
.sform{display:flex;gap:10px;margin:8px 0 26px;max-width:720px}
.sform input{flex:1;min-width:0;min-height:56px;padding:0 18px;border-radius:16px;border:2px solid var(--line);font:inherit;font-size:18px;font-weight:600}
.sform input:focus{outline:none;border-color:var(--hibiscus)}
.sform button{min-height:56px;padding:0 24px;border-radius:16px;border:0;background:var(--hibiscus-btn);color:#fff;font:inherit;font-weight:800;font-size:16px;cursor:pointer}
.cchips{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 26px}
.cchips a{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 16px;border-radius:99px;border:1.5px solid var(--line);font-weight:800;color:var(--ink);text-decoration:none}
.cchips a small{color:var(--muted);font-weight:600}
.cchips a:hover{border-color:var(--hibiscus);color:var(--hibiscus-dark)}
.sres h2{font-size:22px;margin:30px 0 14px}
.none{padding:22px;border-radius:18px;background:var(--bg-soft);font-size:16px}
</style>
<main class="wrap">
  <section class="chead"><h1><?= $q !== '' ? 'Results for "' . e($q) . '"' : 'Search inoutin' ?></h1></section>
  <form class="sform" action="/search" method="get" role="search">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="A city, country or place to visit" aria-label="Search" autofocus minlength="2" maxlength="80" enterkeyhint="search">
    <button type="submit">Search</button>
  </form>
  <?php if ($q !== '' && mb_strlen($q) < 2): ?><p class="none">Type at least two letters.</p><?php endif; ?>
  <?php if (mb_strlen($q) >= 2 && !$countries && !$places && !$things): ?>
    <p class="none">Nothing matched "<?= e($q) ?>". Try another spelling, a nearby city, or <a href="/destinations">browse destinations by country</a>.</p>
  <?php endif; ?>
  <?php if ($countries): ?>
    <div class="cchips"><?php foreach ($countries as $c): ?><a href="/destinations/<?= e($c['slug']) ?>"><?= e($c['name']) ?> <small><?= (int) $c['dest_count'] ?> places<?= (int) $c['attr_count'] ? ', ' . (int) $c['attr_count'] . ' things to do' : '' ?></small></a><?php endforeach; ?></div>
  <?php endif; ?>
  <div class="sres">
    <?php if ($places): ?>
      <h2>Destinations</h2>
      <div class="cards"><?php $showRank = false; foreach ($places as $d) { $countrySlug = $d['country_slug']; $d['description'] = trim(($d['country_name'] ?? '') . ($d['description'] ? ' · ' . $d['description'] : ''), ' ·'); require APP_PATH . '/Views/partials/dest-card.php'; } ?></div>
    <?php endif; ?>
    <?php if ($things): ?>
      <h2>Things to do</h2>
      <div class="cards"><?php $showRank = false; $showPlace = true; foreach ($things as $t) { $countrySlug = $t['country_slug']; require APP_PATH . '/Views/partials/thing-card.php'; } ?></div>
    <?php endif; ?>
  </div>
  <?php if ($places): ?><p style="margin-top:30px"><a class="btn primary" href="/plan?to=<?= (int) $places[0]['id'] ?>">Plan a trip to <?= e($places[0]['name']) ?></a></p><?php endif; ?>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
