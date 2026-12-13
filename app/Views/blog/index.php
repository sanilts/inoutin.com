<?php require APP_PATH . '/Views/partials/site-header.php';
$lead = (!$term && $page === 1 && $rows) ? (array_values(array_filter($rows, static fn($p) => $p['featured']))[0] ?? $rows[0]) : null;
$grid = $lead ? array_values(array_filter($rows, static fn($p) => $p['id'] !== $lead['id'])) : $rows;
$date = static fn($p) => date('j M Y', strtotime((string) $p['publish_at']));
$link = static fn(int $n) => $base . ($n > 1 ? '?page=' . $n : ''); ?>
<style>
.bh{margin:18px 0 18px}
.bh h1{margin:0;font-size:clamp(30px,4.4vw,48px);letter-spacing:-.03em}
.bh p{margin:8px 0 0;color:var(--muted);font-size:17px;max-width:640px}
.bcats{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 26px}
.bcats a{padding:8px 14px;border-radius:99px;border:1.5px solid var(--line);font-weight:700;font-size:14px;color:var(--ink);text-decoration:none;background:#fff}
.bcats a[aria-current]{background:var(--ink);border-color:var(--ink);color:#fff}
.blead{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);gap:28px;align-items:center;margin:0 0 40px;text-decoration:none;color:inherit}
.blead .ph{aspect-ratio:16/10;border-radius:24px;overflow:hidden;background:linear-gradient(135deg,#FFE7EF,#FFF1DB)}
.blead img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .5s}
.blead:hover img{transform:scale(1.03)}
.blead h2{margin:8px 0 10px;font-size:clamp(24px,3vw,36px);letter-spacing:-.02em;line-height:1.15}
.blead p{margin:0 0 14px;color:#454962;font-size:17px;line-height:1.6}
.bmeta{font-size:13.5px;color:var(--muted);font-weight:600}
.bcat{font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.07em;color:var(--hibiscus-dark)}
.bgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(300px,100%),1fr));gap:26px 22px}
.bcard{text-decoration:none;color:inherit;display:flex;flex-direction:column}
.bcard .ph{aspect-ratio:3/2;border-radius:18px;overflow:hidden;background:linear-gradient(135deg,#FFE7EF,#E6EEFF);margin-bottom:12px}
.bcard img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .5s}
.bcard:hover img{transform:scale(1.04)}
.bcard h3{margin:6px 0 6px;font-size:19px;line-height:1.3;letter-spacing:-.01em}
.bcard:hover h3{color:var(--hibiscus-dark)}
.bcard p{margin:0 0 8px;color:#5A5E78;font-size:15px;line-height:1.55;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.bempty{padding:50px 20px;text-align:center;border:1px dashed var(--line);border-radius:22px;color:var(--muted)}
@media (max-width:820px){.blead{grid-template-columns:1fr;gap:16px}}
</style>
<main class="wrap">
  <?php if ($term): ?><nav class="crumbs" aria-label="Breadcrumb"><a href="/blog">Blog</a></nav><?php endif; ?>
  <header class="bh">
    <h1><?= e($term ? $term['name'] : 'The inoutin blog') ?></h1>
    <p><?= e($term && $term['description'] ? $term['description'] : ($type === 'tag' ? 'Posts tagged ' . $term['name'] . '.' : 'Destination guides, itineraries, food and practical tips to help you plan better trips.')) ?></p>
  </header>
  <?php if ($categories): ?>
    <nav class="bcats" aria-label="Categories">
      <a href="/blog"<?= !$term ? ' aria-current="page"' : '' ?>>All posts</a>
      <?php foreach ($categories as $c): ?><a href="/blog/category/<?= e($c['slug']) ?>"<?= $term && $type === 'category' && (int) $term['id'] === (int) $c['id'] ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?></a><?php endforeach; ?>
    </nav>
  <?php endif; ?>

  <?php if (!$rows): ?>
    <div class="bempty"><p style="margin:0">No posts here yet. Check back soon<?= $term ? ', or see <a href="/blog">all posts</a>' : '' ?>.</p></div>
  <?php endif; ?>

  <?php if ($lead): ?>
    <a class="blead" href="/blog/<?= e($lead['slug']) ?>">
      <div class="ph"><?php if ($lead['cover_file']): ?><img src="/media/b/<?= e($lead['cover_file']) ?>.jpg" alt="<?= e((string) $lead['cover_alt']) ?>" width="1200" height="750" fetchpriority="high" decoding="async"><?php endif; ?></div>
      <div>
        <?php if ($lead['category']): ?><span class="bcat"><?= e($lead['category']) ?></span><?php endif; ?>
        <h2><?= e($lead['title']) ?></h2>
        <?php if ($lead['excerpt']): ?><p><?= e($lead['excerpt']) ?></p><?php endif; ?>
        <span class="bmeta"><?= e($lead['author'] ?? 'inoutin') ?> · <?= e($date($lead)) ?> · <?= (int) $lead['reading_min'] ?> min read</span>
      </div>
    </a>
  <?php endif; ?>

  <?php if ($grid): ?>
    <h2 class="sr-only">Posts</h2>
    <div class="bgrid">
      <?php foreach ($grid as $p): ?>
        <a class="bcard" href="/blog/<?= e($p['slug']) ?>">
          <div class="ph"><?php if ($p['cover_file']): ?><img src="/media/b/<?= e($p['cover_file']) ?>.jpg?s=m" alt="<?= e((string) $p['cover_alt']) ?>" width="600" height="400" loading="lazy" decoding="async"><?php endif; ?></div>
          <?php if ($p['category']): ?><span class="bcat"><?= e($p['category']) ?></span><?php endif; ?>
          <h3><?= e($p['title']) ?></h3>
          <?php if ($p['excerpt']): ?><p><?= e($p['excerpt']) ?></p><?php endif; ?>
          <span class="bmeta"><?= e($date($p)) ?> · <?= (int) $p['reading_min'] ?> min read</span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Pages" style="margin-top:34px">
      <?php for ($i = 1; $i <= $pages; $i++): ?><?php if ($i === $page): ?><span aria-current="page"><?= $i ?></span><?php else: ?><a href="<?= e($link($i)) ?>"><?= $i ?></a><?php endif; ?><?php endfor; ?>
    </nav>
  <?php endif; ?>
  <p style="margin:34px 0 0;font-size:14px" class="muted"><a href="/blog/feed.xml">Follow by RSS</a></p>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
