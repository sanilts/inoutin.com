<?php
/**
 * Travelpayouts script (verification and Drive). Set at /admin/settings.
 *  verify  : the code exactly as Travelpayouts gives it, on every page (only while they confirm the site)
 *  consent : loaded only after the visitor accepts in the banner (choice kept in this browser's localStorage)
 */
$tpId = (int) \App\Services\Settings::get('tp_project_id', '');
$tpMode = (string) \App\Services\Settings::get('tp_mode', 'off');
if ($tpId > 0 && in_array($tpMode, ['verify', 'consent'], true)):
  $tpSrc = 'https://emrldco.com/' . base64_encode((string) $tpId) . '.js?t=' . $tpId;
  if ($tpMode === 'verify'): ?>
<script nowprocket data-noptimize="1" data-cfasync="false" data-wpfc-render="false" seraph-accel-crit="1" data-no-defer="1" data-cmp-ab="2">
  (function () {
      var script = document.createElement("script");
      script.async = 1;
      script.setAttribute("data-cmp-ab","2");
      script.src = <?= json_encode($tpSrc, JSON_UNESCAPED_SLASHES) ?>;
      document.head.appendChild(script);
  })();
</script>
<?php else: ?>
<style>
.cc{position:fixed;left:16px;right:16px;bottom:16px;z-index:60;max-width:560px;margin:0 auto;background:#fff;border:1px solid var(--line,#E6E7EE);border-radius:18px;box-shadow:0 12px 40px rgba(14,16,36,.18);padding:18px 18px 16px;font-size:14.5px;line-height:1.5;color:var(--ink,#0E1024)}
.cc[hidden]{display:none}
.cc.top{top:12px;bottom:auto}
.cc p{margin:0 0 12px}
.cc .b{display:flex;gap:10px;flex-wrap:wrap}
.cc button{flex:1 1 140px;min-height:46px;border-radius:12px;font:inherit;font-weight:800;cursor:pointer;border:2px solid var(--ink,#0E1024);background:#fff;color:var(--ink,#0E1024)}
.cc button.y{background:var(--ink,#0E1024);color:#fff}
</style>
<div class="cc<?= str_starts_with((string) ($_SERVER['REQUEST_URI'] ?? ''), '/plan') ? ' top' : '' ?>" id="cc" role="dialog" aria-live="polite" aria-label="Cookie choice" hidden>
  <p><strong>Partner cookies.</strong> May our travel partner network, Travelpayouts, load a script that sets cookies to credit bookings you make through our links and may show you travel offers? inoutin works the same either way. <a href="/privacy#cookies">Details</a></p>
  <div class="b"><button type="button" class="y" data-cc="accept">Accept</button><button type="button" data-cc="reject">Reject</button></div>
</div>
<script>
(function () {
  var KEY = 'inoutin.consent.v1', box = document.getElementById('cc');
  function get() { try { return JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { return null; } }
  function set(v) { try { localStorage.setItem(KEY, JSON.stringify({ partners: v, at: new Date().toISOString() })); } catch (e) {} }
  function load() {
    if (window.__tpLoaded) return; window.__tpLoaded = true;
    var s = document.createElement('script'); s.async = 1; s.setAttribute('data-cmp-ab', '2');
    s.src = <?= json_encode($tpSrc, JSON_UNESCAPED_SLASHES) ?>; document.head.appendChild(s);
  }
  var c = get();
  if (c && c.partners === true) load();
  else if (!c) box.hidden = false;
  box.addEventListener('click', function (e) {
    var v = e.target.getAttribute('data-cc'); if (!v) return;
    set(v === 'accept'); box.hidden = true; if (v === 'accept') load();
  });
  window.inoutinCookieSettings = function () { box.hidden = false; box.querySelector('button').focus(); return false; };
})();
</script>
<?php endif; endif; ?>
