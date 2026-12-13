<?php require APP_PATH . '/Views/partials/form-styles.php'; ?>
<style>
body{background:var(--ink)}
.csin{min-height:100vh;display:grid;place-items:center;padding:24px}
.csin .panel{width:min(420px,100%);background:#fff;border-radius:24px;padding:30px 28px;box-shadow:0 30px 80px -30px rgba(0,0,0,.6)}
.csin .brand{display:flex;align-items:center;gap:10px;margin-bottom:18px}
.csin .brand img{height:28px}
.csin .brand small{font-weight:800;font-size:11px;letter-spacing:.09em;text-transform:uppercase;color:var(--hibiscus-dark)}
.csin h1{margin:0 0 4px;font-size:24px}
.csin .lead{margin:0 0 18px;color:var(--muted)}
</style>
<main class="csin">
  <form class="panel" method="post" action="/signin">
    <div class="brand"><img src="/assets/img/logo.svg" alt="inoutin" width="104" height="28"><small>Console</small></div>
    <h1>Sign in</h1>
    <p class="lead">For inoutin writers, editors and admins.</p>
    <?php if (!empty($flash)): ?><p class="err-msg" style="margin:0 0 14px"><?= e($flash[1]) ?></p><?php endif; ?>
    <?= \App\Core\Session::csrfField() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <?php if ($error): ?><p class="err-msg" style="margin:0 0 14px" role="alert"><?= e($error) ?></p><?php endif; ?>
    <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus></div>
    <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" autocomplete="current-password" required></div>
    <p style="margin:18px 0 0"><button class="btn primary" type="submit" style="width:100%">Sign in</button></p>
    <p class="alt" style="font-size:14px"><a href="<?= e(site_url('/forgot')) ?>">Forgot your password?</a> (reset it on inoutin.com)</p>
  </form>
</main>
