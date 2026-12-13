<?php
use App\Services\Fmt;
$heading = 'Partner clicks';
require APP_PATH . '/Views/console/_top.php';
require APP_PATH . '/Views/console/_report.php';
$bt = static function (array $rows, string $count, string $label, ?callable $text = null): string {
    if (!$rows) {
        return '<p class="empty">No clicks in this period.</p>';
    }
    $max = max(array_map(static fn($r) => (float) $r[$count], $rows)) ?: 1;
    $h = '<table class="bt"><tr><th>' . e($label) . '</th><th>Clicks</th></tr>';
    foreach ($rows as $r) {
        $t = $text ? $text($r) : e((string) ($r['name'] ?? '(unknown)'));
        $h .= '<tr><td title="' . e(strip_tags($t)) . '"><span class="bar" style="width:' . round(100 * $r[$count] / $max, 1) . '%"></span><span class="t">' . $t . '</span></td><td>' . Fmt::num($r[$count]) . '</td></tr>';
    }
    return $h . '</table>';
};
$chan = [];
foreach ($byChannel as $k => $n) { $chan[] = ['name' => $k ?: '(none)', 'n' => $n]; }
usort($chan, static fn($a, $b) => $b['n'] <=> $a['n']); ?>
<div class="kpis">
  <a aria-current="true"><span class="k">Clicks to partners</span><b><?= e(Fmt::num($total)) ?></b><?= Fmt::change((float) $total, (float) $before) ?></a>
  <a><span class="k">Per 100 visits</span><b><?= $visits ? e(number_format($total * 100 / $visits, 1)) : '0' ?></b></a>
  <a href="<?= e(cu('/partners')) ?>"><span class="k">Partners switched on</span><b><?= count(\App\Repos\Partners::live('hotels')) + count(array_filter(\App\Repos\Partners::all(), static fn($p) => $p['enabled'] && $p['kind'] !== 'hotels')) ?></b></a>
</div>
<div class="card"><div class="cardh"><h2>Clicks per day</h2></div><?= Fmt::lineChart('pc', [['name' => 'Partner clicks', 'color' => '#D81B5A', 'points' => $points]], 'int', 200) ?></div>
<div class="rgrid">
  <div class="card"><div class="cardh"><h2>By partner</h2></div><?= $bt($byPartner, 'n', 'Partner', static fn($r) => e($r['name']) . ' <span class="muted" style="font-weight:500">' . e(\App\Repos\Partners::KINDS[$r['kind']] ?? $r['kind']) . '</span>') ?></div>
  <div class="card"><div class="cardh"><h2>Where the visitor came from</h2></div><?= $bt($chan, 'n', 'Channel') ?>
    <p class="muted" style="font-size:12.5px;margin:10px 0 0">Which traffic actually leads to bookings. Counted from the visitor report, so clicks by bots are left out.</p></div>
  <div class="card"><div class="cardh"><h2>Pages they clicked from</h2></div><?= $bt($byPage, 'n', 'Page') ?></div>
  <div class="card"><div class="cardh"><h2>Places that earn clicks</h2></div><?= $bt($bySubject, 'n', 'Place', static fn($r) => $r['url'] ? '<a href="' . e(site_url($r['url'])) . '" target="_blank" rel="noopener">' . e((string) $r['name']) . '</a>' : e((string) ($r['name'] ?? $r['subject_type'] . ' #' . $r['subject_id']))) ?></div>
  <div class="card"><div class="cardh"><h2>Box on the page</h2></div><?= $bt($bySource, 'n', 'Where the button was') ?></div>
</div>
<p class="muted" style="font-size:13px;margin-top:14px">Commission is reported by each partner (Travelpayouts, Viator, Booking.com and so on) in their own dashboards; these are the clicks inoutin sent them.</p>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
