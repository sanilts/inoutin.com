<?php require APP_PATH . '/Views/partials/site-header.php'; ?>
<style>
.hero-d{padding:44px 0 18px}
.hero-d h1{margin:0;font-size:clamp(34px,5vw,54px);letter-spacing:-.035em;line-height:1.05}
.hero-d p{margin:12px 0 0;font-size:18px;color:var(--muted);max-width:640px}
.search{margin-top:22px;max-width:460px;position:relative}
.search input{width:100%;min-height:52px;padding:12px 18px;border-radius:16px;border:2px solid var(--line);font:inherit;font-size:16px}
.search input:focus{outline:none;border-color:var(--hibiscus)}
.jump{display:flex;flex-wrap:wrap;gap:8px;margin:22px 0 0}
.jump a{padding:8px 14px;border-radius:99px;border:1px solid var(--line);font-weight:700;font-size:14px;color:var(--ink);text-decoration:none}
.jump a:hover{border-color:var(--hibiscus);color:var(--hibiscus-dark)}
.cont{margin-top:44px;scroll-margin-top:84px}
.cont h2{margin:0 0 16px;font-size:26px;letter-spacing:-.02em}
.cont h2 small{font-size:15px;color:var(--muted);font-weight:600;margin-left:8px}
.ccards{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px}
.ccard{position:relative;display:block;aspect-ratio:3/2;border-radius:18px;overflow:hidden;background:var(--hibiscus-soft);text-decoration:none}
.ccard img{width:100%;height:100%;object-fit:cover;transition:transform .5s}
.ccard:hover img{transform:scale(1.05)}
.ccard .cap{position:absolute;inset:auto 0 0 0;padding:30px 14px 12px;background:linear-gradient(transparent,rgba(14,16,36,.78));color:#fff}
.ccard.noimg .cap{background:none;color:var(--ink)}
.ccard b{display:block;font-size:17px;line-height:1.2}
.ccard span{font-size:13px;opacity:.9}
.empty{margin-top:40px;padding:28px;border:2px dashed var(--line);border-radius:20px;color:var(--muted)}
@media (max-width:560px){.ccards{grid-template-columns:repeat(2,1fr);gap:10px}.ccard b{font-size:15px}}
</style>
<main class="wrap">
  <section class="hero-d">
    <h1>Where to next?</h1>
    <p>The most popular tourist destinations in <?= number_format((int) $totals['countries']) ?> countries and territories, <?= number_format((int) $totals['destinations']) ?> places in all.</p>
    <div class="search"><input type="search" id="q" placeholder="Search a country" aria-label="Search a country" autocomplete="off"></div>
    <nav class="jump" aria-label="Continents">
      <?php foreach (array_keys($groups) as $cont): ?><a href="#<?= e(slugify($cont)) ?>"><?= e($cont) ?></a><?php endforeach; ?>
    </nav>
  </section>

  <?php if (!$groups): ?>
    <p class="empty">No destinations imported yet. Run <code>php bin/import-destinations.php</code> on the server.</p>
  <?php endif; ?>

  <?php foreach ($groups as $cont => $list): ?>
    <section class="cont" id="<?= e(slugify($cont)) ?>">
      <h2><?= e($cont) ?><small><?= count($list) ?></small></h2>
      <div class="ccards">
        <?php foreach ($list as $c): ?>
          <a class="ccard<?= $c['cover_id'] ? '' : ' noimg' ?>" href="/destinations/<?= e($c['slug']) ?>" data-name="<?= e(mb_strtolower($c['name'])) ?>">
            <?php if ($c['cover_id']): ?><img src="/media/d/<?= (int) $c['cover_id'] ?>" alt="" loading="lazy" decoding="async" width="300" height="200" onerror="this.parentNode.classList.add('noimg');this.remove()"><?php endif; ?>
            <span class="cap"><b><?= e($c['name']) ?></b><span><?= (int) $c['dest_count'] ?> places</span></span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
<script>
(() => {
  const q = document.getElementById('q');
  q && q.addEventListener('input', () => {
    const v = q.value.trim().toLowerCase();
    document.querySelectorAll('.ccard').forEach((a) => { a.style.display = !v || a.dataset.name.includes(v) ? '' : 'none'; });
    document.querySelectorAll('.cont').forEach((s) => { s.style.display = [...s.querySelectorAll('.ccard')].some((a) => a.style.display !== 'none') ? '' : 'none'; });
  });
})();
</script>
