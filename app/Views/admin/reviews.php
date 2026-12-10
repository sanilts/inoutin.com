<?php require APP_PATH . '/Views/partials/site-header.php';
use App\Repos\Reviews;
$csrf = \App\Core\Session::csrfField();
$tabs = ['pending' => 'Waiting for a check (' . (int) ($counts['pending'] ?? 0) . ')', 'reported' => 'Reported (' . (int) ($counts['reported'] ?? 0) . ')', 'recent' => 'Last 14 days']; ?>
<main class="wrap">
  <?php require APP_PATH . '/Views/admin/_nav.php'; ?>
  <nav class="filters" aria-label="Queues">
    <?php foreach ($tabs as $k => $label): ?><a href="/admin/reviews?tab=<?= e($k) ?>"<?= $tab === $k ? ' aria-current="true"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
  </nav>
  <p class="note">Judge every review by the <a href="/review-guidelines">review guidelines</a> only. Never reject a review because it is negative. Rejecting or removing emails the author the reason you choose.</p>
  <?php if (!$rows): ?><div class="box"><p style="margin:0">Nothing here.</p></div><?php endif; ?>
  <?php foreach ($rows as $r): $href = $r['subject_slug'] ? "/things-to-do/{$r['country_slug']}/{$r['subject_slug']}" : null; ?>
    <div class="box">
      <p style="margin:0 0 6px"><span class="pill <?= e($r['status']) ?>"><?= e($r['status']) ?></span>
        <strong><?= $href ? '<a href="' . e($href) . '#reviews" target="_blank">' . e($r['subject_name']) . '</a>' : 'Unlisted place' ?></strong></p>
      <p class="note" style="margin:0 0 10px">By <?= e($r['display_name']) ?> (<?= e($r['email']) ?>, member since <?= e(date('j M Y', strtotime((string) $r['member_since']))) ?>) · written <?= e(date('j M Y H:i', strtotime((string) $r['created_at']))) ?> UTC · visited <?= e(date('M Y', strtotime((string) $r['visit_month']))) ?></p>
      <?php if ($r['auto_flags']): ?><p class="note" style="margin:0 0 6px"><strong>Held because:</strong> <?= e($r['auto_flags']) ?></p><?php endif; ?>
      <?php if ($r['reports']): ?><p class="note" style="margin:0 0 6px"><strong>Reports:</strong> <?= e($r['reports']) ?></p><?php endif; ?>
      <?php if ($r['status_reason']): ?><p class="note" style="margin:0 0 6px"><strong>Reason given:</strong> <?= e($r['status_reason']) ?></p><?php endif; ?>
      <div style="margin:8px 0"><?php $value = (int) $r['rating']; require APP_PATH . '/Views/partials/stars.php'; ?> <strong><?= e($r['title']) ?></strong></div>
      <p style="white-space:pre-line;margin:0 0 14px"><?= e($r['body']) ?></p>
      <form method="post" action="/admin/reviews/<?= (int) $r['id'] ?>" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center"><?= $csrf ?>
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <?php if ($r['status'] !== 'published'): ?><button class="btn primary small" name="action" value="publish">Publish</button><?php endif; ?>
        <?php if ($r['status'] === 'published' && (int) $r['report_count'] > 0): ?><button class="btn ghost small" name="action" value="keep">Keep it up, clear reports</button><?php endif; ?>
        <select name="reason" aria-label="Reason" style="font:inherit;padding:8px;border:1px solid var(--line);border-radius:10px;max-width:100%">
          <?php foreach (Reviews::REJECT_REASONS as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <input type="text" name="note" maxlength="180" placeholder="Extra note for the author (optional)" style="font:inherit;padding:8px;border:1px solid var(--line);border-radius:10px;min-width:220px">
        <?php if (in_array($r['status'], ['pending', 'published'], true)): ?>
          <button class="btn danger small" name="action" value="<?= $r['status'] === 'published' ? 'remove' : 'reject' ?>"><?= $r['status'] === 'published' ? 'Remove' : 'Reject' ?></button>
        <?php endif; ?>
      </form>
    </div>
  <?php endforeach; ?>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
