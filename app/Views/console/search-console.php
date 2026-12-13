<?php
use App\Services\Fmt;
$heading = 'Google search';
require APP_PATH . '/Views/console/_top.php';
$f = [];
require APP_PATH . '/Views/console/_report.php';
$ctr = (int) $tot['impressions'] ? $tot['clicks'] / $tot['impressions'] : 0;
$ctrB = (int) $before['impressions'] ? $before['clicks'] / $before['impressions'] : 0;
$gt = static function (array $rows, string $key, bool $link = false): string {
    if (!$rows) {
        return '<p class="empty">No data for this period.</p>';
    }
    $max = max(array_map(static fn($r) => (float) $r['clicks'], $rows)) ?: max(array_map(static fn($r) => (float) $r['impressions'], $rows)) ?: 1;
    $big = max(array_map(static fn($r) => (float) $r['clicks'], $rows)) > 0 ? 'clicks' : 'impressions';
    $h = '<table class="bt"><tr><th></th><th>Clicks</th><th>Seen</th><th>Click rate</th><th>Position</th></tr>';
    foreach ($rows as $r) {
        $name = (string) $r['name'];
        $text = $key === 'p' ? (preg_replace('#^https?://[^/]+#', '', $name) ?: '/') : ($key === 'country' ? (\App\Services\Locale::countryName(strtoupper(substr($name, 0, 2))) ?? strtoupper($name)) : $name);
        $href = in_array($key, ['q', 'p'], true) ? Fmt::q([$key => $name]) : null;
        $h .= '<tr><td title="' . e($name) . '"><span class="bar" style="width:' . round(100 * (float) $r[$big] / $max, 1) . '%"></span>' . ($href ? '<a href="' . e($href) . '">' . e($text) . '</a>' : '<span class="t">' . e(ucfirst($text)) . '</span>') . '</td>'
            . '<td>' . Fmt::num($r['clicks']) . '</td><td>' . Fmt::num($r['impressions']) . '</td><td>' . Fmt::pct($r['ctr'] ?? 0, 1) . '</td><td>' . number_format((float) $r['position'], 1) . '</td></tr>';
    }
    return $h . '</table>';
}; ?>
<?php if (!$configured || !$last): ?>
  <div class="card">
    <h2><?= $configured ? 'Waiting for the first import' : 'Connect Google Search Console' ?></h2>
    <?php if (!$configured): ?>
      <ol style="margin:0;padding-left:20px;line-height:1.7">
        <li>In Google Search Console, add inoutin.com (a Domain property is best) and verify it. The verification code can go in <a href="<?= e(cu('/settings')) ?>#search">Integrations, Search engines</a>.</li>
        <li>In Google Cloud Console, make a project, enable the <b>Google Search Console API</b>, create a <b>service account</b> and download a <b>JSON key</b>.</li>
        <li>Back in Search Console, Settings, Users and permissions: add the service account's email address (Restricted is enough).</li>
        <li>Paste the JSON key in <a href="<?= e(cu('/settings')) ?>#searchconsole">Integrations, Google Search Console data</a> and press Test.</li>
      </ol>
    <?php else: ?>
      <p style="margin:0">The key is saved. Data arrives with the nightly import (bin/search-console.php). Google keeps about 16 months and its numbers are two to three days behind.</p>
    <?php endif; ?>
  </div>
<?php endif; ?>
<?php if ($q !== '' || $p !== ''): ?><div class="fchips"><?php if ($q !== ''): ?><a href="<?= e(Fmt::q(['q' => null])) ?>">Search: <?= e($q) ?> &times;</a><?php endif; ?><?php if ($p !== ''): ?><a href="<?= e(Fmt::q(['p' => null])) ?>">Page: <?= e(preg_replace('#^https?://[^/]+#', '', $p)) ?> &times;</a><?php endif; ?></div><?php endif; ?>
<div class="kpis">
  <a aria-current="true"><span class="k">Clicks from Google</span><b><?= e(Fmt::num($tot['clicks'])) ?></b><?= Fmt::change((float) $tot['clicks'], (float) $before['clicks']) ?></a>
  <a><span class="k">Times seen in results</span><b><?= e(Fmt::num($tot['impressions'])) ?></b><?= Fmt::change((float) $tot['impressions'], (float) $before['impressions']) ?></a>
  <a><span class="k">Click rate</span><b><?= e(Fmt::pct($ctr, 1)) ?></b><?= Fmt::change($ctr, $ctrB) ?></a>
  <a><span class="k">Average position</span><b><?= e(number_format((float) $tot['position'], 1)) ?></b><?= Fmt::change((float) $before['position'], (float) $tot['position']) ?></a>
</div>
<div class="card">
  <div class="cardh"><h2>Clicks and times seen, <?= e(strtolower($label)) ?></h2><?php if ($last): ?><span class="muted" style="font-size:13px">Google data up to <?= e(date('j M Y', strtotime((string) $last))) ?></span><?php endif; ?></div>
  <?= Fmt::lineChart('gsc', [['name' => 'Clicks', 'color' => '#D81B5A', 'points' => array_map(static fn($x) => [$x[0], $x[1]], $points)]], 'int', 200) ?>
  <div style="margin-top:14px"><?= Fmt::lineChart('gsci', [['name' => 'Times seen', 'color' => '#4A72C6', 'points' => array_map(static fn($x) => [$x[0], $x[2]], $points)]], 'int', 160) ?></div>
</div>
<?php if ($chances): ?>
  <div class="card"><div class="cardh"><h2>Quick wins</h2></div>
    <p class="muted" style="margin:-4px 0 10px;font-size:13.5px">Searches where inoutin shows up a lot but on page one's lower half or page two. Better titles, descriptions or a blog post on these can lift clicks fast.</p>
    <?= $gt($chances, 'q') ?></div>
<?php endif; ?>
<div class="rgrid">
  <?php if ($queries): ?><div class="card"><div class="cardh"><h2>What people searched</h2></div><?= $gt($queries, 'q') ?></div><?php endif; ?>
  <?php if ($pages): ?><div class="card"><div class="cardh"><h2>Pages in Google</h2></div><?= $gt($pages, 'p') ?></div><?php endif; ?>
  <div class="card"><div class="cardh"><h2>Countries</h2></div><?= $gt($countries, 'country') ?></div>
  <div class="card"><div class="cardh"><h2>Devices</h2></div><?= $gt($devices, 'device') ?></div>
</div>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
