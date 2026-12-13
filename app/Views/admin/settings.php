<?php $heading = 'Integrations'; require APP_PATH . '/Views/console/_top.php';
use App\Services\Settings;
$csrf = \App\Core\Session::csrfField();
$me = \App\Core\Auth::user(); ?>
<div class="cwrap">
  <div class="formwrap wide" style="margin-top:0">
        <p class="lead">Saved here, not in files on the server. Passwords and API keys are stored encrypted and are never shown again after saving.</p>
    <?php foreach (Settings::GROUPS as $group => [$gTitle, $gIntro, $fields]): ?>
      <form class="box" id="<?= e($group) ?>" method="post" action="<?= cb() ?>/settings/<?= e($group) ?>" autocomplete="off"><?= $csrf ?>
        <h2><?= e($gTitle) ?></h2>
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
          var form = document.getElementById('mail'), pick = document.getElementById('mail_driver');
          function show() {
            form.querySelectorAll('[data-only]').forEach(function (f) {
              f.hidden = f.getAttribute('data-only').split(',').indexOf(pick.value) < 0;
            });
          }
          pick.addEventListener('change', show); show();
        })();
        </script>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-mail" style="margin-top:-10px"><?= $csrf ?>
          <div class="field"><label for="to">Send a test email to</label><input type="email" id="to" name="to" value="<?= e($me['email'] ?? '') ?>"></div>
          <button class="btn ghost small" type="submit">Send test email</button>
        </form>
      <?php elseif ($group === 'maps'): ?>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-routes" style="margin-top:-10px"><?= $csrf ?>
          <p class="note" style="margin:0 0 12px">Asks Google for the drive from MG Road to Electronic City, Bengaluru, leaving now (one request, within the free monthly allowance).</p>
          <button class="btn ghost small" type="submit">Test traffic key</button>
        </form>
      <?php elseif ($group === 'viator'): ?>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-viator" style="margin-top:-10px"><?= $csrf ?>
          <p class="note" style="margin:0 0 12px">Asks Viator for three tours in Las Vegas with the saved key. After the first good test, run <code>php bin/viator-sync.php</code> on the server once to match Viator's destinations to ours (cron then refreshes it weekly).</p>
          <button class="btn ghost small" type="submit">Test Viator key</button>
        </form>
      <?php elseif ($group === 'ipzentra'): ?>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-ipzentra" style="margin-top:-10px"><?= $csrf ?>
          <p class="note" style="margin:0 0 12px">Looks up 8.8.8.8 with the saved key (one lookup).</p>
          <button class="btn ghost small" type="submit">Test IPzentra key</button>
        </form>
      <?php elseif ($group === 'searchconsole'): ?>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-search-console" style="margin-top:-10px"><?= $csrf ?>
          <p class="note" style="margin:0 0 12px">Checks the key with Google and that it can see the property.</p>
          <button class="btn ghost small" type="submit">Test Search Console</button>
        </form>
      <?php elseif ($group === 'ai'): ?>
        <form class="box" method="post" action="<?= cb() ?>/settings/test-ai" style="margin-top:-10px"><?= $csrf ?>
          <p class="note" style="margin:0 0 12px">Sends one tiny request with the saved settings (costs a fraction of a cent).</p>
          <button class="btn ghost small" type="submit">Test AI connection</button>
        </form>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</div>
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
