<?php require APP_PATH . '/Views/partials/site-header.php'; require APP_PATH . '/Views/partials/form-styles.php'; ?>
<main class="wrap">
  <div class="formwrap">
    <h1>Choose a new password</h1>
    <form class="box" method="post" action="/reset">
      <?= \App\Core\Session::csrfField() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="field<?= $error ? ' err' : '' ?>">
        <label for="password">New password</label>
        <input type="password" id="password" name="password" minlength="10" autocomplete="new-password" required autofocus>
        <span class="help">At least 10 characters.</span>
        <?php if ($error): ?><span class="err-msg"><?= e($error) ?></span><?php endif; ?>
      </div>
      <button class="btn primary" type="submit">Save password</button>
    </form>
  </div>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
