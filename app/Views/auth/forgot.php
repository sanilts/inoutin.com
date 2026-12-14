<?php require APP_PATH . '/Views/partials/site-header.php'; require APP_PATH . '/Views/partials/form-styles.php'; ?>
<main class="wrap">
  <div class="formwrap">
    <h1>Reset your password</h1>
    <?php if ($sent): ?>
      <div class="box"><p style="margin:0">If there is an inoutin account for that email, a reset link is on its way. It works for one hour. Check your spam folder if it does not arrive in a few minutes.</p></div>
    <?php else: ?>
      <p class="lead">Enter the email you joined with and we will send you a link.</p>
      <form class="box" method="post" action="/forgot">
        <?= \App\Core\Session::csrfField() ?>
        <?= \App\Services\BotGuard::fields('forgot') ?>
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" autocomplete="email" required autofocus></div>
        <button class="btn primary" type="submit">Send reset link</button>
      </form>
    <?php endif; ?>
    <p class="alt"><a href="/signin">Back to sign in</a></p>
  </div>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
