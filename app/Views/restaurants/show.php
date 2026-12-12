<?php
require APP_PATH . '/Views/partials/site-header.php';
use App\Repos\Restaurants;

$cu = Restaurants::cuisineLabel($r['cuisine'], 4);
$kindLabel = $r['kind'] === 'cafe' ? 'Cafe' : 'Restaurant';
$hours = Restaurants::hoursLines($r['opening_hours']);
$diets = Restaurants::dietLabels($r['diet']);
$osmType = ['n' => 'node', 'w' => 'way', 'r' => 'relation'][$r['osm_type']] ?? 'node';
$osmUrl = "https://www.openstreetmap.org/{$osmType}/" . (int) $r['osm_id'];
$mapUrl = sprintf('https://www.openstreetmap.org/?mlat=%1$s&mlon=%2$s#map=18/%1$s/%2$s', $r['lat'], $r['lon']);
$dirUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($r['lat'] . ',' . $r['lon']);
$site = $r['website'] ? preg_replace('~^https?://(www\.)?~i', '', rtrim((string) $r['website'], '/')) : null;
$takes = in_array($r['reservation'], ['yes', 'required', 'recommended', 'only'], true);
$bookNote = match ($r['reservation']) {
    'required', 'only' => 'Booking ahead is required here.',
    'recommended'      => 'Booking ahead is recommended.',
    'yes'              => 'Takes table bookings.',
    'no'               => 'Does not take bookings: just walk in.',
    default            => null,
};
$tints = [['#FFE7EF', '#B8124B'], ['#FFF1DB', '#9A5300'], ['#E3F4EA', '#1C6B43'], ['#E6EEFF', '#2B4FA8'], ['#F1E8FF', '#6430B0'], ['#E0F5F6', '#11686E']];
$tint = $tints[crc32((string) ($r['cuisine'] ?: $r['name'])) % count($tints)];
$base = "/restaurants/{$country['slug']}/{$r['slug']}";
?>
<style>
.rphoto.noimg{display:grid;place-items:center;background:var(--tint)}
.rphoto.noimg svg{width:26%;fill:none;stroke:var(--ink-tint);stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round;opacity:.85}
.book{margin-top:24px;border:1px solid var(--line);border-radius:22px;padding:20px 20px 18px;background:#fff;box-shadow:0 18px 40px -30px rgba(14,16,36,.4)}
.book h2{margin:0;font-size:20px;letter-spacing:-.01em}
.book .note{margin:6px 0 0;color:var(--muted);font-size:14.5px}
.book .actions{margin-top:16px}
.book .btn svg{width:18px;height:18px;margin-right:8px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.book .disc{margin:14px 0 0;font-size:12.5px;color:var(--muted);line-height:1.5}
.book .disc a{color:var(--muted)}
.info{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:16px;margin-top:40px}
.info section{border:1px solid var(--line);border-radius:20px;padding:18px 20px}
.info h2{margin:0 0 10px;font-size:15px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}
.info p,.info li{margin:0;font-size:15.5px;line-height:1.6;overflow-wrap:anywhere}
.info ul{list-style:none;margin:0;padding:0}
.info a{color:var(--hibiscus-dark);font-weight:700}
.info .raw{font-family:ui-monospace,Menlo,monospace;font-size:13.5px}
.info .small{margin-top:10px;font-size:13px;color:var(--muted)}
</style>
<main class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb">
    <a href="/destinations/<?= e($country['slug']) ?>"><?= e($country['name']) ?></a><span>/</span>
    <?php if ($r['dest_slug']): ?><a href="/destinations/<?= e($country['slug']) ?>/<?= e($r['dest_slug']) ?>"><?= e($r['dest_name']) ?></a><span>/</span>
      <a href="/destinations/<?= e($country['slug']) ?>/<?= e($r['dest_slug']) ?>/restaurants">Restaurants</a><?php endif; ?>
  </nav>
  <section class="dhead">
    <div>
      <div class="dphoto rphoto<?= $r['image_file'] ? '' : ' noimg' ?>" style="--tint:<?= $tint[0] ?>;--ink-tint:<?= $tint[1] ?>">
        <?php if ($r['image_file']): ?><img src="/media/r/<?= (int) $r['id'] ?>" alt="<?= e($r['name']) ?>" width="720" height="540" fetchpriority="high" decoding="async" onerror="this.parentNode.classList.add('noimg');this.remove()">
        <?php elseif ($r['kind'] === 'cafe'): ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9h13v5a5 5 0 01-5 5H9a5 5 0 01-5-5z"/><path d="M17 10h1.5a2.5 2.5 0 010 5H17"/><path d="M8 3c0 1.5 1 1.5 1 3M12 3c0 1.5 1 1.5 1 3"/></svg>
        <?php else: ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3v8M5 3v5a2 2 0 004 0V3M7 11v10"/><path d="M17 21V3c-2 1-3.5 3.5-3.5 7 0 2 1 3 3.5 3"/></svg><?php endif; ?>
      </div>
      <details class="credits"><summary>Sources and credits</summary><ol>
        <li>Details: <a href="<?= e($osmUrl) ?>" rel="noopener">OpenStreetMap</a> contributors, <a href="https://opendatacommons.org/licenses/odbl/" rel="noopener license">ODbL</a>. Anyone can correct them on OpenStreetMap.</li>
        <?php if ($r['description']): ?><li>Description: <a href="https://www.wikidata.org/wiki/<?= e($r['qid']) ?>" rel="noopener">Wikidata</a>, CC0</li><?php endif; ?>
        <?php if ($r['image_file']): ?><li>Photo: <?= e($r['image_author'] ?: 'Unknown author') ?>, <?php if ($r['image_license_url']): ?><a href="<?= e($r['image_license_url']) ?>" rel="noopener license"><?= e($r['image_license']) ?></a><?php else: ?><?= e($r['image_license']) ?><?php endif; ?>, via <a href="<?= e(\App\Services\Commons::pageUrl($r['image_file'])) ?>" rel="noopener">Wikimedia Commons</a></li><?php endif; ?>
      </ol></details>
    </div>
    <div class="dinfo">
      <h1><?= e($r['name']) ?></h1>
      <p class="sub"><?= e($cu ? $cu . ' ' . strtolower($kindLabel) : $kindLabel) ?><?= $r['dest_name'] ? ' in ' . e($r['dest_name']) : '' ?></p>
      <div class="facts">
        <?php if ($r['dest_name'] && (int) $r['rank_in_dest'] > 0 && (int) $r['rank_in_dest'] <= 30): ?><span>#<?= (int) $r['rank_in_dest'] ?> of restaurants in <?= e($r['dest_name']) ?></span><?php endif; ?>
        <?php if ($r['distance_km'] !== null && (float) $r['distance_km'] >= 2 && $r['dest_name']): ?><span><?= e(\App\Services\Locale::distance((float) $r['distance_km'])) ?> from the centre</span><?php endif; ?>
        <?php foreach ($diets as $dl): ?><span><?= e($dl) ?></span><?php endforeach; ?>
        <?php if ((int) $r['outdoor_seating'] === 1): ?><span>Outdoor seating</span><?php endif; ?>
        <?php if ($r['wheelchair'] === 'yes'): ?><span>Wheelchair accessible</span><?php elseif ($r['wheelchair'] === 'limited'): ?><span>Partly wheelchair accessible</span><?php endif; ?>
        <a href="<?= e($mapUrl) ?>" rel="noopener">View on map</a>
      </div>
      <?php if ((int) $r['rating_count'] > 0): ?><p style="margin:14px 0 0"><a class="rating-line" href="#reviews"><?php $value = (float) $r['rating_avg']; require APP_PATH . '/Views/partials/stars.php'; ?> <?= e(number_format((float) $r['rating_avg'], 1)) ?> <small><?= (int) $r['rating_count'] ?> <?= (int) $r['rating_count'] === 1 ? 'review' : 'reviews' ?></small></a></p><?php endif; ?>
      <?php if ($r['description']): ?><p class="summary"><?= e(ucfirst((string) $r['description'])) ?></p><?php endif; ?>

      <div class="book" id="book">
        <h2><?= $bookers ? 'Book a table' : ($takes || $r['phone'] ? 'Book or ask' : 'Visit') ?></h2>
        <?php if ($bookNote): ?><p class="note"><?= e($bookNote) ?></p><?php endif; ?>
        <div class="actions">
          <?php foreach ($bookers as $i => $bk): ?>
            <a class="btn <?= $i === 0 ? 'primary' : 'ghost' ?>" href="/go/<?= e($bk['slug']) ?>?r=<?= (int) $r['id'] ?>&amp;src=restaurant" target="_blank" rel="nofollow sponsored noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>Reserve on <?= e($bk['name']) ?></a>
          <?php endforeach; ?>
          <?php if ($r['phone']): ?><a class="btn <?= $bookers ? 'ghost' : 'primary' ?>" href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $r['phone'])) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2"/></svg><?= $takes ? 'Call to book' : 'Call' ?></a><?php endif; ?>
          <?php if ($site): ?><a class="btn ghost" href="<?= e($r['website']) ?>" rel="noopener nofollow" target="_blank">Website</a><?php endif; ?>
          <a class="btn ghost" href="<?= e($dirUrl) ?>" rel="noopener" target="_blank">Directions</a>
        </div>
        <?php if ($bookers): ?><p class="disc">Booking opens the partner's website in a new tab. inoutin may earn a commission when you book, at no extra cost to you. Partners cannot pay to change our rankings or reviews. <a href="/terms#money">How inoutin makes money</a></p><?php endif; ?>
      </div>
    </div>
  </section>

  <div class="info">
    <section aria-labelledby="h-where">
      <h2 id="h-where">Where</h2>
      <?php if ($r['address']): ?><p><?= e($r['address']) ?></p><?php endif; ?>
      <p<?= $r['address'] ? ' class="small"' : '' ?>><a href="<?= e($mapUrl) ?>" rel="noopener">Open the map</a> · <a href="<?= e($dirUrl) ?>" rel="noopener" target="_blank">Directions</a></p>
    </section>
    <section aria-labelledby="h-hours">
      <h2 id="h-hours">Opening hours</h2>
      <?php if ($hours): ?><ul><?php foreach ($hours as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
      <?php elseif ($r['opening_hours']): ?><p class="raw"><?= e($r['opening_hours']) ?></p>
      <?php else: ?><p>Not known yet. Call or check their website before you go.</p><?php endif; ?>
      <p class="small">Hours can change on holidays. Last checked against OpenStreetMap <?= e(date('M Y', strtotime((string) $r['seen_at']))) ?>.</p>
    </section>
    <section aria-labelledby="h-contact">
      <h2 id="h-contact">Contact</h2>
      <ul>
        <?php if ($r['phone']): ?><li><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $r['phone'])) ?>"><?= e($r['phone']) ?></a></li><?php endif; ?>
        <?php if ($site): ?><li><a href="<?= e($r['website']) ?>" rel="noopener nofollow" target="_blank"><?= e(mb_strimwidth((string) $site, 0, 40, '…')) ?></a></li><?php endif; ?>
        <?php if (!$r['phone'] && !$site): ?><li>No phone number or website listed yet.</li><?php endif; ?>
      </ul>
      <?php if ($bookNote): ?><p class="small"><?= e($bookNote) ?></p><?php endif; ?>
    </section>
  </div>

  <?php $rvSubject = ['name' => $r['name'], 'url' => $base, 'avg' => $r['rating_avg'], 'count' => $r['rating_count']];
        require APP_PATH . '/Views/partials/reviews.php'; ?>

  <?php if ($nearbyFood): ?>
    <section class="near">
      <div class="sechead"><h2>More places to eat nearby</h2><?php if ($r['dest_slug']): ?><a href="/destinations/<?= e($country['slug']) ?>/<?= e($r['dest_slug']) ?>/restaurants">All restaurants in <?= e($r['dest_name']) ?></a><?php endif; ?></div>
      <div class="cards">
        <?php $countrySlug = $country['slug']; $showRank = false; foreach ($nearbyFood as $rc) { require APP_PATH . '/Views/partials/restaurant-card.php'; } ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($nearbyThings): ?>
    <section class="near">
      <h2>Things to do nearby</h2>
      <div class="cards">
        <?php $countrySlug = $country['slug']; $showRank = false; $showPlace = false; foreach ($nearbyThings as $t) { require APP_PATH . '/Views/partials/thing-card.php'; } ?>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
