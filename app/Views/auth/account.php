<?php require APP_PATH . '/Views/partials/site-header.php'; require APP_PATH . '/Views/partials/form-styles.php';
$csrf = \App\Core\Session::csrfField(); ?>
<main class="wrap">
  <div class="formwrap wide">
    <h1>Hi, <?= e($user['display_name']) ?></h1>
    <p class="lead"><?= e($user['email']) ?> · member since <?= e(date('F Y', strtotime((string) $user['created_at']))) ?></p>

    <?php if (!$user['email_verified_at']): ?>
      <div class="box" style="border-color:#F5D58A;background:#FFFBEF">
        <h2>Please confirm your email</h2>
        <p style="margin:0 0 14px">We sent a link to <?= e($user['email']) ?>. You need to confirm it before you can write reviews.</p>
        <form method="post" action="/account/resend"><?= $csrf ?><button class="btn ghost small" type="submit">Send a new link</button></form>
      </div>
    <?php endif; ?>

    <div class="box" id="trips">
      <h2>My trips</h2>
      <?php if (empty($trips)): ?>
        <p class="note" style="margin:0">No trips kept yet. <a href="/plan">Build a trip</a> and press "Keep in My trips".</p>
      <?php else: foreach ($trips as $t): ?>
        <div style="border-top:1px solid var(--line);padding:12px 0;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center">
          <a href="/trip/<?= e($t['token']) ?>" style="font-weight:800"><?= e($t['title']) ?></a>
          <span class="note">Changed <?= e(date('j M Y', strtotime((string) $t['updated_at'] . ' UTC'))) ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <div class="box">
      <h2>Your reviews</h2>
      <?php if (!$reviews): ?>
        <p class="note" style="margin:0">You have not written any reviews yet. Find a place you have been in <a href="/destinations">Destinations</a> and press "Write a review".</p>
      <?php else: foreach ($reviews as $r): $href = $r['subject_slug'] ? "/things-to-do/{$r['country_slug']}/{$r['subject_slug']}" : null; ?>
        <div style="border-top:1px solid var(--line);padding:14px 0">
          <p style="margin:0 0 4px"><strong><?= $href ? '<a href="' . e($href) . '">' . e($r['subject_name']) . '</a>' : 'A place no longer listed' ?></strong>
            <span class="pill <?= e($r['status']) ?>"><?= e(['published' => 'Live', 'pending' => 'Waiting for a check', 'rejected' => 'Not published', 'removed' => 'Removed'][$r['status']] ?? $r['status']) ?></span></p>
          <p style="margin:0" class="note"><?php $value = (int) $r['rating']; require APP_PATH . '/Views/partials/stars.php'; ?> <?= e($r['title']) ?></p>
          <?php if ($r['status_reason']): ?><p class="note" style="margin:6px 0 0">Reason: <?= e($r['status_reason']) ?></p><?php endif; ?>
          <?php if ($href): ?><p style="margin:8px 0 0"><a class="btn ghost small" href="<?= e($href) ?>/review">Edit</a></p><?php endif; ?>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <div class="box">
      <h2>Your name</h2>
      <form method="post" action="/account/name"><?= $csrf ?>
        <div class="field"><label for="name">Shown on your reviews</label><input type="text" id="name" name="name" value="<?= e($user['display_name']) ?>" maxlength="40" required></div>
        <button class="btn ghost small" type="submit">Save name</button>
      </form>
    </div>

    <div class="box">
      <h2>Password</h2>
      <form method="post" action="/account/password"><?= $csrf ?>
        <div class="field"><label for="cur">Current password</label><input type="password" id="cur" name="password" autocomplete="current-password" required></div>
        <div class="field"><label for="newp">New password</label><input type="password" id="newp" name="new_password" minlength="10" autocomplete="new-password" required><span class="help">At least 10 characters.</span></div>
        <button class="btn ghost small" type="submit">Change password</button>
      </form>
    </div>

    <div class="box">
      <h2>Your data</h2>
      <p class="note" style="margin:0 0 14px">Download everything we hold about you, or delete your account. Deleting removes your account and all your reviews straight away and cannot be undone. See the <a href="/privacy">Privacy notice</a>.</p>
      <p style="margin:0 0 16px"><a class="btn ghost small" href="/account/export">Download my data</a></p>
      <details>
        <summary style="cursor:pointer;font-weight:700;color:#B42318">Delete my account</summary>
        <form method="post" action="/account/delete" style="margin-top:12px"><?= $csrf ?>
          <div class="field"><label for="delp">Type your password to confirm</label><input type="password" id="delp" name="password" autocomplete="current-password" required></div>
          <button class="btn danger small" type="submit">Delete my account and reviews</button>
        </form>
      </details>
    </div>

    <form method="post" action="/signout"><?= $csrf ?><button class="btn ghost" type="submit">Sign out</button></form>
  </div>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
