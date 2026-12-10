<?php require APP_PATH . '/Views/partials/site-header.php'; ?>
<main class="wrap">
  <?php require APP_PATH . '/Views/admin/_nav.php'; ?>
  <form method="get" action="/admin/members" style="display:flex;gap:8px;margin-bottom:16px">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by email or name" style="font:inherit;padding:10px 12px;border:1px solid var(--line);border-radius:12px;min-width:260px">
    <button class="btn ghost small" type="submit">Search</button>
  </form>
  <div style="overflow-x:auto"><table class="tbl">
    <tr><th>Name</th><th>Email</th><th>Role</th><th>Confirmed</th><th>Reviews</th><th>Joined</th><th>Last sign-in</th></tr>
    <?php foreach ($rows as $m): ?>
      <tr><td><?= e($m['display_name']) ?></td><td><?= e($m['email']) ?></td><td><?= e($m['role']) ?></td>
        <td><?= $m['email_verified_at'] ? 'Yes' : 'No' ?></td><td><?= (int) $m['reviews'] ?></td>
        <td><?= e(date('j M Y', strtotime((string) $m['created_at']))) ?></td><td><?= $m['last_login_at'] ? e(date('j M Y', strtotime((string) $m['last_login_at']))) : '' ?></td></tr>
    <?php endforeach; ?>
  </table></div>
  <p class="note">Showing up to 200. Make someone an admin on the server with: php bin/make-admin.php their@email</p>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
