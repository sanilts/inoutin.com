<?php
use App\Core\Gate;
use App\Repos\Posts;
$heading = $mine ? 'My posts' : 'Posts';
$headActions = '<a class="btn primary small" href="' . e(cu('/blog/new')) . '">Write a post</a>';
require APP_PATH . '/Views/console/_top.php';
$link = static fn(array $o) => cu('/blog') . (($q2 = http_build_query(array_filter(array_merge(['status' => $status, 'q' => $q], $o), static fn($v) => $v !== null && $v !== ''))) ? '?' . $q2 : '');
$pages = (int) max(1, ceil($total / 30)); ?>
<div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;align-items:center;margin-bottom:6px">
  <nav class="tabs" aria-label="Status" style="margin:0">
    <a href="<?= e($link(['status' => null, 'page' => null])) ?>"<?= $status === null ? ' aria-current="true"' : '' ?>>All <small><?= array_sum($counts) ?></small></a>
    <?php foreach (Posts::STATUSES as $k => $label): ?><a href="<?= e($link(['status' => $k, 'page' => null])) ?>"<?= $status === $k ? ' aria-current="true"' : '' ?>><?= e($label) ?> <small><?= (int) $counts[$k] ?></small></a><?php endforeach; ?>
  </nav>
  <form method="get" action="<?= e(cu('/blog')) ?>" style="display:flex;gap:6px"><?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <label class="sr-only" for="pq">Search posts</label><input id="pq" type="search" name="q" value="<?= e($q) ?>" placeholder="Search titles" style="font:inherit;font-size:14px;padding:8px 12px;border:1px solid var(--line);border-radius:10px;background:#fff;min-width:0;width:200px"></form>
</div>
<div class="card" style="overflow-x:auto;padding:6px 12px;margin-top:10px">
  <table class="tbl">
    <tr><th>Title</th><th>Status</th><th>Author</th><th>Category</th><th class="num">Views</th><th class="num">Comments</th><th class="num">Updated</th></tr>
    <?php foreach ($rows as $p): ?>
      <tr>
        <td style="min-width:240px"><a href="<?= e(cu('/blog/' . (int) $p['id'] . '/edit')) ?>" style="font-weight:700;color:var(--ink)"><?= e($p['title']) ?></a><?= $p['featured'] ? ' <span class="pill">Featured</span>' : '' ?>
          <?php if (in_array($p['status'], ['published', 'scheduled'], true)): ?><div style="font-size:12.5px;margin-top:3px"><a href="<?= e(site_url('/blog/' . $p['slug'])) ?>" target="_blank" rel="noopener" class="muted">/blog/<?= e($p['slug']) ?></a></div><?php endif; ?></td>
        <td><span class="pill <?= e($p['status']) ?>"><?= e(Posts::STATUSES[$p['status']] ?? $p['status']) ?></span><?php if ($p['status'] === 'scheduled' && $p['publish_at']): ?><div class="muted" style="font-size:12px;margin-top:3px"><?= e((new DateTime((string) $p['publish_at'], new DateTimeZone('UTC')))->setTimezone(\App\Controllers\Console\BlogController::zone())->format('j M, H:i')) ?></div><?php endif; ?></td>
        <td class="muted"><?= e($p['author'] ?? '') ?></td><td class="muted"><?= e($p['category'] ?? '') ?></td>
        <td class="num"><?= number_format((int) $p['views']) ?></td><td class="num"><?= (int) $p['comments'] ?></td>
        <td class="num muted"><?= e(date('j M Y', strtotime((string) $p['updated_at']))) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted" style="padding:28px 8px">No posts here yet. <a href="<?= e(cu('/blog/new')) ?>">Write the first one</a>.</td></tr><?php endif; ?>
  </table>
</div>
<?php if ($pages > 1): ?><p><?php for ($i = 1; $i <= $pages; $i++): ?><?= $i === $page ? '<b>' . $i . '</b>' : '<a href="' . e($link(['page' => $i])) . '">' . $i . '</a>' ?> <?php endfor; ?></p><?php endif; ?>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
