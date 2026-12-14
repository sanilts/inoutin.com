<?php
/**
 * Flight search form, Skyscanner style: return or one way, from, swap, to, dates, travellers and cabin.
 * @var array $ff  prefill: from, fromName, to, toName, depart, return, trip, adults, children, infants, class, direct
 * @var string $ffId  unique prefix when there are two forms on a page
 */
$ff = ($ff ?? []) + ['from' => '', 'fromName' => '', 'to' => '', 'toName' => '', 'depart' => '', 'return' => '', 'trip' => 'return', 'adults' => 1, 'children' => 0, 'infants' => 0, 'class' => 'economy', 'direct' => false];
$ffId = $ffId ?? 'ff';
$ffDepart = $ff['depart'] ?: gmdate('Y-m-d', strtotime('+21 days'));
$ffReturn = $ff['return'] ?: gmdate('Y-m-d', strtotime($ffDepart) + 7 * 86400);
$ffPax = (int) $ff['adults'] + (int) $ff['children'] + (int) $ff['infants'];
if (!defined('FF_STYLED')): define('FF_STYLED', true); ?>
<style>
.ffm{background:#fff;border-radius:24px;padding:18px;box-shadow:0 18px 50px rgba(14,16,36,.14);border:1px solid var(--line)}
.ffm .trip{display:flex;gap:6px;margin-bottom:12px;flex-wrap:wrap;align-items:center}
.ffm .trip label{color:var(--ink);background:#fff;display:inline-flex;align-items:center;gap:6px;min-height:36px;padding:0 14px;border-radius:99px;border:1.5px solid var(--line);font-weight:700;font-size:14px;cursor:pointer}
.ffm .trip input{position:absolute;opacity:0;pointer-events:none}
.ffm .trip label:has(input:checked){background:var(--ink);border-color:var(--ink);color:#fff}
.ffm .trip label:has(input:focus-visible){outline:2px solid var(--hibiscus);outline-offset:2px}
.ffm .trip .dir{margin-left:auto;border:0;padding:0;background:transparent;font-weight:600;color:var(--muted)}
.ffm .trip .dir input{position:static;opacity:1;pointer-events:auto;accent-color:var(--hibiscus);width:18px;height:18px}
.ffm .row{display:grid;grid-template-columns:1.25fr auto 1.25fr 1fr 1fr 1.15fr auto;gap:8px;align-items:stretch}
.ffm .f{position:relative;min-width:0;border:1.5px solid #D9DAE3;border-radius:14px;padding:8px 12px 7px;background:#fff}
.ffm .f:focus-within{border-color:var(--hibiscus);box-shadow:0 0 0 3px var(--hibiscus-soft)}
.ffm .f>span{display:block;font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:var(--muted)}
.ffm .f input,.ffm .f select,.ffm .f button.pax{display:block;width:100%;min-width:0;border:0;padding:2px 0 0;font:inherit;font-size:16px;font-weight:700;color:var(--ink);background:transparent;outline:0;text-align:left;cursor:pointer}
.ffm .f input[type=date]{cursor:text}
.ffm .f.off{opacity:.45}
.ffm .swap{align-self:center;width:40px;height:40px;border-radius:50%;border:1.5px solid var(--line);background:#fff;cursor:pointer;display:grid;place-items:center}
.ffm .swap svg{width:18px;height:18px;stroke:var(--ink);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ffm .go{min-height:58px;padding:0 26px;border:0;border-radius:14px;background:var(--hibiscus-btn);color:#fff;font:inherit;font-weight:800;font-size:16px;cursor:pointer}
.ffm .go:hover{background:var(--hibiscus-dark)}
.ffm .sug{position:absolute;left:-2px;right:-2px;top:calc(100% + 6px);z-index:30;background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:0 16px 40px rgba(14,16,36,.16);padding:6px;display:none;max-height:340px;overflow:auto;min-width:280px}
.ffm .sug.on{display:block}
.ffm .f:has(.sug.on){z-index:31}.ffm .row:has(.sug.on) .swap{visibility:hidden}
.ffm .sug button{display:flex;width:100%;gap:10px;align-items:center;text-align:left;border:0;background:none;padding:9px 10px;border-radius:10px;font:inherit;cursor:pointer}
.ffm .sug button:hover,.ffm .sug button.hi{background:var(--hibiscus-soft)}
.ffm .sug b{font-size:15px}.ffm .sug small{display:block;color:var(--muted);font-size:12.5px}
.ffm .sug i{margin-left:auto;font-style:normal;font-weight:800;font-size:13px;color:var(--muted)}
.ffm .pp{position:absolute;right:-2px;top:calc(100% + 6px);z-index:30;width:290px;background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 16px 40px rgba(14,16,36,.16);padding:14px;display:none}
.ffm .pp.on{display:block}
.ffm .pp .r{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 0}
.ffm .pp .r b{display:block;font-size:15px}.ffm .pp .r small{color:var(--muted);font-size:12.5px}
.ffm .pp .st{display:flex;align-items:center;gap:10px}
.ffm .pp .st button{width:34px;height:34px;border-radius:50%;border:1.5px solid var(--line);background:#fff;font:inherit;font-size:18px;font-weight:700;cursor:pointer}
.ffm .pp .st output{min-width:16px;text-align:center;font-weight:800}
.ffm .pp select{width:100%;margin-top:8px;font:inherit;font-size:15px;padding:9px 10px;border:1.5px solid #D9DAE3;border-radius:12px}
.ffm .pp .done{margin-top:12px;width:100%;min-height:42px;border:0;border-radius:12px;background:var(--ink);color:#fff;font:inherit;font-weight:800;cursor:pointer}
.ffm .err{margin:10px 2px 0;color:#B42318;font-weight:700;font-size:14px}
@media (max-width:1060px){.ffm .row{grid-template-columns:1fr auto 1fr;}.ffm .row .f.d1{grid-column:1}.ffm .row .f.d2{grid-column:2 / 4}.ffm .row .f.px{grid-column:1 / 3}.ffm .go{grid-column:3}}
@media (max-width:640px){.ffm{padding:14px;border-radius:20px}.ffm .row{grid-template-columns:1fr 1fr}.ffm .row .f.o,.ffm .row .f.t{grid-column:1 / 3}.ffm .swap{position:absolute;right:14px;top:47px;z-index:2;grid-column:auto;box-shadow:0 2px 8px rgba(14,16,36,.12)}.ffm .row{position:relative}.ffm .row .f.d1{grid-column:1}.ffm .row .f.d2{grid-column:2}.ffm .row .f.px{grid-column:1 / 3}.ffm .go{grid-column:1 / 3}.ffm .trip .dir{margin-left:0;width:100%}.ffm .pp{left:-2px;right:-2px;width:auto}}
</style>
<?php endif; ?>
<form class="ffm" method="get" action="/flights" data-ff id="<?= e($ffId) ?>" autocomplete="off">
  <div class="trip" role="radiogroup" aria-label="Trip type">
    <label><input type="radio" name="trip" value="return"<?= $ff['trip'] !== 'oneway' ? ' checked' : '' ?>> Return</label>
    <label><input type="radio" name="trip" value="oneway"<?= $ff['trip'] === 'oneway' ? ' checked' : '' ?>> One way</label>
    <label class="dir"><input type="checkbox" name="direct" value="1"<?= $ff['direct'] ? ' checked' : '' ?>> Direct flights only</label>
  </div>
  <div class="row">
    <div class="f o"><span>From</span>
      <input type="text" name="fromName" value="<?= e($ff['fromName']) ?>" placeholder="City or airport" aria-label="Flying from" required data-ac="from">
      <input type="hidden" name="from" value="<?= e($ff['from']) ?>"><div class="sug" role="listbox"></div></div>
    <button type="button" class="swap" aria-label="Swap from and to" data-swap><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4l-3 3 3 3"/><path d="M4 7h16"/><path d="M17 20l3-3-3-3"/><path d="M20 17H4"/></svg></button>
    <div class="f t"><span>To</span>
      <input type="text" name="toName" value="<?= e($ff['toName']) ?>" placeholder="City or airport" aria-label="Flying to" required data-ac="to">
      <input type="hidden" name="to" value="<?= e($ff['to']) ?>"><div class="sug" role="listbox"></div></div>
    <label class="f d1"><span>Depart</span><input type="date" name="depart" value="<?= e($ffDepart) ?>" min="<?= e(gmdate('Y-m-d')) ?>" max="<?= e(gmdate('Y-m-d', time() + 355 * 86400)) ?>" required></label>
    <label class="f d2<?= $ff['trip'] === 'oneway' ? ' off' : '' ?>"><span>Return</span><input type="date" name="return" value="<?= e($ffReturn) ?>" min="<?= e(gmdate('Y-m-d')) ?>" max="<?= e(gmdate('Y-m-d', time() + 360 * 86400)) ?>"<?= $ff['trip'] === 'oneway' ? ' disabled' : '' ?>></label>
    <div class="f px"><span>Travellers and cabin</span>
      <button type="button" class="pax" aria-haspopup="dialog" aria-expanded="false" data-pax><?= $ffPax ?> traveller<?= $ffPax === 1 ? '' : 's' ?>, <?= e(\App\Services\Flights::CLASSES[$ff['class']][0] ?? 'Economy') ?></button>
      <div class="pp" role="dialog" aria-label="Travellers and cabin">
        <?php foreach (['adults' => ['Adults', '12 and over', 1, 9], 'children' => ['Children', '2 to 11', 0, 8], 'infants' => ['Infants', 'Under 2, on a lap', 0, 4]] as $k => [$lab, $sub, $min, $max]): ?>
          <div class="r"><div><b><?= $lab ?></b><small><?= $sub ?></small></div>
            <div class="st"><button type="button" data-step="-1" data-k="<?= $k ?>" aria-label="Fewer <?= strtolower($lab) ?>">&minus;</button><output data-o="<?= $k ?>"><?= (int) $ff[$k] ?></output><button type="button" data-step="1" data-k="<?= $k ?>" aria-label="More <?= strtolower($lab) ?>">+</button></div>
            <input type="hidden" name="<?= $k ?>" value="<?= (int) $ff[$k] ?>" data-min="<?= $min ?>" data-max="<?= $max ?>"></div>
        <?php endforeach; ?>
        <select name="class" aria-label="Cabin class"><?php foreach (\App\Services\Flights::CLASSES as $k => [$lab]): ?><option value="<?= $k ?>"<?= $ff['class'] === $k ? ' selected' : '' ?>><?= $lab ?></option><?php endforeach; ?></select>
        <button type="button" class="done" data-done>Done</button>
      </div>
    </div>
    <button class="go" type="submit">Search flights</button>
  </div>
  <?php if (!empty($formError)): ?><p class="err" role="alert"><?= e($formError) ?></p><?php endif; ?>
</form>
<?php if (!defined('FF_SCRIPTED')): define('FF_SCRIPTED', true); ?>
<script>
(function () {
  function debounce(fn, ms) { var t; return function () { var a = arguments, s = this; clearTimeout(t); t = setTimeout(function () { fn.apply(s, a); }, ms); }; }
  document.querySelectorAll('form[data-ff]').forEach(function (f) {
    // remember the last departure city on this device only
    try {
      var last = JSON.parse(localStorage.getItem('fl-from') || 'null');
      if (last && !f.from.value && last.code) { f.from.value = last.code; f.fromName.value = last.name; }
    } catch (e) {}
    f.querySelectorAll('[data-ac]').forEach(function (inp) {
      var box = inp.parentNode.querySelector('.sug'), hid = inp.parentNode.querySelector('input[type=hidden]'), items = [], hi = -1;
      function pick(p) {
        inp.value = p.name + ' (' + p.code + ')'; hid.value = p.code; box.classList.remove('on');
        if (inp.dataset.ac === 'from') { try { localStorage.setItem('fl-from', JSON.stringify({ code: p.code, name: inp.value })); } catch (e) {} }
      }
      function show() {
        box.innerHTML = '';
        items.forEach(function (p, i) {
          var b = document.createElement('button'); b.type = 'button'; b.setAttribute('role', 'option');
          if (i === hi) b.className = 'hi';
          var name = document.createElement('div'); var bb = document.createElement('b'); bb.textContent = p.name;
          var sm = document.createElement('small'); sm.textContent = (p.type === 'airport' ? 'Airport' + (p.city ? ', ' + p.city : '') : 'All airports') + ', ' + p.country;
          name.appendChild(bb); name.appendChild(sm); b.appendChild(name);
          var c = document.createElement('i'); c.textContent = p.code; b.appendChild(c);
          b.addEventListener('mousedown', function (e) { e.preventDefault(); pick(p); });
          box.appendChild(b);
        });
        box.classList.toggle('on', items.length > 0);
      }
      inp.addEventListener('input', debounce(function () {
        hid.value = '';
        var q = inp.value.trim(); if (q.length < 2) { items = []; show(); return; }
        fetch('/api/flights/places?q=' + encodeURIComponent(q)).then(function (r) { return r.json(); }).then(function (d) { items = d.places || []; hi = items.length ? 0 : -1; show(); }).catch(function () {});
      }, 180));
      inp.addEventListener('keydown', function (e) {
        if (!box.classList.contains('on')) return;
        if (e.key === 'ArrowDown') { hi = Math.min(items.length - 1, hi + 1); show(); e.preventDefault(); }
        else if (e.key === 'ArrowUp') { hi = Math.max(0, hi - 1); show(); e.preventDefault(); }
        else if (e.key === 'Enter' && hi >= 0) { pick(items[hi]); e.preventDefault(); }
        else if (e.key === 'Escape') { box.classList.remove('on'); }
      });
      inp.addEventListener('blur', function () { setTimeout(function () { box.classList.remove('on'); if (!hid.value && items[0] && inp.value.trim().length > 1) pick(items[0]); }, 120); });
    });
    var sw = f.querySelector('[data-swap]');
    if (sw) sw.addEventListener('click', function () {
      var a = [f.from.value, f.fromName.value]; f.from.value = f.to.value; f.fromName.value = f.toName.value; f.to.value = a[0]; f.toName.value = a[1];
    });
    function trip() {
      var one = f.querySelector('input[name=trip][value=oneway]').checked, r = f.querySelector('input[name=return]');
      r.disabled = one; r.parentNode.classList.toggle('off', one);
    }
    f.querySelectorAll('input[name=trip]').forEach(function (r) { r.addEventListener('change', trip); });
    var dep = f.querySelector('input[name=depart]'), ret = f.querySelector('input[name=return]');
    dep.addEventListener('change', function () {
      ret.min = dep.value;
      if (ret.value < dep.value) { var d = new Date(dep.value + 'T12:00:00'); d.setDate(d.getDate() + 7); ret.value = d.toISOString().slice(0, 10); }
    });
    var pax = f.querySelector('[data-pax]'), pp = f.querySelector('.pp');
    function paxLabel() {
      var n = ['adults', 'children', 'infants'].reduce(function (s, k) { return s + (+f[k].value); }, 0);
      pax.textContent = n + ' traveller' + (n === 1 ? '' : 's') + ', ' + f['class'].options[f['class'].selectedIndex].text;
    }
    pax.addEventListener('click', function () { var on = !pp.classList.contains('on'); pp.classList.toggle('on', on); pax.setAttribute('aria-expanded', on); });
    f.querySelector('[data-done]').addEventListener('click', function () { pp.classList.remove('on'); pax.setAttribute('aria-expanded', 'false'); pax.focus(); });
    f['class'].addEventListener('change', paxLabel);
    pp.querySelectorAll('[data-step]').forEach(function (b) {
      b.addEventListener('click', function () {
        var k = b.dataset.k, h = f[k], v = Math.max(+h.dataset.min, Math.min(+h.dataset.max, +h.value + (+b.dataset.step)));
        if (k === 'infants' && v > +f.adults.value) v = +f.adults.value;
        if (k === 'adults' && +f.infants.value > v) { f.infants.value = v; pp.querySelector('[data-o=infants]').textContent = v; }
        h.value = v; pp.querySelector('[data-o=' + k + ']').textContent = v; paxLabel();
      });
    });
    document.addEventListener('click', function (e) { if (!pp.contains(e.target) && e.target !== pax) pp.classList.remove('on'); });
    f.addEventListener('submit', function (e) {
      if (!f.from.value || !f.to.value) { e.preventDefault(); (f.from.value ? f.toName : f.fromName).focus(); }
    });
  });
})();
</script>
<?php endif; ?>
