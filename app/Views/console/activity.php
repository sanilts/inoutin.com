<?php $heading = 'Activity log'; require APP_PATH . '/Views/console/_top.php'; ?>
<div class="card" style="overflow-x:auto;padding:8px 12px">
  <table class="tbl">
    <tr><th>When (UTC)</th><th>Who</th><th>What</th><th>On</th><th>Detail</th></tr>
    <?php foreach ($rows as $a): ?>
      <tr><td class="muted" style="white-space:nowrap"><?= e(date('j M Y H:i', strtotime((string) $a['created_at']))) ?></td><td><?= e($a['display_name'] ?? 'System') ?></td><td><?= e($a['action']) ?></td><td><?= e((string) $a['subject']) ?></td><td class="muted"><?= e((string) $a['detail']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="muted">Nothing yet.</td></tr><?php endif; ?>
  </table>
</div>
<p><?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">Newer</a> · <?php endif; ?><?php if (count($rows) === 100): ?><a href="?page=<?= $page + 1 ?>">Older</a><?php endif; ?></p>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
