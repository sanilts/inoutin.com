<?php
/**
 * "Sort the rest of your trip": tickets, airport transfers, car rental and eSIMs from partners joined in Travelpayouts.
 * Plain links through /go (no third-party scripts). @var string $exName  @var string $exQuery  'd=12' or 'place=..&country=..'
 * @var string $exSrc  @var bool $exCompact  narrow column version for the trip page
 */
$exGroups = \App\Repos\Partners::extras();
if ($exGroups):
    $exIcons = [
        'tickets' => '<path d="M3 8a2 2 0 002-2h14a2 2 0 002 2v2a2 2 0 000 4v2a2 2 0 00-2 2H5a2 2 0 00-2-2v-2a2 2 0 000-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/>',
        'transfers' => '<path d="M5 17h14v-5l-2-5H7l-2 5z"/><circle cx="8" cy="17" r="2"/><circle cx="16" cy="17" r="2"/><path d="M9 4h6"/>',
        'cars' => '<path d="M3 16h18v-4l-2.5-5h-13L3 12z"/><circle cx="7.5" cy="16.5" r="2"/><circle cx="16.5" cy="16.5" r="2"/>',
        'esim' => '<rect x="6" y="3" width="12" height="18" rx="2"/><path d="M10 8h4v4h-4z"/><path d="M9 17h6"/>',
    ];
    $exWhat = ['tickets' => 'Skip-the-line tickets and city passes', 'transfers' => 'Book a ride from the airport in advance',
        'cars' => 'Compare rental cars', 'esim' => 'Mobile data from the moment you land'];
    $exCompact = $exCompact ?? false;
?>
<style>
.extras{margin-top:44px}
.extras.compact{margin-top:0;background:#fff;border-radius:24px;border:1px solid var(--line);padding:18px}
.extras h2{margin:0 0 4px;font-size:24px;letter-spacing:-.02em}
.extras.compact h2{font-size:18px}
.extras>p{margin:0 0 14px;color:var(--muted);font-size:15px}
.exgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px}
.extras.compact .exgrid{grid-template-columns:1fr}
.excard{display:flex;gap:12px;align-items:flex-start;padding:14px;border-radius:18px;border:1px solid var(--line);background:#fff}
.excard svg{flex:none;width:40px;height:40px;padding:8px;border-radius:12px;background:var(--hibiscus-soft);stroke:var(--hibiscus-dark);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.excard b{display:block;font-size:15.5px}
.excard small{display:block;color:var(--muted);font-size:13px;margin:1px 0 8px}
.excard .exl{display:flex;flex-wrap:wrap;gap:6px}
.excard .exl a{display:inline-flex;align-items:center;min-height:38px;padding:0 12px;border-radius:10px;border:1.5px solid var(--line);font-weight:800;font-size:13.5px;color:var(--ink);text-decoration:none}
.excard .exl a:hover{border-color:var(--hibiscus);color:var(--hibiscus-dark)}
.extras .disc{margin:10px 0 0;font-size:12.5px;color:var(--muted);line-height:1.5}
</style>
<section class="extras<?= $exCompact ? ' compact' : '' ?>" aria-labelledby="ex-h">
  <h2 id="ex-h">Sort the rest of your trip</h2>
  <?php if (!$exCompact): ?><p>Tickets, rides and mobile data for <?= e($exName) ?>, from our partner sites.</p><?php endif; ?>
  <div class="exgrid">
    <?php foreach ($exGroups as $kind => $list): ?>
      <div class="excard">
        <svg viewBox="0 0 24 24" aria-hidden="true"><?= $exIcons[$kind] ?? '' ?></svg>
        <div><b><?= e(\App\Repos\Partners::KINDS[$kind] ?? ucfirst($kind)) ?></b><small><?= e($exWhat[$kind] ?? '') ?></small>
          <div class="exl"><?php foreach ($list as $p): ?><a href="/go/<?= e($p['slug']) ?>?<?= e($exQuery) ?>&amp;src=<?= e($exSrc) ?>" target="_blank" rel="sponsored noopener"><?= e($p['name']) ?>&nbsp;&#8599;</a><?php endforeach; ?></div></div>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="disc">Opens the partner's site in a new tab. inoutin may earn a commission, at no extra cost to you. <a href="/terms#money">How inoutin makes money</a></p>
</section>
<?php endif; ?>
