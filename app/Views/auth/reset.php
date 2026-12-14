<?php $authMode = 'reset'; require __DIR__ . '/_shell.php'; ?>
      <h1>Choose a new password</h1>
      <p class="lead">You will be signed in with it straight away.</p>
      <form method="post" action="/reset">
        <?= \App\Core\Session::csrfField() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="field<?= $error ? ' err' : '' ?>">
          <label for="password">New password</label>
          <div class="inp has-eye"><?= $icon['lock'] ?><input type="password" id="password" name="password" minlength="10" autocomplete="new-password" required autofocus data-meter="pw" aria-describedby="pw-t"><button type="button" class="eye" aria-pressed="false" aria-label="Show password">Show</button></div>
          <div class="meter" id="pw" data-s="0" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
          <span class="help" id="pw-t" aria-live="polite">At least 10 characters.</span>
          <?php if ($error): ?><span class="err-msg" role="alert"><?= e($error) ?></span><?php endif; ?>
        </div>
        <button class="btn primary" type="submit">Save password</button>
      </form>
<?php $authEnd(); ?>
