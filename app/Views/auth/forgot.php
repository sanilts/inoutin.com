<?php $authMode = 'forgot'; require __DIR__ . '/_shell.php'; ?>
      <h1>Reset your password</h1>
      <?php if ($sent): ?>
        <p class="auth-alert auth-ok" role="status">If there is an inoutin account for that email, a reset link is on its way. It works for one hour. Check your spam folder if it does not arrive in a few minutes.</p>
      <?php else: ?>
        <p class="lead">Enter the email you joined with and we will send you a link.</p>
        <form method="post" action="/forgot">
          <?= \App\Core\Session::csrfField() ?>
          <?= \App\Services\BotGuard::fields('forgot') ?>
          <div class="field"><label for="email">Email</label><div class="inp"><?= $icon['mail'] ?><input type="email" id="email" name="email" autocomplete="email" placeholder="you@example.com" required autofocus></div></div>
          <button class="btn primary" type="submit">Send reset link</button>
        </form>
      <?php endif; ?>
      <p class="or">Remembered it?</p>
      <a class="btn ghost" href="/signin">Back to sign in</a>
<?php $authEnd(); ?>
