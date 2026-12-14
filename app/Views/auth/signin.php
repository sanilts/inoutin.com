<?php $authMode = 'signin'; require __DIR__ . '/_shell.php'; ?>
      <h1>Welcome back</h1>
      <p class="lead">Sign in to see your trips and reviews.</p>
      <form method="post" action="/signin">
        <?= \App\Core\Session::csrfField() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <?php if ($error): ?><p class="auth-alert" role="alert"><?= e($error) ?></p><?php endif; ?>
        <div class="field">
          <label for="email">Email</label>
          <div class="inp"><?= $icon['mail'] ?><input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" placeholder="you@example.com" required autofocus></div>
        </div>
        <div class="field">
          <label for="password">Password <a href="/forgot">Forgot password?</a></label>
          <div class="inp has-eye"><?= $icon['lock'] ?><input type="password" id="password" name="password" autocomplete="current-password" required><button type="button" class="eye" aria-pressed="false" aria-label="Show password">Show</button></div>
        </div>
        <button class="btn primary" type="submit">Sign in</button>
      </form>
      <p class="or">New to inoutin?</p>
      <a class="btn ghost" href="/signup?next=<?= e(rawurlencode($next)) ?>">Create a free account</a>
<?php $authEnd(); ?>
