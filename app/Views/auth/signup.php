<?php require APP_PATH . '/Views/partials/site-header.php'; require APP_PATH . '/Views/partials/form-styles.php';
$f = static fn(string $k) => !empty($errors[$k]) ? ' err' : ''; ?>
<main class="wrap">
  <div class="formwrap">
    <h1>Join inoutin</h1>
    <p class="lead">Free. Write reviews of places you have been and help other travellers.</p>
    <form class="box" method="post" action="/signup" novalidate>
      <?= \App\Core\Session::csrfField() ?>
      <?= \App\Services\BotGuard::fields('signup') ?>
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="field<?= $f('name') ?>">
        <label for="name">Your name</label>
        <input type="text" id="name" name="name" value="<?= e($old['name'] ?? '') ?>" maxlength="40" autocomplete="nickname" required>
        <span class="help">Shown on your reviews. A first name or a nickname is fine.</span>
        <?php if (!empty($errors['name'])): ?><span class="err-msg"><?= e($errors['name']) ?></span><?php endif; ?>
      </div>
      <div class="field<?= $f('email') ?>">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required>
        <span class="help">Never shown publicly. We send a link to confirm it.</span>
        <?php if (!empty($errors['email'])): ?><span class="err-msg"><?= e($errors['email']) ?></span><?php endif; ?>
      </div>
      <div class="field<?= $f('password') ?>">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="10" autocomplete="new-password" required>
        <span class="help">At least 10 characters.</span>
        <?php if (!empty($errors['password'])): ?><span class="err-msg"><?= e($errors['password']) ?></span><?php endif; ?>
      </div>
      <label class="check"><input type="checkbox" name="adult" value="1"<?= !empty($_POST['adult']) ? ' checked' : '' ?>> <span>I am 18 or older.</span></label>
      <label class="check"><input type="checkbox" name="terms" value="1"<?= !empty($_POST['terms']) ? ' checked' : '' ?>> <span>I agree to the <a href="/terms" target="_blank">Terms of use</a> and have read the <a href="/privacy" target="_blank">Privacy notice</a>.</span></label>
      <?php if (!empty($errors['terms'])): ?><span class="err-msg"><?= e($errors['terms']) ?></span><?php endif; ?>
      <p style="margin:18px 0 0"><button class="btn primary" type="submit">Create account</button></p>
      <p class="alt">Already a member? <a href="/signin?next=<?= e(rawurlencode($next)) ?>">Sign in</a></p>
    </form>
  </div>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
