<?php $heading = 'Members and roles'; require APP_PATH . '/Views/console/_top.php';
use App\Core\Gate;
$csrf = \App\Core\Session::csrfField(); ?>
<div class="card">
  <h2>Roles</h2>
  <p style="margin:0" class="muted"><b>Writer</b>: writes blog posts and sends them for review. <b>Editor</b>: publishes and edits any post, manages categories and tags, moderates comments and reviews, sees the reports. <b>Admin</b>: everything, including integrations, partners and roles. Members have no console access.</p>
</div>
<?php if ($spam): ?>
  <div class="card" style="border-color:#F5C2D3;background:#FFF6F9">
    <h2 style="margin-bottom:6px"><?= count($spam) ?> sign-up<?= count($spam) === 1 ? '' : 's' ?> look<?= count($spam) === 1 ? 's' : '' ?> like bots</h2>
    <p class="muted" style="margin:0 0 12px">Never confirmed, nothing written or saved, and a machine-made name or a Gmail address full of dots. New sign-ups like these are now stopped at the form; unconfirmed accounts with no activity are also removed automatically after 14 days.</p>
    <div style="display:flex;flex-wrap:wrap;gap:8px">
      <?php if (!$showSpam): ?><a class="btn ghost small" href="<?= cb() ?>/members?show=spam">Show them</a><?php else: ?><a class="btn ghost small" href="<?= cb() ?>/members">Show all members</a><?php endif; ?>
      <form method="post" action="<?= cb() ?>/members/spam" onsubmit="return confirm('Delete <?= count($spam) ?> spam sign-ups? This cannot be undone.')"><?= $csrf ?><button class="btn primary small" type="submit">Delete <?= count($spam) ?> spam sign-up<?= count($spam) === 1 ? '' : 's' ?></button></form>
    </div>
  </div>
<?php endif; ?>
<form method="get" action="<?= cb() ?>/members" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by email or name" style="font:inherit;padding:10px 12px;border:1px solid var(--line);border-radius:12px;min-width:min(260px,100%);background:#fff">
  <button class="btn ghost small" type="submit">Search</button>
</form>
<div class="card" style="overflow-x:auto;padding:8px 12px"><table class="tbl">
  <tr><th>Name</th><th>Email</th><th>Role</th><th>Confirmed</th><th class="num">Reviews</th><th>Joined</th><th>Last sign-in</th></tr>
  <?php foreach ($rows as $m): ?>
    <tr><td><?= e($m['display_name']) ?><?php if (isset($m['why'])): ?> <span class="muted" style="font-size:12.5px">(<?= e($m['why']) ?>)</span><?php endif; ?></td><td><?= e($m['email']) ?></td>
      <td><form method="post" action="<?= cb() ?>/members/<?= (int) $m['id'] ?>/role" style="display:flex;gap:6px;align-items:center"><?= $csrf ?><input type="hidden" name="q" value="<?= e($q) ?>">
        <label class="sr-only" for="role-<?= (int) $m['id'] ?>">Role for <?= e($m['display_name']) ?></label>
        <select id="role-<?= (int) $m['id'] ?>" name="role" onchange="this.form.submit()" style="font:inherit;font-size:13.5px;padding:5px 8px;border:1px solid var(--line);border-radius:9px;background:#fff">
          <?php foreach (Gate::ROLES as $k => $label): ?><option value="<?= e($k) ?>"<?= $m['role'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select><noscript><button class="btn ghost small" type="submit">Save</button></noscript></form></td>
      <td><?= $m['email_verified_at'] ? 'Yes' : 'No' ?></td><td class="num"><?= (int) $m['reviews'] ?></td>
      <td><?= e(date('j M Y', strtotime((string) $m['created_at']))) ?></td><td><?= $m['last_login_at'] ? e(date('j M Y', strtotime((string) $m['last_login_at']))) : '' ?></td></tr>
  <?php endforeach; ?>
</table></div>
<p class="muted" style="font-size:13.5px">Showing up to 200. To add a writer, ask them to sign up on inoutin.com first, then give them a role here.</p>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
