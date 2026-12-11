<?php require APP_PATH . '/Views/partials/site-header.php'; ?>
<main class="wrap">
  <?php require APP_PATH . '/Views/admin/_nav.php'; ?>
  <div class="grid2" style="margin-bottom:24px">
    <div class="stat"><b><?= number_format((int) $stats['members']) ?></b><span>members (<?= (int) $stats['new_members'] ?> new this week)</span></div>
    <div class="stat"><b><?= number_format((int) $stats['reviews']) ?></b><span>published reviews</span></div>
    <div class="stat"><b><?= number_format((int) ($counts['pending'] ?? 0)) ?></b><span>reviews waiting for a check</span></div>
    <div class="stat"><b><?= number_format((int) ($counts['reported'] ?? 0)) ?></b><span>reported reviews</span></div>
    <div class="stat"><b><?= number_format((int) $stats['destinations']) ?></b><span>destinations</span></div>
    <div class="stat"><b><?= number_format((int) $stats['things']) ?></b><span>things to do</span></div>
  </div>
  <div class="box">
    <h2>Integrations</h2>
    <?php foreach ($setup as $label => $ok): ?>
      <p style="margin:0 0 8px"><span class="<?= $ok ? 'ok-dot' : 'no-dot' ?>"></span><?= e($label) ?>: <?= $ok ? 'set up' : '<a href="' . (str_starts_with($label, 'Hotel') ? '/admin/partners' : '/admin/settings') . '">not set up yet</a>' ?></p>
    <?php endforeach; ?>
  </div>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
