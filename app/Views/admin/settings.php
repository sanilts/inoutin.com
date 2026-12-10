<?php require APP_PATH . '/Views/partials/site-header.php';
use App\Services\Settings;
$csrf = \App\Core\Session::csrfField();
$me = \App\Core\Auth::user(); ?>
<main class="wrap">
  <?php require APP_PATH . '/Views/admin/_nav.php'; ?>
  <div class="formwrap wide" style="margin-top:0">
    <h1>Integrations</h1>
    <p class="lead">Saved here, not in files on the server. Passwords and API keys are stored encrypted and are never shown again after saving.</p>
    <?php foreach (Settings::GROUPS as $group => [$gTitle, $gIntro, $fields]): ?>
      <form class="box" id="<?= e($group) ?>" method="post" action="/admin/settings/<?= e($group) ?>" autocomplete="off"><?= $csrf ?>
        <h2><?= e($gTitle) ?></h2>
        <p class="note" style="margin:-6px 0 16px"><?= e($gIntro) ?></p>
        <?php foreach ($fields as $key => [$label, $type, $help]): $val = (string) Settings::get($key); ?>
          <div class="field">
            <label for="<?= e($key) ?>"><?= e($label) ?></label>
            <?php if ($type === 'secret'): $saved = $val !== ''; ?>
              <input type="password" id="<?= e($key) ?>" name="<?= e($key) ?>" value="" placeholder="<?= $saved ? 'Saved (ending ' . e(substr($val, -4)) . '). Type to replace.' : 'Not set' ?>" autocomplete="new-password">
              <?php if ($saved): ?><label class="check" style="margin-top:6px;font-weight:500"><input type="checkbox" name="<?= e($key) ?>__clear" value="1"> Remove the saved value</label><?php endif; ?>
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
        <form class="box" method="post" action="/admin/settings/test-mail" style="margin-top:-10px"><?= $csrf ?>
          <div class="field"><label for="to">Send a test email to</label><input type="email" id="to" name="to" value="<?= e($me['email'] ?? '') ?>"></div>
          <button class="btn ghost small" type="submit">Send test email</button>
        </form>
      <?php elseif ($group === 'ai'): ?>
        <form class="box" method="post" action="/admin/settings/test-ai" style="margin-top:-10px"><?= $csrf ?>
          <p class="note" style="margin:0 0 12px">Sends one tiny request with the saved settings (costs a fraction of a cent).</p>
          <button class="btn ghost small" type="submit">Test AI connection</button>
        </form>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
