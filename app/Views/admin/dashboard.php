<?php
use App\Core\Gate;
use App\Repos\Posts;

$me = \App\Core\Auth::user();
$heading = 'Hello, ' . ($me['display_name'] ?? '');
$headActions = Gate::can('blog.write') ? '<a class="btn primary small" href="' . e(cu('/blog/new')) . '">Write a post</a>' : '';
require APP_PATH . '/Views/console/_top.php'; ?>
<?php if ($visits): ?>
  <div class="grid2">
    <a class="stat" href="<?= e(cu('/analytics')) ?>" style="text-decoration:none;color:inherit"><b><?= number_format((int) $visits['live']) ?></b><span>on the site right now</span></a>
    <a class="stat" href="<?= e(cu('/analytics')) ?>" style="text-decoration:none;color:inherit"><b><?= number_format((int) $visits['today']) ?></b><span>visitors today (<?= number_format((int) $visits['views_today']) ?> page views)</span></a>
    <a class="stat" href="<?= e(cu('/analytics')) ?>?range=7d" style="text-decoration:none;color:inherit"><b><?= number_format((int) $visits['visits7']) ?></b><span>visits in the last 7 days</span></a>
    <a class="stat" href="<?= e(cu('/partner-clicks')) ?>" style="text-decoration:none;color:inherit"><b><?= number_format((int) $visits['partner7']) ?></b><span>partner clicks in 7 days</span></a>
  </div>
<?php endif; ?>

<div class="grid2">
  <?php foreach (Posts::STATUSES as $k => $label): ?>
    <a class="stat" href="<?= e(cu('/blog')) ?>?status=<?= e($k) ?>" style="text-decoration:none;color:inherit"><b><?= (int) ($posts[$k] ?? 0) ?></b><span><?= Gate::can('blog.all') ? '' : 'my ' ?><?= e(strtolower($label)) ?> posts</span></a>
  <?php endforeach; ?>
</div>

<?php if ($recentPosts): ?>
  <div class="card">
    <h2>Recent posts</h2>
    <table class="tbl">
      <?php foreach (array_slice($recentPosts, 0, 6) as $p): ?>
        <tr><td><a href="<?= e(cu('/blog/' . (int) $p['id'] . '/edit')) ?>"><?= e($p['title']) ?></a></td><td><span class="pill <?= e($p['status']) ?>"><?= e(Posts::STATUSES[$p['status']] ?? $p['status']) ?></span></td><td class="muted"><?= e($p['author'] ?? '') ?></td><td class="num muted"><?= e(date('j M', strtotime((string) $p['updated_at']))) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
<?php endif; ?>

<?php if ($stats): ?>
  <div class="grid2">
    <div class="stat"><b><?= number_format((int) $stats['members']) ?></b><span>members (<?= (int) $stats['new_members'] ?> new this week)</span></div>
    <a class="stat" href="<?= e(cu('/reviews')) ?>" style="text-decoration:none;color:inherit"><b><?= number_format((int) ($counts['pending'] ?? 0) + (int) ($counts['reported'] ?? 0)) ?></b><span>reviews to check</span></a>
    <div class="stat"><b><?= number_format((int) $stats['reviews']) ?></b><span>published reviews</span></div>
    <div class="stat"><b><?= number_format((int) $stats['destinations']) ?></b><span>destinations</span></div>
    <div class="stat"><b><?= number_format((int) $stats['things']) ?></b><span>things to do</span></div>
  </div>
  <div class="card">
    <h2>Set-up</h2>
    <?php foreach ($setup as $label => $ok): ?>
      <p style="margin:0 0 8px"><span class="<?= $ok ? 'ok-dot' : 'no-dot' ?>"></span><?= e($label) ?>: <?= $ok ? 'set up' : '<a href="' . e(str_starts_with($label, 'Hotel') ? cu('/partners') : cu('/settings')) . '">not set up yet</a>' ?></p>
    <?php endforeach; ?>
  </div>
  <?php if ($activity): ?>
    <div class="card">
      <h2>Latest activity</h2>
      <table class="tbl">
        <?php foreach ($activity as $a): ?>
          <tr><td class="muted" style="white-space:nowrap"><?= e(date('j M H:i', strtotime((string) $a['created_at']))) ?></td><td><?= e($a['display_name'] ?? 'System') ?></td><td><?= e($a['action']) ?></td><td><?= e((string) $a['subject']) ?></td></tr>
        <?php endforeach; ?>
      </table>
      <p style="margin:10px 0 0"><a href="<?= e(cu('/activity')) ?>">Full activity log</a></p>
    </div>
  <?php endif; ?>
<?php endif; ?>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
