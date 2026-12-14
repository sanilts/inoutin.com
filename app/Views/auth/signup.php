<?php $authMode = 'signup'; require __DIR__ . '/_shell.php';
$f = static fn(string $k) => !empty($errors[$k]) ? ' err' : ''; ?>
      <h1>Join inoutin</h1>
      <p class="lead">Free. Save your trips and review places you have been.</p>
      <form method="post" action="/signup" novalidate>
        <?= \App\Core\Session::csrfField() ?>
        <?= \App\Services\BotGuard::fields('signup') ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="field<?= $f('name') ?>">
          <label for="name">Your name</label>
          <div class="inp"><?= $icon['user'] ?><input type="text" id="name" name="name" value="<?= e($old['name'] ?? '') ?>" maxlength="40" autocomplete="nickname" placeholder="For example Priya S" required aria-describedby="name-h"></div>
          <span class="help" id="name-h">Shown on your reviews. A first name or a nickname is fine.</span>
          <?php if (!empty($errors['name'])): ?><span class="err-msg" role="alert"><?= e($errors['name']) ?></span><?php endif; ?>
        </div>
        <div class="field<?= $f('email') ?>">
          <label for="email">Email</label>
          <div class="inp"><?= $icon['mail'] ?><input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" placeholder="you@example.com" required aria-describedby="email-h"></div>
          <span class="help" id="email-h">Never shown publicly. We send a link to confirm it.</span>
          <?php if (!empty($errors['email'])): ?><span class="err-msg" role="alert"><?= e($errors['email']) ?></span><?php endif; ?>
        </div>
        <div class="field<?= $f('password') ?>">
          <label for="password">Password</label>
          <div class="inp has-eye"><?= $icon['lock'] ?><input type="password" id="password" name="password" minlength="10" autocomplete="new-password" required data-meter="pw" aria-describedby="pw-t"><button type="button" class="eye" aria-pressed="false" aria-label="Show password">Show</button></div>
          <div class="meter" id="pw" data-s="0" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
          <span class="help" id="pw-t" aria-live="polite">At least 10 characters.</span>
          <?php if (!empty($errors['password'])): ?><span class="err-msg" role="alert"><?= e($errors['password']) ?></span><?php endif; ?>
        </div>
        <div class="checks">
          <label class="check"><input type="checkbox" name="adult" value="1"<?= !empty($_POST['adult']) ? ' checked' : '' ?>> <span>I am 18 or older.</span></label>
          <label class="check"><input type="checkbox" name="terms" value="1"<?= !empty($_POST['terms']) ? ' checked' : '' ?>> <span>I agree to the <a href="/terms" target="_blank">Terms of use</a> and have read the <a href="/privacy" target="_blank">Privacy notice</a>.</span></label>
        </div>
        <?php if (!empty($errors['terms'])): ?><span class="err-msg" role="alert"><?= e($errors['terms']) ?></span><?php endif; ?>
        <button class="btn primary" type="submit" style="margin-top:14px">Create account</button>
      </form>
      <p class="or">Already a member?</p>
      <a class="btn ghost" href="/signin?next=<?= e(rawurlencode($next)) ?>">Sign in</a>
<?php $authEnd(); ?>
