<?php $heading = 'Integrations'; require APP_PATH . '/Views/console/_top.php';
use App\Services\Settings;
$csrf = \App\Core\Session::csrfField();
$me = \App\Core\Auth::user(); ?>
<?php
// tab status: groups with keys show whether they are all saved
$tabState = [];
foreach (Settings::GROUPS as $g => [, , $fs]) {
    $secrets = array_keys(array_filter($fs, static fn($f) => $f[1] === 'secret'));
    if (!$secrets) { $tabState[$g] = ''; continue; }
    $set = count(array_filter($secrets, static fn($k) => Settings::isSet($k)));
    $tabState[$g] = $set === count($secrets) ? 'on' : ($set ? 'part' : 'off');
}
$tabState['images'] = \App\Services\BlogImage::ready() ? 'on' : 'off'; // the AI key counts when the AI provider is Gemini
$stateText = ['on' => 'Connected', 'part' => 'Partly set up', 'off' => 'Not set up'];
?>
<style>
.stabs{display:grid;grid-template-columns:230px minmax(0,1fr);gap:26px;align-items:start}
.stab-list{position:sticky;top:18px;display:flex;flex-direction:column;gap:2px;background:#fff;border:1px solid var(--line);border-radius:16px;padding:8px}
.stab{display:flex;align-items:center;gap:10px;width:100%;text-align:left;border:0;background:none;font:inherit;font-size:14px;font-weight:600;color:var(--ink);padding:10px 12px;border-radius:10px;cursor:pointer;text-decoration:none}
.stab:hover{background:#F6F6FA}
.stab[aria-selected=true]{background:#FFE9F0;color:#B3134A}
.stab:focus-visible{outline:2px solid #E0245E;outline-offset:1px}
.stab .dot{margin-left:auto;width:9px;height:9px;border-radius:50%;flex:none;background:#C9CBD8}
.stab .dot.on{background:#1F9D57}.stab .dot.part{background:#E8A317}
.stab-panel .box{margin-top:0}
.stab-panel .box + .box{margin-top:14px}
.stab-panel h2{margin-top:0}
.stab-status{display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:600;color:var(--muted);margin:0 0 14px}
.stab-status .dot{width:9px;height:9px;border-radius:50%;background:#C9CBD8}
.stab-status .dot.on{background:#1F9D57}.stab-status .dot.part{background:#E8A317}
.stabs-on .stab-panel:not(.on){display:none}
.stab-list-wrap .lead{margin:0 0 18px}
@media (max-width:900px){
  .stabs{grid-template-columns:minmax(0,1fr);gap:16px}
  .stab-list{position:static;flex-direction:row;flex-wrap:wrap;gap:6px;background:none;border:0;padding:0}
  .stab{width:auto;border:1px solid var(--line);background:#fff;border-radius:999px;padding:8px 14px;font-size:13px}
  .stab .dot{margin-left:0}
  .stab[aria-selected=true]{background:var(--ink);color:#fff;border-color:var(--ink)}
}
</style>
<div class="cwrap">
  <p class="lead" style="margin:0 0 18px;color:var(--muted);max-width:760px">Saved here, not in files on the server. Passwords and API keys are stored encrypted and are never shown again after saving.</p>
  <div class="stabs" id="stabs">
    <div class="stab-list" role="tablist" aria-label="Integrations" aria-orientation="vertical">
      <?php foreach (Settings::GROUPS as $group => [$gTitle]): $st = $tabState[$group]; ?>
        <a class="stab" role="tab" id="t-<?= e($group) ?>" href="#<?= e($group) ?>" aria-controls="p-<?= e($group) ?>" aria-selected="false" tabindex="-1" data-tab="<?= e($group) ?>"><?= e($gTitle) ?><?php if ($st !== ''): ?><span class="dot <?= $st ?>" title="<?= e($stateText[$st]) ?>"></span><span class="sr-only"> (<?= e($stateText[$st]) ?>)</span><?php endif; ?></a>
      <?php endforeach; ?>
    </div>
    <div class="formwrap wide" style="margin:0;max-width:760px;width:100%">
    <?php foreach (Settings::GROUPS as $group => [$gTitle, $gIntro, $fields]): $st = $tabState[$group]; ?>
     <section class="stab-panel" id="p-<?= e($group) ?>" role="tabpanel" aria-labelledby="t-<?= e($group) ?>" data-panel="<?= e($group) ?>">
      <form class="box" id="f-<?= e($group) ?>" method="post" action="<?= cb() ?>/settings/<?= e($group) ?>" autocomplete="off"><?= $csrf ?>
        <h2><?= e($gTitle) ?></h2>
        <?php if ($st !== ''): ?><p class="stab-status"><span class="dot <?= $st ?>"></span><?= e($stateText[$st]) ?></p><?php endif; ?>
        <p class="note" style="margin:-6px 0 16px"><?= e($gIntro) ?></p>
        <?php foreach ($fields as $key => $fd): [$label, $type, $help] = $fd; $only = $fd[4] ?? ''; $val = (string) Settings::get($key); ?>
          <div class="field"<?= $only !== '' ? ' data-only="' . e($only) . '"' : '' ?>>
            <label for="<?= e($key) ?>"><?= e($label) ?></label>
            <?php if ($type === 'secret'): $saved = $val !== ''; $mask = $saved ? Settings::mask($val) : ''; ?>
              <input type="<?= $saved ? 'text' : 'password' ?>" class="secret" id="<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($mask) ?>" data-mask="<?= e($mask) ?>" placeholder="<?= $saved ? '' : 'Not set' ?>" autocomplete="off" spellcheck="false">
              <?php if ($saved): ?><label class="check" style="margin-top:6px;font-weight:500"><input type="checkbox" name="<?= e($key) ?>__clear" value="1"> <span>Remove the saved value</span></label><?php endif; ?>
            <?php elseif (str_starts_with($type, 'select:')): ?>
              <select id="<?= e($key) ?>" name="<?= e($key) ?>"><?php foreach (explode('|', substr($type, 7)) as $o): [$ov, $ol] = explode('=', $o, 2); ?><option value="<?= e($ov) ?>"<?= $val === $ov ? ' selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?></select>
            <?php elseif ($type === 'textarea'): ?>
              <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" style="min-height:90px"><?= e($val) ?></textarea>
            <?php else: ?>
              <input type="<?= $type === 'number' ? 'number' : ($type === 'email' ? 'email' : 'text') ?>" id="<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($val) ?>">
            <?php endif; ?>
            <?php if ($help): ?><span class="help"><?= e($help) ?></span><?php endif; ?>
          </div>
        <?php endforeach; ?>
        <button class="btn primary small" type="submit">Save</button>
      </form>
      <?php if ($group === 'mail'): ?>
        <script>
        (function () {
          var form = document.getElementById("f-mail"), pick = document.getElementById('mail_driver');
          function show() {
            form.querySelectorAll('[data-only]').forEach(function (f) {
              f.hidden = f.getAttribute('data-only').split(',').indexOf(pick.value) < 0;
            });
          }
          pick.addEventListener('change', show); show();
        })();
        </script>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-mail" ><?= $csrf ?>
          <div class="field"><label for="to">Send a test email to</label><input type="email" id="to" name="to" value="<?= e($me['email'] ?? '') ?>"></div>
          <button class="btn ghost small" type="submit">Send test email</button>
        </form>
      <?php elseif ($group === 'maps'): ?>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-routes" ><?= $csrf ?>
          <p class="note" style="margin:0 0 12px">Asks Google for the drive from MG Road to Electronic City, Bengaluru, leaving now (one request, within the free monthly allowance).</p>
          <button class="btn ghost small" type="submit">Test traffic key</button>
        </form>
      <?php elseif ($group === 'viator'): ?>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-viator" ><?= $csrf ?>
          <p class="note" style="margin:0 0 12px">Asks Viator for three tours in Las Vegas with the saved key. After the first good test, run <code>php bin/viator-sync.php</code> on the server once to match Viator's destinations to ours (cron then refreshes it weekly).</p>
          <button class="btn ghost small" type="submit">Test Viator key</button>
        </form>
      <?php elseif ($group === 'bouncebell'): ?>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-bouncebell" ><?= $csrf ?>
          <div class="field"><label for="bbtest">Test with an email address</label><input type="email" id="bbtest" name="email" placeholder="you@example.com" required></div>
          <p class="note" style="margin:0 0 12px">Checks this one address with the saved key (one credit, free if unknown) and says whether sign-up would accept it.</p>
          <button class="btn ghost small" type="submit">Test BounceBell</button>
        </form>
      <?php elseif ($group === 'ipzentra'): ?>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-ipzentra" ><?= $csrf ?>
          <p class="note" style="margin:0 0 12px">Looks up 8.8.8.8 with the saved key (one lookup).</p>
          <button class="btn ghost small" type="submit">Test IPzentra key</button>
        </form>
      <?php elseif ($group === 'searchconsole'): ?>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-search-console" ><?= $csrf ?>
          <p class="note" style="margin:0 0 12px">Checks the key with Google and that it can see the property.</p>
          <button class="btn ghost small" type="submit">Test Search Console</button>
        </form>
      <?php elseif ($group === 'flights'): ?>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-flights" ><?= $csrf ?>
          <p class="note" style="margin:0 0 12px">Asks the Aviasales Data API for Delhi to Mumbai fares next month with the saved Travelpayouts token. Before the first use, run <code>php bin/import-flight-places.php</code> on the server once to load cities, airports and airlines.</p>
          <button class="btn ghost small" type="submit">Test flight prices</button>
        </form>
      <?php elseif ($group === 'ai'): ?>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-ai" ><?= $csrf ?>
          <p class="note" style="margin:0 0 12px">Sends one tiny request with the saved settings (costs a fraction of a cent).</p>
          <button class="btn ghost small" type="submit">Test AI connection</button>
        </form>
      <?php endif; ?>
     </section>
    <?php endforeach; ?>
    </div>
  </div>
</div>
<script>
// tabs: the address (#searchconsole) picks the tab, so saving and test buttons come back to the same one
(function () {
  var wrap = document.getElementById('stabs'), tabs = [].slice.call(wrap.querySelectorAll('.stab'));
  var names = tabs.map(function (t) { return t.getAttribute('data-tab'); });
  wrap.classList.add('stabs-on');
  function show(name, focus) {
    if (names.indexOf(name) < 0) name = names[0];
    tabs.forEach(function (t) {
      var on = t.getAttribute('data-tab') === name;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.tabIndex = on ? 0 : -1;
      if (on && focus) t.focus();
    });
    wrap.querySelectorAll('.stab-panel').forEach(function (p) { p.classList.toggle('on', p.getAttribute('data-panel') === name); });
  }
  function fromHash() { show(location.hash.slice(1)); }
  tabs.forEach(function (t, i) {
    t.addEventListener('click', function (ev) {
      ev.preventDefault();
      history.replaceState(null, '', '#' + t.getAttribute('data-tab'));
      show(t.getAttribute('data-tab'));
    });
    t.addEventListener('keydown', function (ev) {
      var k = ev.key, j = null;
      if (k === 'ArrowDown' || k === 'ArrowRight') j = (i + 1) % tabs.length;
      else if (k === 'ArrowUp' || k === 'ArrowLeft') j = (i - 1 + tabs.length) % tabs.length;
      else if (k === 'Home') j = 0; else if (k === 'End') j = tabs.length - 1;
      if (j === null) return;
      ev.preventDefault();
      history.replaceState(null, '', '#' + names[j]);
      show(names[j], true);
    });
  });
  window.addEventListener('hashchange', fromHash);
  fromHash();
})();
</script>
<script>
// saved keys show their first four characters; focusing the box clears it so a new key can be typed
document.querySelectorAll('input.secret[data-mask]').forEach(function (i) {
  var mask = i.getAttribute('data-mask');
  if (!mask) return;
  i.addEventListener('focus', function () { if (i.value === mask) { i.value = ''; i.type = 'password'; i.placeholder = 'Type a new value, or leave empty to keep ' + mask; } });
  i.addEventListener('blur', function () { if (i.value === '') { i.type = 'text'; i.value = mask; } });
});
</script>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
