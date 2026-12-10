<?php require APP_PATH . '/Views/partials/site-header.php'; require APP_PATH . '/Views/partials/form-styles.php'; ?>
<main class="wrap">
  <div class="formwrap">
    <h1>Sign in</h1>
    <p class="lead">Welcome back.</p>
    <form class="box" method="post" action="/signin">
      <?= \App\Core\Session::csrfField() ?>
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <?php if ($error): ?><p class="err-msg" style="margin:0 0 14px"><?= e($error) ?></p><?php endif; ?>
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
      </div>
      <p style="margin:18px 0 0"><button class="btn primary" type="submit">Sign in</button></p>
      <p class="alt"><a href="/forgot">Forgot your password?</a> · New here? <a href="/signup?next=<?= e(rawurlencode($next)) ?>">Join inoutin</a></p>
    </form>
  </div>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
