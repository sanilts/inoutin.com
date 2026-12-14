<?php
use App\Services\Flights;
use App\Services\Locale;
/**
 * @var array $q  the search; with results also: $from $to $rows $monthRows $error $currency $code
 */
require APP_PATH . '/Views/partials/site-header.php';
$searched = isset($from, $to);
$ff = $q;
if ($searched) {
    $ff['fromName'] = $from['name'] . ' (' . $from['code'] . ')';
    $ff['toName'] = $to['name'] . ' (' . $to['code'] . ')';
}
$money = static fn(float $v) => Locale::money($v, $currency);
$day = static fn(string $iso) => date('D j M', strtotime(substr($iso, 0, 10)));
$time = static fn(string $iso) => substr($iso, 11, 5);
$stops = static fn(int $n) => $n === 0 ? 'Direct' : ($n === 1 ? '1 stop' : $n . ' stops');
$live = $searched && $code ? '/go/aviasales?c=' . rawurlencode($code) . '&src=flights' : null;
$pax = $q['adults'] + $q['children'] + $q['infants'];
?>
<style>
.flh{background:linear-gradient(135deg,#0E1024 0%,#2A1440 55%,#7A1640 100%);color:#fff;padding:42px 0 54px}
.flh h1{margin:0 0 6px;font-size:clamp(28px,4vw,44px);letter-spacing:-.03em;line-height:1.08}
.flh p.lead{margin:0 0 22px;color:#E4E2F0;font-size:17px;max-width:640px}
.flh.small{padding:24px 0 30px}.flh.small h1{font-size:clamp(22px,3vw,30px)}
.flb{padding:28px 0 64px}
.strip{display:flex;gap:8px;overflow-x:auto;padding:2px 2px 10px;margin:0 0 18px;scrollbar-width:thin}
.strip a{flex:0 0 auto;min-width:112px;padding:10px 12px;border:1.5px solid var(--line);border-radius:14px;text-decoration:none;color:var(--ink);background:#fff}
.strip a b{display:block;font-size:13px}.strip a span{display:block;font-weight:800;font-size:15px;margin-top:2px}
.strip a.on{border-color:var(--ink);box-shadow:inset 0 0 0 1px var(--ink)}
.strip a.low span{color:#0B7A4B}
.strip .ph{min-width:112px;height:58px;border-radius:14px;background:linear-gradient(90deg,#F4F4F8,#FAFAFC,#F4F4F8);background-size:200% 100%;animation:sh 1.2s infinite}
@keyframes sh{to{background-position:-200% 0}}
.flgrid{display:grid;grid-template-columns:250px minmax(0,1fr);gap:24px;align-items:start}
.flt{position:sticky;top:84px;border:1px solid var(--line);border-radius:20px;padding:16px;background:#fff}
.flt h3{margin:0 0 8px;font-size:15px}.flt label{display:flex;align-items:center;gap:8px;padding:6px 0;font-size:14.5px;cursor:pointer}
.flt input{accent-color:var(--hibiscus);width:17px;height:17px}.flt .grp{padding:10px 0;border-top:1px solid var(--line)}.flt .grp:first-child{border-top:0;padding-top:0}
.flt small{color:var(--muted);margin-left:auto}
.nearnote{border:1.5px solid #F7C9A9;background:#FFF6EE;color:#7A3A0C;border-radius:14px;padding:12px 16px;margin:0 0 12px;font-size:14px;line-height:1.5}.nearnote b{color:#5C2A06}
.sorts{display:flex;gap:8px;margin:0 0 12px;flex-wrap:wrap}
.sorts button{flex:1 1 140px;text-align:left;border:1.5px solid var(--line);border-radius:14px;background:#fff;padding:10px 14px;font:inherit;cursor:pointer}
.sorts button b{display:block;font-size:14px}.sorts button span{font-size:13px;color:var(--muted)}
.sorts button[aria-pressed=true]{border-color:var(--ink);box-shadow:inset 0 0 0 1px var(--ink)}
.fare{display:grid;grid-template-columns:minmax(0,1fr) 190px;border:1px solid var(--line);border-radius:20px;background:#fff;margin-bottom:12px;overflow:hidden}
.fare .legs{padding:16px 18px;display:grid;gap:12px}
.leg{display:grid;grid-template-columns:44px minmax(0,1fr);gap:12px;align-items:center}
.al{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;font-weight:800;font-size:13px;color:#fff}
.leg .ln{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.leg .t{font-weight:800;font-size:18px}.leg .ap{font-size:13px;color:var(--muted);font-weight:700}
.leg .mid{flex:1 1 120px;text-align:center;font-size:13px;color:var(--muted)}
.leg .mid i{display:block;height:2px;background:var(--line);border-radius:2px;margin:4px 0;position:relative}
.leg .mid i.st::after{content:"";position:absolute;left:50%;top:-3px;width:8px;height:8px;border-radius:50%;background:#E0245E;transform:translateX(-50%)}
.leg .mid .d{color:#0B7A4B;font-weight:700}.leg .mid .s{color:#B54708;font-weight:700}
.leg .meta{font-size:13px;color:var(--muted);margin-top:2px}
.fare .buy{border-left:1px dashed var(--line);padding:16px;display:flex;flex-direction:column;justify-content:center;gap:8px;background:#FCFCFE}
.fare .buy .pr{font-size:24px;font-weight:800;letter-spacing:-.02em}.fare .buy small{color:var(--muted);font-size:12.5px}
.fare .buy a{display:inline-flex;justify-content:center;align-items:center;gap:6px;min-height:44px;border-radius:12px;background:var(--hibiscus-btn);color:#fff;font-weight:800;text-decoration:none;white-space:nowrap}
.fare .buy a:hover{background:var(--hibiscus-dark)}
.tag{display:inline-block;font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;padding:3px 8px;border-radius:99px;background:#E8F7EF;color:#0B5A3B;margin-bottom:2px}
.livebox{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;border-radius:20px;padding:18px 20px;background:var(--bg-soft);border:1px solid #FFD5E2;margin:6px 0 16px}
.livebox b{display:block;font-size:17px}.livebox span{color:var(--muted);font-size:14.5px}
.livebox a{display:inline-flex;align-items:center;gap:8px;min-height:48px;padding:0 20px;border-radius:14px;background:var(--ink);color:#fff;font-weight:800;text-decoration:none;white-space:nowrap}
.flnote{font-size:13px;color:var(--muted);line-height:1.55;margin:14px 0 0}
.empty{border:1px dashed #D9DAE3;border-radius:20px;padding:28px;text-align:center}
.empty h2{margin:0 0 6px;font-size:22px}.empty p{color:var(--muted);margin:0 0 16px}
.pop h2{font-size:24px;letter-spacing:-.02em;margin:0 0 4px}.pop>p{color:var(--muted);margin:0 0 14px}
.popg{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
.popg a{display:block;border:1px solid var(--line);border-radius:18px;padding:14px 16px;text-decoration:none;color:var(--ink);background:#fff}
.popg a:hover{border-color:var(--hibiscus)}
.popg b{display:block;font-size:16px}.popg small{color:var(--muted)}.popg span{display:block;margin-top:8px;font-weight:800;color:#0B7A4B}
.how{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:34px}
.how div{border-radius:18px;background:var(--bg-soft);padding:18px}.how b{display:block;margin-bottom:4px}.how p{margin:0;color:var(--muted);font-size:14.5px;line-height:1.5}
@media (max-width:640px){.sorts{flex-wrap:nowrap}.sorts button{flex:1 1 0;min-width:0;padding:9px 10px}.fare .buy a{padding:0 16px;flex:0 0 auto}}
@media (max-width:900px){.flgrid{grid-template-columns:1fr}.flt{position:static}.fare{grid-template-columns:1fr}.fare .buy{border-left:0;border-top:1px dashed var(--line);flex-direction:row;align-items:center;justify-content:space-between}.how{grid-template-columns:1fr}}
</style>

<section class="flh<?= $searched ? ' small' : '' ?>">
  <div class="wrap">
    <?php if ($searched): ?>
      <h1><?= e($from['city']) ?> to <?= e($to['city']) ?></h1>
      <p class="lead"><?= e($day($q['depart'])) ?><?= $q['trip'] === 'return' ? ' to ' . e($day((string) $q['return'])) : ', one way' ?> · <?= $pax ?> traveller<?= $pax === 1 ? '' : 's' ?> · <?= e(Flights::CLASSES[$q['class']][0]) ?></p>
    <?php else: ?>
      <h1>Find cheap flights anywhere</h1>
      <p class="lead">Compare fares from hundreds of airlines and travel sites, see the cheapest days to fly, then book where the price is best.</p>
    <?php endif; ?>
    <?php require APP_PATH . '/Views/partials/flight-form.php'; ?>
  </div>
</section>

<main class="wrap flb">
<?php if ($searched): ?>
  <?php if ($q['trip'] === 'oneway' || $q['return']): ?>
  <div class="strip" id="strip" data-from="<?= e($from['code']) ?>" data-to="<?= e($to['code']) ?>" data-depart="<?= e($q['depart']) ?>"
       data-days="<?= $q['trip'] === 'return' ? (int) round((strtotime((string) $q['return']) - strtotime($q['depart'])) / 86400) : '' ?>" aria-label="Cheapest price by departure day">
    <?php for ($i = 0; $i < 7; $i++): ?><div class="ph"></div><?php endfor; ?>
  </div>
  <?php endif; ?>

  <div class="livebox">
    <div><b>See every flight with live prices</b><span>Search all airlines and travel sites right now for <?= e($from['city']) ?> to <?= e($to['city']) ?> on these dates.</span></div>
    <a href="<?= e($live) ?>" target="_blank" rel="sponsored nofollow noopener">Search live prices <span aria-hidden="true">&#8599;</span></a>
  </div>

  <?php if ($rows):
    $airlines = [];
    foreach ($rows as $r) { $airlines[$r['airline']] = ($airlines[$r['airline']] ?? 0) + 1; }
    arsort($airlines);
    $cheapest = $rows[0]['price'];
    $fastest = min(array_map(static fn($r) => $r['minutes'] + (int) $r['minutes_back'] ?: PHP_INT_MAX, $rows));
    $palette = ['#E0245E', '#0E1024', '#2563EB', '#0B7A4B', '#B54708', '#6D28D9', '#0E7490', '#BE185D'];
  ?>
  <div class="flgrid">
    <aside class="flt" aria-label="Filter flights">
      <div class="grp"><h3>Stops</h3>
        <label><input type="checkbox" data-f="stops" value="0" checked> Direct</label>
        <label><input type="checkbox" data-f="stops" value="1" checked> 1 stop</label>
        <label><input type="checkbox" data-f="stops" value="2" checked> 2 or more</label></div>
      <div class="grp"><h3>Airlines</h3>
        <?php foreach ($airlines as $al => $n): ?><label><input type="checkbox" data-f="airline" value="<?= e($al) ?>" checked> <?= e(Flights::airline($al)) ?><small><?= $n ?></small></label><?php endforeach; ?></div>
    </aside>
    <div>
      <?php if (!empty($nearby)): ?>
      <div class="nearnote" role="note"><b>No fares saved for <?= e($day($q['depart'])) ?><?= $q['trip'] === 'return' && $q['return'] ? ' to ' . e($day($q['return'])) : '' ?>.</b> Here are the cheapest fares for the closest dates, up to 3 days either side. For your exact dates, use the live search.</div>
      <?php endif; ?>
      <div class="sorts" role="group" aria-label="Sort">
        <button type="button" data-sort="price" aria-pressed="true"><b>Cheapest</b><span><?= e($money($cheapest)) ?></span></button>
        <button type="button" data-sort="time" aria-pressed="false"><b>Fastest</b><span><?= e(Flights::duration($fastest === PHP_INT_MAX ? null : $fastest)) ?></span></button>
        <button type="button" data-sort="depart" aria-pressed="false"><b>Earliest</b><span>departure</span></button>
      </div>
      <div id="fares">
      <?php foreach ($rows as $i => $r):
        $col = $palette[abs(crc32($r['airline'])) % count($palette)];
        $legs = [[$r['depart'], $r['from'], $r['to'], $r['minutes'], $r['stops']]];
        if ($r['return']) { $legs[] = [$r['return'], $r['to'], $r['from'], (int) $r['minutes_back'], (int) $r['stops_back']]; }
        $href = $r['link'] ? '/go/aviasales?l=' . rawurlencode($r['link']) . '&src=flights' : $live;
      ?>
        <article class="fare" data-price="<?= $r['price'] ?>" data-time="<?= $r['minutes'] + (int) $r['minutes_back'] ?>" data-depart="<?= e(substr($r['depart'], 0, 16)) ?>"
                 data-stops="<?= min(2, max($r['stops'], (int) $r['stops_back'])) ?>" data-airline="<?= e($r['airline']) ?>">
          <div class="legs">
            <?php foreach ($legs as $j => [$when, $a, $b, $min, $st]): ?>
            <div class="leg">
              <div class="al" style="background:<?= $col ?>" aria-hidden="true"><?= e($r['airline']) ?></div>
              <div>
                <div class="ln">
                  <div><div class="t"><?= e($time($when)) ?></div><div class="ap"><?= e($a) ?></div></div>
                  <div class="mid"><?= e(Flights::duration($min ?: null)) ?: '&nbsp;' ?><i class="<?= $st ? 'st' : '' ?>"></i><span class="<?= $st ? 's' : 'd' ?>"><?= e($stops($st)) ?></span></div>
                  <div><div class="t">&nbsp;</div><div class="ap"><?= e($b) ?></div></div>
                </div>
                <div class="meta"><?= $j === 0 ? 'Out' : 'Back' ?> · <?= e($day($when)) ?> · <?= e(Flights::airline($r['airline'])) ?><?= $r['flight'] !== '' && $j === 0 ? ' ' . e($r['airline'] . $r['flight']) : '' ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <div class="buy">
            <div><?php if ($i === 0): ?><span class="tag">Cheapest</span><?php endif; ?><div class="pr"><?= e($money($r['price'])) ?></div><small>per adult<?= $r['return'] ? ', return' : '' ?>, found recently</small></div>
            <a href="<?= e($href) ?>" target="_blank" rel="sponsored nofollow noopener">View deal <span aria-hidden="true">&#8599;</span></a>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
      <p class="flnote">These are the lowest fares travellers found on Aviasales in the last few days, not a live search, so they can change or sell out. You see the final price, baggage and rules on the booking site before you pay. inoutin never takes payments and may earn a commission if you book, at no extra cost to you. <a href="/terms#money">How inoutin makes money</a></p>
    </div>
  </div>
  <?php else: ?>
    <div class="empty">
      <?php if ($error): ?>
        <h2>Flight prices are not available right now</h2><p>The live search still works and shows every airline.</p>
      <?php else: ?>
        <h2>No recent fares for this exact day</h2><p>Travellers have not searched this route for these dates lately. The live search checks every airline now.</p>
      <?php endif; ?>
      <a class="btn" href="<?= e($live) ?>" target="_blank" rel="sponsored nofollow noopener">Search live prices <span aria-hidden="true">&#8599;</span></a>
    </div>
    <?php if (!empty($monthRows)): ?>
      <section class="pop" style="margin-top:28px"><h2>Cheapest days in <?= e(date('F', strtotime($q['depart']))) ?></h2><p>Fares found recently for <?= e($from['city']) ?> to <?= e($to['city']) ?>.</p>
        <div class="popg">
        <?php $seenDay = []; $shown = 0; foreach ($monthRows as $r): $d = substr($r['depart'], 0, 10); if (isset($seenDay[$d]) || $shown >= 9) { continue; } $seenDay[$d] = true; $shown++; $rd = $q['trip'] === 'return' && !empty($r['return']) ? substr($r['return'], 0, 10) : null; ?>
          <a href="/flights?<?= e(http_build_query(['from' => $from['code'], 'to' => $to['code'], 'depart' => $d, 'trip' => $q['trip'], 'return' => $rd, 'adults' => $q['adults'], 'children' => $q['children'], 'infants' => $q['infants'], 'class' => $q['class']])) ?>">
            <b><?= e($day($d)) ?><?= $rd ? ' to ' . e($day($rd)) : '' ?></b><small><?= e($stops($r['stops'])) ?> · <?= e(Flights::airline($r['airline'])) ?></small><span><?= e($money($r['price'])) ?></span></a>
        <?php endforeach; ?>
        </div></section>
    <?php endif; ?>
  <?php endif; ?>

<?php else: ?>
  <section class="pop" id="pop" hidden<?php if (!empty($hub)): ?> data-code="<?= e($hub['code']) ?>" data-name="<?= e($hub['name']) ?>"<?php endif; ?>>
    <h2>Cheap flights from <span data-city></span></h2><p>The lowest fares travellers found recently. Prices can change.</p>
    <div class="popg" data-list></div>
  </section>
  <div class="how">
    <div><b>One search, every airline</b><p>Fares from hundreds of airlines and travel sites in one place, powered by Aviasales.</p></div>
    <div><b>Pick the cheapest day</b><p>See prices for the days around your dates and move your trip to save.</p></div>
    <div><b>Book where you like</b><p>inoutin never takes payments. You book with the airline or travel site you choose.</p></div>
  </div>
<?php endif; ?>
</main>

<script>
(function () {
  // sort and filter the fares on the page
  var list = document.getElementById('fares');
  if (list) {
    var cards = [].slice.call(list.children);
    document.querySelectorAll('[data-sort]').forEach(function (b) {
      b.addEventListener('click', function () {
        document.querySelectorAll('[data-sort]').forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
        var k = b.dataset.sort;
        cards.sort(function (a, c) { return k === 'depart' ? a.dataset.depart.localeCompare(c.dataset.depart) : (+a.dataset[k] || 1e9) - (+c.dataset[k] || 1e9); });
        cards.forEach(function (c) { list.appendChild(c); });
      });
    });
    function apply() {
      var stops = [].slice.call(document.querySelectorAll('[data-f=stops]:checked')).map(function (i) { return i.value; });
      var als = [].slice.call(document.querySelectorAll('[data-f=airline]:checked')).map(function (i) { return i.value; });
      cards.forEach(function (c) { c.hidden = stops.indexOf(c.dataset.stops) < 0 || als.indexOf(c.dataset.airline) < 0; });
    }
    document.querySelectorAll('[data-f]').forEach(function (i) { i.addEventListener('change', apply); });
  }
  // cheapest price for the days around the chosen date
  var strip = document.getElementById('strip');
  if (strip) {
    var d0 = new Date(strip.dataset.depart + 'T12:00:00'), months = {}, days = strip.dataset.days;
    var want = [];
    for (var i = -3; i <= 3; i++) { var d = new Date(d0); d.setDate(d.getDate() + i); want.push(d.toISOString().slice(0, 10)); months[want[want.length - 1].slice(0, 7)] = 1; }
    Promise.all(Object.keys(months).map(function (m) {
      return fetch('/api/flights/calendar?from=' + strip.dataset.from + '&to=' + strip.dataset.to + '&month=' + m + (days ? '&days=' + days : '')).then(function (r) { return r.json(); }).catch(function () { return { days: [] }; });
    })).then(function (res) {
      var by = {}; res.forEach(function (r) { (r.days || []).forEach(function (x) { by[x.date] = x; }); });
      var prices = want.map(function (w) { return by[w] ? by[w].price : null; }).filter(function (p) { return p !== null; });
      if (!prices.length) { strip.remove(); return; }
      var low = Math.min.apply(null, prices), today = new Date().toISOString().slice(0, 10);
      strip.innerHTML = '';
      want.forEach(function (w) {
        if (w < today) return;
        var a = document.createElement('a'), u = new URL(location.href);
        u.searchParams.set('depart', w);
        if (days) { var r = new Date(w + 'T12:00:00'); r.setDate(r.getDate() + (+days)); u.searchParams.set('return', r.toISOString().slice(0, 10)); }
        a.href = u.pathname + u.search;
        if (w === strip.dataset.depart) a.className = 'on';
        if (by[w] && by[w].price === low) a.className += ' low';
        var b = document.createElement('b'); b.textContent = new Date(w + 'T12:00:00').toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' });
        var s = document.createElement('span'); s.textContent = by[w] ? by[w].label : 'See prices';
        if (!by[w]) s.style.cssText = 'font-weight:600;font-size:13px;color:var(--muted)';
        a.appendChild(b); a.appendChild(s); strip.appendChild(a);
      });
    });
  }
  // landing: popular routes from the city this device searched from last
  var pop = document.getElementById('pop');
  if (pop) {
    try {
      var last = null;
      try { last = JSON.parse(localStorage.getItem('fl-from') || 'null'); } catch (e) {}
      if (!(last && last.code) && pop.dataset.code) last = { code: pop.dataset.code, name: pop.dataset.name };
      if (last && last.code) {
        fetch('/api/flights/popular?from=' + encodeURIComponent(last.code)).then(function (r) { return r.json(); }).then(function (d) {
          if (!d.routes || !d.routes.length) return;
          pop.querySelector('[data-city]').textContent = last.name.replace(/\s*\([A-Z]{3}\)$/, '');
          var box = pop.querySelector('[data-list]');
          d.routes.forEach(function (r) {
            var a = document.createElement('a');
            var ret = new Date(r.date + 'T12:00:00'); ret.setDate(ret.getDate() + 7);
            a.href = '/flights?from=' + last.code + '&to=' + r.to + '&depart=' + r.date + '&trip=oneway&fromName=' + encodeURIComponent(last.name) + '&toName=' + encodeURIComponent(r.city + ' (' + r.to + ')');
            var b = document.createElement('b'); b.textContent = r.city;
            var sm = document.createElement('small'); sm.textContent = r.country + ' · ' + (r.stops ? r.stops + ' stop' + (r.stops > 1 ? 's' : '') : 'Direct');
            var s = document.createElement('span'); s.textContent = 'from ' + r.price;
            a.appendChild(b); a.appendChild(sm); a.appendChild(s); box.appendChild(a);
          });
          pop.hidden = false;
        });
      }
    } catch (e) {}
  }
})();
</script>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
