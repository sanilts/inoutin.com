<?php
use App\Repos\StatsReport as R;
use App\Services\Fmt;
use App\Services\Locale;

$heading = 'Visitors';
$headActions = '<a class="btn ghost small" href="' . e(cu('/analytics/live')) . '"><span aria-hidden="true" style="color:#0B7A50">&#9679;</span>&nbsp;Live</a>';
require APP_PATH . '/Views/console/_top.php';
require APP_PATH . '/Views/console/_report.php';
$s = $summary;
$b = $before;
$kpis = [
    'visitors' => ['Visitors', Fmt::num($s['visitors']), Fmt::change((float) $s['visitors'], (float) $b['visitors'])],
    'visits' => ['Visits', Fmt::num($s['visits']), Fmt::change((float) $s['visits'], (float) $b['visits'])],
    'pageviews' => ['Page views', Fmt::num($s['pageviews']), Fmt::change((float) $s['pageviews'], (float) $b['pageviews'])],
    'bounce' => ['Left after one page', Fmt::pct($s['bounce']), Fmt::change((float) $s['bounce'], (float) $b['bounce'], false)],
    'duration' => ['Average visit', Fmt::dur($s['duration']), Fmt::change((float) $s['duration'], (float) $b['duration'])],
];
$metricNames = ['visitors' => 'Visitors', 'visits' => 'Visits', 'pageviews' => 'Page views', 'bounce' => 'Left after one page', 'duration' => 'Average visit'];
$chartFmt = $metric === 'bounce' ? 'pct' : ($metric === 'duration' ? 'dur' : 'int');

/** A breakdown table with bars; clicking a row filters the whole report by it */
$table = static function (array $rows, string $filterKey, array $cols, ?callable $label = null, ?string $exportKey = null) use ($f): string {
    if (!$rows) {
        return '<p class="empty">No data for this period yet.</p>';
    }
    $max = max(array_map(static fn($r) => (float) ($r[$cols[0][1]] ?? 0), $rows)) ?: 1;
    $h = '<table class="bt"><tr><th>' . e($cols[0][3] ?? '') . '</th>';
    foreach ($cols as $c) {
        $h .= '<th>' . e($c[0]) . '</th>';
    }
    $h .= '</tr>';
    foreach ($rows as $r) {
        $name = $r['name'] ?? null;
        $text = $label ? $label($r) : ((string) $name !== '' ? (string) $name : '(none)');
        $w = round(100 * (float) ($r[$cols[0][1]] ?? 0) / $max, 1);
        $href = $filterKey !== '' ? Fmt::q([$filterKey => $name === null || $name === '' ? '(none)' : (string) $name]) : null;
        $h .= '<tr><td title="' . e($text) . '"><span class="bar" style="width:' . $w . '%"></span>' . ($href ? '<a href="' . e($href) . '">' . e($text) . '</a>' : '<span class="t">' . e($text) . '</span>') . '</td>';
        foreach ($cols as $c) {
            $v = $r[$c[1]] ?? 0;
            $h .= '<td>' . e(match ($c[2]) { 'pct' => Fmt::pct($v), 'dur' => $v ? Fmt::dur($v) : '-', 'sec' => $v ? Fmt::dur($v) : '-', default => Fmt::num($v) }) . '</td>';
        }
        $h .= '</tr>';
    }
    return $h . '</table>';
};
$exp = static fn(string $t) => '<a href="' . e(cu('/analytics/export') . '?' . http_build_query(array_merge($_GET, ['table' => $t]))) . '">CSV</a>';
$country = static fn($r) => $r['name'] ? trim(Locale::flag($r['name']) . ' ' . (Locale::countryName($r['name']) ?? $r['name'])) : 'Unknown';
$goalNames = ['partner' => 'Partner clicks (bookings)', 'signup' => 'Sign-ups', 'review' => 'Reviews written', 'trip' => 'Trip plans made', 'search' => 'Searches on the site', 'comment' => 'Blog comments'];
?>
<nav class="kpis" aria-label="Choose what the chart shows">
  <?php foreach ($kpis as $k => [$lbl, $val, $chg]): ?>
    <a href="<?= e(Fmt::q(['metric' => $k === 'visitors' ? null : $k])) ?>"<?= $metric === $k ? ' aria-current="true"' : '' ?>><span class="k"><?= e($lbl) ?></span><b><?= e($val) ?></b><?= $chg ?></a>
  <?php endforeach; ?>
  <a href="<?= e(cu('/partner-clicks') . '?' . http_build_query(array_intersect_key($_GET, ['range' => 1, 'from' => 1, 'to' => 1]))) ?>"><span class="k">Partner clicks</span><b><?= e(Fmt::num($s['partner'])) ?></b><?= Fmt::change((float) $s['partner'], (float) $b['partner']) ?> <span class="chg"><?= e(Fmt::pct($s['conversion'], 1)) ?> of visits</span></a>
</nav>

<div class="card">
  <div class="cardh"><h2><?= e($metricNames[$metric]) ?>, <?= e(strtolower($label)) ?></h2><?= $exp('daily') ?></div>
  <?= Fmt::lineChart('main', [
      ['name' => 'This period', 'color' => '#D81B5A', 'points' => $series['points']],
      ['name' => 'Period before', 'color' => '#4A72C6', 'dash' => true, 'points' => $seriesBefore['points']],
  ], $chartFmt) ?>
  <details style="margin-top:10px"><summary class="muted" style="font-size:13px;cursor:pointer">Show as a table</summary>
    <table class="tbl" style="margin-top:8px"><tr><th><?= $series['bucket'] === 'hour' ? 'Hour (UTC)' : 'Date' ?></th><th class="num">This period</th><th class="num">Period before</th></tr>
    <?php foreach ($series['points'] as $i => $p): ?><tr><td><?= e((string) $p[0]) ?></td><td class="num"><?= e($chartFmt === 'pct' ? round($p[1]) . '%' : ($chartFmt === 'dur' ? Fmt::dur($p[1]) : Fmt::num($p[1]))) ?></td><td class="num"><?= e(isset($seriesBefore['points'][$i]) ? ($chartFmt === 'pct' ? round($seriesBefore['points'][$i][1]) . '%' : ($chartFmt === 'dur' ? Fmt::dur($seriesBefore['points'][$i][1]) : Fmt::num($seriesBefore['points'][$i][1]))) : '') ?></td></tr><?php endforeach; ?>
    </table></details>
</div>

<div class="rgrid">
  <div class="card">
    <div class="cardh"><h2>Where visitors come from</h2><?= $exp('channel') ?></div>
    <?php $pc = $partnerByChannel; foreach ($by['channel'] as &$r) { $r['partner'] = $pc[(string) $r['name']] ?? 0; } unset($r); ?>
    <?= $table($by['channel'], 'channel', [['Visitors', 'visitors', 'int', 'Channel'], ['Left at once', 'bounce', 'pct'], ['Partner clicks', 'partner', 'int']]) ?>
    <p class="muted" style="font-size:12.5px;margin:10px 0 0">AI assistants: people sent from ChatGPT, Perplexity, Gemini, Claude and Copilot answers.</p>
  </div>
  <div class="card">
    <div class="cardh"><h2>Sources</h2><?= $exp('source') ?></div>
    <?php $ps = $partnerBySource; foreach ($by['source'] as &$r) { $r['partner'] = $ps[(string) $r['name']] ?? 0; } unset($r); ?>
    <?= $table(array_values(array_filter($by['source'], static fn($r) => $r['name'] !== null)), 'source', [['Visitors', 'visitors', 'int', 'Site or campaign source'], ['Avg visit', 'duration', 'dur'], ['Partner clicks', 'partner', 'int']]) ?>
  </div>
</div>

<div class="card" style="margin-top:18px">
  <div class="cardh"><h2>Top pages</h2><?= $exp('pages') ?></div>
  <?= $table($pages, 'page', [['Views', 'views', 'int', 'Page'], ['Visitors', 'visitors', 'int'], ['Time on page', 'seconds', 'sec'], ['Landed here', 'entries', 'int']]) ?>
</div>

<div class="rgrid" style="margin-top:18px">
  <div class="card"><div class="cardh"><h2>Pages people land on</h2><?= $exp('entry') ?></div>
    <?= $table($entry, 'entry', [['Visits', 'visits', 'int', 'Entry page'], ['Left at once', 'bounce', 'pct']]) ?></div>
  <div class="card"><div class="cardh"><h2>Pages people leave from</h2><?= $exp('exit') ?></div>
    <?= $table($exit, '', [['Visits', 'visits', 'int', 'Exit page']]) ?></div>
</div>

<div class="rgrid" style="margin-top:18px">
  <div class="card"><div class="cardh"><h2>Countries</h2><?= $exp('country') ?></div>
    <?= $table($by['country'], 'country', [['Visitors', 'visitors', 'int', 'Country'], ['Avg visit', 'duration', 'dur']], $country) ?></div>
  <div class="card"><div class="cardh"><h2>Devices</h2></div>
    <?= $table($by['device'], 'device', [['Visitors', 'visitors', 'int', 'Device'], ['Left at once', 'bounce', 'pct']]) ?>
    <div class="cardh" style="margin-top:16px"><h2>Browsers</h2></div>
    <?= $table(array_slice($by['browser'], 0, 6), 'browser', [['Visitors', 'visitors', 'int', 'Browser']]) ?>
    <div class="cardh" style="margin-top:16px"><h2>Operating systems</h2></div>
    <?= $table(array_slice($by['os'], 0, 6), 'os', [['Visitors', 'visitors', 'int', 'System']]) ?></div>
</div>

<div class="rgrid" style="margin-top:18px">
  <div class="card"><div class="cardh"><h2>What visitors did</h2></div>
    <?php $gr = []; foreach ($goalNames as $k => $lbl) { $g = $goals[$k] ?? ['n' => 0, 'visits' => 0]; $gr[] = ['name' => $lbl, 'n' => $g['n'], 'rate' => (int) $s['visits'] ? $g['visits'] / (int) $s['visits'] : 0]; } ?>
    <?= $table($gr, '', [['Times', 'n', 'int', 'Goal'], ['Of visits', 'rate', 'pct']]) ?></div>
  <div class="card"><div class="cardh"><h2>Pages that lead to partner clicks</h2></div>
    <?= $table($partnerPages, '', [['Clicks', 'n', 'int', 'Page'], ['Visits', 'visits', 'int']]) ?></div>
</div>

<div class="rgrid" style="margin-top:18px">
  <div class="card"><div class="cardh"><h2>Blog posts</h2><a href="<?= e(cu('/blog')) ?>">All posts</a></div>
    <?= $table($blog, 'page', [['Views', 'views', 'int', 'Post'], ['Time on page', 'seconds', 'sec'], ['Landed here', 'entries', 'int']]) ?></div>
  <div class="card"><div class="cardh"><h2>Searched for on inoutin</h2><?= $exp('searches') ?></div>
    <?= $table($searches, '', [['Searches', 'n', 'int', 'Search words']]) ?>
    <p class="muted" style="font-size:12.5px;margin:10px 0 0">What travellers look for on the site: good ideas for new pages and blog posts.</p></div>
</div>

<div class="rgrid" style="margin-top:18px">
  <div class="card"><div class="cardh"><h2>Campaigns</h2><?= $exp('campaign') ?></div>
    <?= $table(array_values(array_filter($by['campaign'], static fn($r) => $r['name'] !== null)), 'campaign', [['Visitors', 'visitors', 'int', 'utm_campaign'], ['Left at once', 'bounce', 'pct']]) ?>
    <p class="muted" style="font-size:12.5px;margin:10px 0 0">Add ?utm_source=...&amp;utm_medium=...&amp;utm_campaign=... to links you share (ads, emails, social posts) to see them here.</p></div>
  <div class="card"><div class="cardh"><h2>Broken links people opened</h2><?= $exp('notfound') ?></div>
    <?= $table($notfound, '', [['Times', 'views', 'int', 'Address not found']]) ?>
    <p class="muted" style="font-size:12.5px;margin:10px 0 0">Send these to the right page with a <a href="<?= e(cu('/redirects')) ?>">redirect</a>.</p></div>
</div>

<div class="card" style="margin-top:18px">
  <h2>How these numbers are counted</h2>
  <p class="muted" style="margin:0;font-size:14px;line-height:1.6">No cookies and no IP addresses are stored, so there is no consent banner to dismiss and nothing to delete later. A visitor is recognised for one day only, using a code made from a random value that is replaced every midnight (UTC). Bots, the console and signed-in inoutin writers, editors and admins are not counted. A visit ends after 30 minutes without a new page. Times are in UTC.</p>
</div>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
