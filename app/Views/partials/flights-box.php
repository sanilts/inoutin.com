<?php
/**
 * "Flights to ...": the flight search with the nearest airport city filled in.
 * @var string $flName place name  @var float|null $flLat  @var float|null $flLon  @var int|null $flDest destination id
 */
if (\App\Services\Flights::enabled() && is_numeric($flLat ?? null) && is_numeric($flLon ?? null)):
  $flTo = \App\Services\Flights::nearest((float) $flLat, (float) $flLon);
  if ($flTo):
    $ff = ['to' => $flTo['code'], 'toName' => $flTo['name'] . ' (' . $flTo['code'] . ')'];
    $ffId = 'ffd'; ?>
<style>
.flbox{margin-top:48px;border-radius:24px;padding:24px;background:linear-gradient(135deg,#0E1024 0%,#2A1440 60%,#7A1640 100%);color:#fff}
.flbox h2{margin:0 0 4px;font-size:24px;letter-spacing:-.02em}
.flbox .sub{margin:0 0 16px;color:#E4E2F0}
.flbox .disc{margin:12px 0 0;font-size:12.5px;color:#D6D3E6}.flbox .disc a{color:#fff}
@media (max-width:720px){.flbox{padding:16px}}
</style>
<section class="flbox" id="flights" aria-labelledby="fl-h">
  <h2 id="fl-h">Flights to <?= e($flName) ?></h2>
  <p class="sub">Nearest airport: <?= e($flTo['name']) ?> (<?= e($flTo['code']) ?>)<?= $flTo['km'] > 5 ? ', about ' . e(\App\Services\Locale::distance((float) $flTo['km'])) . ' away' : '' ?>. Compare fares from hundreds of airlines.</p>
  <?php require APP_PATH . '/Views/partials/flight-form.php'; ?>
  <p class="disc">Prices come from Aviasales. inoutin may earn a commission if you book, at no extra cost to you. <a href="/terms#money">How inoutin makes money</a></p>
</section>
<?php endif; endif; ?>
