<?php use App\Services\Locale;
$heading = 'Live'; $headActions = '<a class="btn ghost small" href="' . e(cu('/analytics')) . '">Full report</a>';
require APP_PATH . '/Views/console/_top.php'; ?>
<style>
.livebig{display:flex;align-items:center;gap:14px;background:#fff;border:1px solid var(--line);border-radius:18px;padding:18px 20px;margin-bottom:18px}
.livebig b{font-size:44px;letter-spacing:-.03em}
.livebig .dot{width:12px;height:12px;border-radius:50%;background:#0B7A50;box-shadow:0 0 0 0 rgba(11,122,80,.5);animation:lp 1.6s infinite}
@keyframes lp{70%{box-shadow:0 0 0 12px rgba(11,122,80,0)}100%{box-shadow:0 0 0 0 rgba(11,122,80,0)}}
@media (prefers-reduced-motion:reduce){.livebig .dot{animation:none}}
.lgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(300px,100%),1fr));gap:18px}
.lgrid .card{margin:0}
.lgrid li{display:flex;justify-content:space-between;gap:10px;padding:7px 0;border-bottom:1px solid #F3F4F8;font-size:14px}
.lgrid ul{list-style:none;margin:0;padding:0}
.lgrid li span:first-child{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.spark{display:flex;align-items:flex-end;gap:2px;height:70px;margin-top:6px}
.spark i{flex:1;background:#D81B5A;border-radius:3px 3px 0 0;min-height:2px;opacity:.85}
</style>
<div class="livebig" role="status" aria-live="polite"><span class="dot" aria-hidden="true"></span><div><b id="lv-now"><?= (int) $live['now'] ?></b><div class="muted">visitors on inoutin in the last 5 minutes</div></div></div>
<div class="card"><h2>Page views, last 30 minutes</h2><div class="spark" id="lv-spark" aria-hidden="true"></div><p class="muted" style="font-size:12.5px;margin:6px 0 0">Updates every 10 seconds.</p></div>
<div class="lgrid">
  <?php foreach (['pages' => 'Pages they are on', 'sources' => 'Came from', 'countries' => 'Countries', 'devices' => 'Devices'] as $k => $t): ?>
    <div class="card"><h2><?= e($t) ?></h2><ul id="lv-<?= e($k) ?>"></ul></div>
  <?php endforeach; ?>
</div>
<script>
(function () {
  var first = <?= json_encode($live, JSON_UNESCAPED_UNICODE) ?>;
  function fill(id, obj) {
    var ul = document.getElementById(id); ul.textContent = '';
    var keys = Object.keys(obj || {});
    if (!keys.length) { var li = document.createElement('li'); li.textContent = 'Nobody right now'; li.style.color = '#7A7E98'; ul.appendChild(li); return; }
    keys.forEach(function (k) {
      var li = document.createElement('li'), a = document.createElement('span'), b = document.createElement('b');
      a.textContent = k; b.textContent = obj[k]; li.appendChild(a); li.appendChild(b); ul.appendChild(li);
    });
  }
  function draw(d) {
    document.getElementById('lv-now').textContent = d.now;
    ['pages', 'sources', 'countries', 'devices'].forEach(function (k) { fill('lv-' + k, d[k]); });
    var sp = document.getElementById('lv-spark'); sp.textContent = '';
    var max = Math.max.apply(null, [1].concat((d.minutes || []).map(function (m) { return +m.n; })));
    (d.minutes || []).forEach(function (m) { var i = document.createElement('i'); i.style.height = (100 * m.n / max) + '%'; i.title = m.m + ' UTC: ' + m.n + ' views'; sp.appendChild(i); });
  }
  draw(first);
  setInterval(function () {
    if (document.hidden) return;
    fetch('<?= e(cu('/analytics/live')) ?>?json=1', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(draw).catch(function () {});
  }, 10000);
})();
</script>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
