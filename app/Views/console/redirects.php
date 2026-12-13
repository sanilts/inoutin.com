<?php $heading = 'Redirects'; require APP_PATH . '/Views/console/_top.php'; $csrf = \App\Core\Session::csrfField(); ?>
<div class="card">
  <h2>Add a redirect</h2>
  <p class="muted" style="margin:0 0 12px">Sends anyone (and search engines) from an old address to a new one, permanently (301). Blog posts get one automatically when their address changes.</p>
  <form method="post" action="<?= cb() ?>/redirects" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(240px,100%),1fr)) auto;gap:10px;align-items:end"><?= $csrf ?>
    <div class="field" style="margin:0"><label for="r-from">Old address</label><input id="r-from" name="from" placeholder="/blog/old-post" required></div>
    <div class="field" style="margin:0"><label for="r-to">New address</label><input id="r-to" name="to" placeholder="/blog/new-post" required></div>
    <button class="btn primary small" type="submit" style="min-height:46px">Save</button>
  </form>
</div>
<div class="card" style="overflow-x:auto;padding:8px 12px">
  <table class="tbl">
    <tr><th>Old address</th><th>Goes to</th><th class="num">Used</th><th>Last used</th><th>Added</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['from_path']) ?></td><td><?= e($r['to_path']) ?></td><td class="num"><?= number_format((int) $r['hits']) ?></td>
        <td class="muted"><?= $r['last_hit_at'] ? e(date('j M Y', strtotime((string) $r['last_hit_at']))) : 'never' ?></td>
        <td class="muted"><?= $r['auto'] ? 'automatic' : e($r['display_name'] ?? '') ?>, <?= e(date('j M Y', strtotime((string) $r['created_at']))) ?></td>
        <td><form method="post" action="<?= cb() ?>/redirects"><?= $csrf ?><input type="hidden" name="delete" value="<?= (int) $r['id'] ?>"><button class="btn ghost small" type="submit">Remove</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted">No redirects yet.</td></tr><?php endif; ?>
  </table>
</div>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
