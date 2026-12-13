<?php $heading = 'Comments'; require APP_PATH . '/Views/console/_top.php'; $csrf = \App\Core\Session::csrfField(); ?>
<nav class="tabs" aria-label="Comment queues">
  <a href="<?= e(cu('/blog/comments')) ?>"<?= $tab === 'pending' ? ' aria-current="true"' : '' ?>>Waiting for a check <small><?= (int) $pending ?></small></a>
  <a href="<?= e(cu('/blog/comments')) ?>?tab=recent"<?= $tab === 'recent' ? ' aria-current="true"' : '' ?>>Recently decided</a>
</nav>
<p class="muted" style="font-size:13.5px">Comments that pass the automatic checks go live at once; the rest wait here. Judge them by the <a href="<?= e(site_url('/review-guidelines')) ?>" target="_blank" rel="noopener">community guidelines</a>, never because they disagree with a post.</p>
<?php foreach ($rows as $c): ?>
  <div class="card">
    <p style="margin:0 0 6px;font-size:13.5px" class="muted"><b style="color:var(--ink)"><?= e($c['display_name']) ?></b> (<?= e($c['email']) ?>) on <a href="<?= e(site_url('/blog/' . $c['slug'])) ?>#comments" target="_blank" rel="noopener"><?= e($c['title']) ?></a>, <?= e(date('j M Y H:i', strtotime((string) $c['created_at']))) ?> UTC
      <span class="pill <?= e($c['status']) ?>"><?= e(ucfirst($c['status'])) ?></span><?php if ($c['auto_flags']): ?> <span class="pill pending">Flags: <?= e($c['auto_flags']) ?></span><?php endif; ?></p>
    <p style="margin:0 0 12px;white-space:pre-wrap"><?= e($c['body']) ?></p>
    <form method="post" action="<?= e(cu('/blog/comments/' . (int) $c['id'])) ?>" style="display:flex;flex-wrap:wrap;gap:8px"><?= $csrf ?><input type="hidden" name="tab" value="<?= e($tab) ?>">
      <?php if ($c['status'] !== 'published'): ?><button class="btn primary small" name="do" value="publish">Publish</button><?php endif; ?>
      <?php if ($c['status'] !== 'declined'): ?><button class="btn ghost small" name="do" value="decline"><?= $c['status'] === 'published' ? 'Hide' : 'Decline' ?></button><?php endif; ?>
      <button class="btn danger small" name="do" value="delete" onclick="return confirm('Delete this comment for good?')">Delete</button>
    </form>
  </div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="card"><p class="muted" style="margin:0">Nothing here.</p></div><?php endif; ?>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
