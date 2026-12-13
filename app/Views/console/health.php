<?php $heading = 'Jobs and health'; require APP_PATH . '/Views/console/_top.php';
$gb = static fn($b) => $b === null ? '?' : number_format($b / 1073741824, 1) . ' GB';
$ago = static function ($ts): string {
    if (!$ts) { return 'never'; }
    $t = is_numeric($ts) ? (int) $ts : strtotime((string) $ts . ' UTC');
    $s = time() - $t;
    return $s < 3600 ? max(1, intdiv($s, 60)) . ' min ago' : ($s < 172800 ? intdiv($s, 3600) . ' h ago' : intdiv($s, 86400) . ' days ago');
};
[$memT, $memA, $swT, $swF] = $mem; ?>
<div class="grid2">
  <div class="stat"><b><?= e($gb($disk[1])) ?></b><span>free disk of <?= e($gb($disk[0])) ?></span></div>
  <div class="stat"><b><?= e($gb($memA)) ?></b><span>memory free of <?= e($gb($memT)) ?><?= $swT ? ', swap ' . e($gb($swT - $swF)) . ' used' : ', no swap' ?></span></div>
  <div class="stat"><b><?= $load ? e(number_format($load[0], 2)) : '?' ?></b><span>server load (1 min)</span></div>
  <div class="stat"><b><?= e(number_format($dbSize / 1048576)) ?> MB</b><span>database size</span></div>
</div>
<div class="card">
  <h2>Imports</h2>
  <table class="tbl">
    <tr><td>Restaurants</td><td><?= e($ago($imports['restaurants'])) ?></td><td class="muted"><?= (int) $imports['rest_countries'] ?> countries, <?= number_format((int) $imports['rest_dests']) ?> destinations done<?= $osmium ? '' : ' (osmium is not installed)' ?></td></tr>
    <tr><td>Things to do nearby</td><td><?= e($ago($imports['nearby'])) ?></td><td></td></tr>
    <tr><td>Google Search Console</td><td><?= $imports['gsc'] ? 'data up to ' . e(date('j M Y', strtotime((string) $imports['gsc']))) : 'not imported yet' ?></td><td class="muted">bin/search-console.php, daily</td></tr>
  </table>
</div>
<div class="card" style="overflow-x:auto">
  <h2>What is stored</h2>
  <table class="tbl"><tr><?php foreach ($tables as $t => $n): ?><th class="num"><?= e(str_replace('_', ' ', $t)) ?></th><?php endforeach; ?></tr>
  <tr><?php foreach ($tables as $n): ?><td class="num"><?= $n === null ? '-' : number_format($n) ?></td><?php endforeach; ?></tr></table>
  <p class="muted" style="margin:10px 0 0;font-size:13.5px">Running version <?= e($revision ?: 'unknown') ?>, PHP <?= e($php) ?>.</p>
</div>
<?php foreach ($logs as $l): ?>
  <div class="card">
    <h2><?= e($l['name']) ?> <span class="muted" style="font-weight:600;font-size:14px">last written <?= e($ago($l['when'])) ?>, <?= e(number_format($l['size'] / 1024)) ?> KB</span></h2>
    <pre style="margin:0;white-space:pre-wrap;font-size:12.5px;line-height:1.5;background:#F7F8FB;border-radius:12px;padding:12px;max-height:280px;overflow:auto"><?= e(implode("\n", $l['tail'])) ?></pre>
  </div>
<?php endforeach; ?>
<div class="card">
  <h2>Recent PHP errors</h2>
  <?php if ($errors): ?><pre style="margin:0;white-space:pre-wrap;font-size:12.5px;line-height:1.5;background:#FFF6F6;border-radius:12px;padding:12px;max-height:340px;overflow:auto"><?= e(implode("\n", $errors)) ?></pre>
  <?php else: ?><p class="muted" style="margin:0">None logged.</p><?php endif; ?>
</div>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
