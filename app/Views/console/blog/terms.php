<?php $heading = 'Categories and tags'; require APP_PATH . '/Views/console/_top.php'; $csrf = \App\Core\Session::csrfField();
$inp = 'font:inherit;font-size:14px;padding:7px 10px;border:1.5px solid #D9DAE3;border-radius:9px;background:#fff;min-width:0;box-sizing:border-box'; ?>
<?php foreach (['category' => ['Categories', $categories, 'Each post has one category. Categories have their own page at /blog/category/...'], 'tag' => ['Tags', $tags, 'Tags are made as writers add them to posts. Rename or remove them here.']] as $type => [$label, $rows, $note]): ?>
  <div class="card" style="overflow-x:auto">
    <h2><?= e($label) ?></h2>
    <p class="muted" style="margin:-4px 0 12px;font-size:13.5px"><?= e($note) ?></p>
    <table class="tbl">
      <tr><th>Name</th><th>Address</th><?php if ($type === 'category'): ?><th>Description</th><th class="num">Order</th><?php endif; ?><th class="num">Live posts</th><th></th></tr>
      <?php foreach ($rows as $t): ?>
        <tr><td colspan="<?= $type === 'category' ? 6 : 4 ?>" style="padding:6px 0">
          <form method="post" action="<?= e(cu('/blog/terms')) ?>" style="display:grid;grid-template-columns:<?= $type === 'category' ? 'minmax(140px,1fr) minmax(120px,1fr) minmax(160px,2fr) 70px 70px auto' : 'minmax(140px,1fr) minmax(120px,1fr) 70px auto' ?>;gap:8px;align-items:center"><?= $csrf ?>
            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="type" value="<?= e($type) ?>">
            <input aria-label="Name" name="name" value="<?= e($t['name']) ?>" style="<?= $inp ?>">
            <input aria-label="Address" name="slug" value="<?= e($t['slug']) ?>" style="<?= $inp ?>">
            <?php if ($type === 'category'): ?><input aria-label="Description" name="description" value="<?= e((string) $t['description']) ?>" style="<?= $inp ?>"><input aria-label="Order" name="sort" type="number" value="<?= (int) $t['sort'] ?>" style="<?= $inp ?>"><?php endif; ?>
            <span class="num" style="text-align:right"><?= (int) $t['live_posts'] ?></span>
            <span style="display:flex;gap:6px;justify-content:flex-end"><button class="btn ghost small" type="submit">Save</button><button class="btn danger small" type="submit" name="delete" value="1" onclick="return confirm('Delete <?= e(addslashes($t['name'])) ?>?')">Delete</button></span>
          </form></td></tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td class="muted" colspan="6">None yet.</td></tr><?php endif; ?>
    </table>
    <form method="post" action="<?= e(cu('/blog/terms')) ?>" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px"><?= $csrf ?><input type="hidden" name="type" value="<?= e($type) ?>">
      <label class="sr-only" for="new-<?= e($type) ?>">New <?= e($type) ?></label><input id="new-<?= e($type) ?>" name="name" placeholder="New <?= e($type) ?>" style="<?= $inp ?>;width:240px" required>
      <button class="btn primary small" type="submit">Add</button></form>
  </div>
<?php endforeach; ?>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
