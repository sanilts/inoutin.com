<?php
/** Shared report styles, the period bar and the chart script. @var string $range @var string $from @var string $to @var array $f */
use App\Repos\StatsReport as R;
use App\Services\Fmt;
?>
<style>
.rbar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0 0 16px}
.rbar .tabs{margin:0}
.rbar form{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.rbar input[type=date]{font:inherit;font-size:13.5px;padding:6px 8px;border:1px solid var(--line);border-radius:9px;background:#fff}
.fchips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 16px}
.fchips a{display:inline-flex;gap:6px;align-items:center;background:var(--ink);color:#fff;border-radius:99px;padding:5px 12px;font-size:13px;font-weight:700;text-decoration:none}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:0;background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden;margin:0 0 18px}
.kpis a{padding:14px 16px;text-decoration:none;color:inherit;border-right:1px solid var(--line);border-bottom:3px solid transparent}
.kpis a[aria-current]{border-bottom-color:#D81B5A;background:#FFF8FA}
.kpis .k{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:var(--muted)}
.kpis b{display:block;font-size:24px;letter-spacing:-.02em;margin:4px 0 2px}
.chg{font-size:12.5px;font-weight:700;color:var(--muted)}.chg.up{color:#0B7A50}.chg.down{color:#B42318}
.lc{position:relative;width:100%;box-sizing:border-box;padding-left:44px}
.lc-svg{width:100%;height:100%;display:block;overflow:visible}
.lc-grid{stroke:#ECEDF3;stroke-width:1;vector-effect:non-scaling-stroke}
.lc-labels{position:absolute;top:0;bottom:0;left:44px;right:0;pointer-events:none;font-size:11px;color:#6B6F88}
.lc-y{position:absolute;left:-46px;width:40px;text-align:right;transform:translateY(-50%)}
.lc-xl{position:absolute;bottom:0;transform:translateX(-50%);white-space:nowrap}
@media (max-width:600px){.lc-xl:nth-of-type(even){display:none}}
.lc-x{stroke:#9A9DB4;stroke-width:1;vector-effect:non-scaling-stroke}
.lc-tip{position:absolute;top:6px;pointer-events:none;background:#fff;border:1px solid var(--line);border-radius:10px;padding:8px 10px;font-size:13px;box-shadow:0 10px 24px -14px rgba(14,16,36,.4);white-space:nowrap;z-index:2}
.lc-tip .h{color:var(--muted);font-size:12px;margin-bottom:3px}
.lc-tip .r{display:flex;align-items:center;gap:7px}
.lc-tip .r b{min-width:40px}
.lc-legend{display:flex;gap:16px;flex-wrap:wrap;font-size:13px;color:#454962;margin:0 0 6px}
.lc-legend span{display:inline-flex;gap:6px;align-items:center}
.rgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(440px,100%),1fr));gap:18px}
.rgrid .card{margin:0}
.bt{width:100%;border-collapse:collapse;font-size:14px}
.bt th{font-size:11.5px;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;font-weight:800;text-align:right;padding:6px 8px;border-bottom:1px solid var(--line)}
.bt th:first-child{text-align:left}
.bt td{padding:0 8px;height:34px;text-align:right;font-variant-numeric:tabular-nums;border-bottom:1px solid #F3F4F8;white-space:nowrap}
.bt td:first-child{text-align:left;position:relative;white-space:normal;max-width:0;width:55%}
.bt td:first-child .bar{position:absolute;inset:4px auto 4px 0;background:#FDE3EC;border-radius:6px;z-index:0}
.bt td:first-child a,.bt td:first-child span.t{position:relative;z-index:1;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--ink);text-decoration:none;padding-left:8px;font-weight:600}
.bt td:first-child a:hover{color:var(--hibiscus-dark)}
.cardh{display:flex;justify-content:space-between;align-items:baseline;gap:10px;margin:0 0 8px}
.cardh h2{margin:0}
.cardh a{font-size:13px;font-weight:700}
.empty{color:var(--muted);padding:16px 0;font-size:14px}
</style>
<div class="rbar">
  <nav class="tabs" aria-label="Period">
    <?php foreach (R::RANGES as $k => $lbl): ?><a href="<?= e(Fmt::q(['range' => $k, 'from' => null, 'to' => null])) ?>"<?= $range === $k ? ' aria-current="true"' : '' ?>><?= e($lbl) ?></a><?php endforeach; ?>
  </nav>
  <form method="get" aria-label="Custom dates"><?php foreach ($_GET as $k => $v): if (in_array($k, ['range', 'from', 'to'], true) || !is_string($v)) { continue; } ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
    <input type="hidden" name="range" value="custom">
    <label class="sr-only" for="rf">From</label><input id="rf" type="date" name="from" value="<?= e($from) ?>" max="<?= e(gmdate('Y-m-d')) ?>">
    <label class="sr-only" for="rt">To</label><input id="rt" type="date" name="to" value="<?= e($to) ?>" max="<?= e(gmdate('Y-m-d')) ?>">
    <button class="btn ghost small" type="submit">Show</button>
  </form>
</div>
<?php if (!empty($f)): ?>
  <div class="fchips"><?php foreach ($f as $k => $v): ?><a href="<?= e(Fmt::q([$k => null])) ?>" title="Remove this filter"><?= e(R::FILTERS[$k][1] . ': ' . ($k === 'country' ? (\App\Services\Locale::countryName($v) ?? $v) : $v)) ?> <span aria-hidden="true">&times;</span><span class="sr-only">remove</span></a><?php endforeach; ?></div>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.lc[data-chart]').forEach(function (box) {
    var d = JSON.parse(box.getAttribute('data-chart')), svg = box.querySelector('svg'), tip = box.querySelector('.lc-tip'), line = box.querySelector('.lc-x');
    function fmt(v) {
      if (d.fmt === 'pct') return Math.round(v) + '%';
      if (d.fmt === 'dur') { v = Math.round(v); return Math.floor(v / 60) + 'm ' + String(v % 60).padStart(2, '0') + 's'; }
      return Number(v).toLocaleString();
    }
    function show(clientX) {
      var r = svg.getBoundingClientRect(), sx = (clientX - r.left) / r.width * d.w;
      var i = d.n === 1 ? 0 : Math.round((sx - d.l) / d.iw * (d.n - 1));
      i = Math.max(0, Math.min(d.n - 1, i));
      var x = d.n === 1 ? d.l + d.iw / 2 : d.l + d.iw * i / (d.n - 1);
      line.setAttribute('x1', x); line.setAttribute('x2', x); line.setAttribute('visibility', 'visible');
      tip.textContent = '';
      d.series.forEach(function (s, si) {
        var p = s.points[i]; if (!p) return;
        var row = document.createElement('div'); row.className = 'r';
        var k = document.createElementNS('http://www.w3.org/2000/svg', 'svg'); k.setAttribute('width', 14); k.setAttribute('height', 6);
        var l = document.createElementNS('http://www.w3.org/2000/svg', 'line'); l.setAttribute('x1', 1); l.setAttribute('x2', 13); l.setAttribute('y1', 3); l.setAttribute('y2', 3); l.setAttribute('stroke', s.color); l.setAttribute('stroke-width', 2); if (s.dash) l.setAttribute('stroke-dasharray', '3 2'); k.appendChild(l);
        var b = document.createElement('b'); b.textContent = fmt(p[1]);
        var nm = document.createElement('span'); nm.textContent = p[0] + (d.series.length > 1 ? ' · ' + s.name : ''); nm.style.color = '#6B6F88';
        row.appendChild(k); row.appendChild(b); row.appendChild(nm); tip.appendChild(row);
      });
      tip.hidden = false;
      var px = x / d.w * r.width, tw = tip.offsetWidth;
      tip.style.left = Math.max(0, Math.min(r.width - tw, px + 12 + tw > r.width ? px - tw - 12 : px + 12)) + 'px';
    }
    box.addEventListener('pointermove', function (e) { show(e.clientX); });
    box.addEventListener('pointerleave', function () { tip.hidden = true; line.setAttribute('visibility', 'hidden'); });
    box.tabIndex = 0;
    var ki = d.n - 1;
    box.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      e.preventDefault(); ki = Math.max(0, Math.min(d.n - 1, ki + (e.key === 'ArrowRight' ? 1 : -1)));
      var r = svg.getBoundingClientRect(); show(r.left + ((d.n === 1 ? d.l + d.iw / 2 : d.l + d.iw * ki / (d.n - 1)) / d.w) * r.width);
    });
    box.addEventListener('blur', function () { tip.hidden = true; line.setAttribute('visibility', 'hidden'); });
  });
});
</script>
