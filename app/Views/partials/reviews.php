<?php
/**
 * Reviews section on a thing-to-do or destination page.
 * @var array $rvSubject ['name', 'url', 'avg', 'count']  @var array $reviews, $dist  @var string $sort  @var int $rpage, $rtotal  @var ?array $mine
 */
use App\Repos\Reviews;
$base = $rvSubject['url'];
$me = \App\Core\Auth::user();
$csrf = $me ? \App\Core\Session::csrfField() : '';
$pages = (int) max(1, ceil($rtotal / Reviews::PER_PAGE));
$here = $base . ($sort !== 'newest' || $rpage > 1 ? '?' . http_build_query(array_filter(['sort' => $sort !== 'newest' ? $sort : null, 'rpage' => $rpage > 1 ? $rpage : null])) : '');
?>
<style>
.rv{margin-top:56px}
.rvtop{display:grid;grid-template-columns:minmax(0,300px) minmax(0,1fr);gap:32px;align-items:start;margin-bottom:24px}
.rvsum .big{font-size:48px;font-weight:800;letter-spacing:-.03em;line-height:1}
.rvsum .stars svg{width:22px;height:22px}
.bars{display:grid;gap:6px;margin-top:14px}
.bar{display:grid;grid-template-columns:52px 1fr 36px;gap:8px;align-items:center;font-size:13.5px;color:var(--muted)}
.bar i{display:block;height:8px;border-radius:99px;background:#EEEFF4;overflow:hidden}
.bar i b{display:block;height:100%;background:var(--hibiscus-btn);border-radius:99px}
.rvhow{font-size:13.5px;color:var(--muted);line-height:1.55}
.rvtools{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;margin:0 0 6px}
.rvtools select{font:inherit;padding:8px 12px;border:1px solid var(--line);border-radius:10px;background:#fff}
.rvi{border-top:1px solid var(--line);padding:22px 0}
.rvi .who{display:flex;align-items:center;gap:10px;font-size:14px}
.rvi .who strong{font-size:15px}
.rvi h3{margin:12px 0 6px;font-size:18px;letter-spacing:-.01em}
.rvi .meta{font-size:13px;color:var(--muted);margin-top:4px}
.rvi .txt{margin:8px 0 0;white-space:pre-line;line-height:1.6}
.rvi .acts{display:flex;flex-wrap:wrap;gap:14px;align-items:center;margin-top:12px;font-size:13.5px}
.rvi .acts button,.rvi summary{font:inherit;font-weight:700;background:none;border:0;padding:6px 0;color:var(--muted);cursor:pointer}
.rvi .acts button[aria-pressed=true]{color:var(--hibiscus-dark)}
.rvi details form{margin-top:8px;display:grid;gap:8px;max-width:420px}
.rvi details select,.rvi details input{font:inherit;padding:8px 10px;border:1px solid var(--line);border-radius:10px}
.rvbtn,.sechead a.rvbtn{display:inline-flex;align-items:center;min-height:46px;padding:0 20px;border-radius:14px;background:var(--hibiscus-btn);color:#fff;font-weight:800;text-decoration:none}
.rvbtn:hover,.sechead a.rvbtn:hover{background:var(--hibiscus-dark);color:#fff}
.rvempty{border:1px dashed #D9DAE3;border-radius:18px;padding:22px;color:var(--muted)}
@media (max-width:720px){.rvtop{grid-template-columns:1fr;gap:18px}}
</style>
<section class="rv" id="reviews">
  <div class="sechead"><h2>Reviews</h2>
    <a class="rvbtn" href="<?= e($base) ?>/review"><?= $mine ? 'Edit your review' : 'Write a review' ?></a></div>

  <?php if ($mine && $mine['status'] === 'pending'): ?><p class="flash" style="background:#FFF4DB;color:#8A5A00">Your review is waiting for a person to read it. It will appear here once checked.</p><?php endif; ?>

  <?php if ($rtotal === 0): ?>
    <div class="rvempty">No reviews yet. Been to <?= e($rvSubject['name']) ?>? <a href="<?= e($base) ?>/review">Be the first to review it</a>.</div>
  <?php else: ?>
    <div class="rvtop">
      <div class="rvsum">
        <div class="big"><?= e(number_format((float) $rvSubject['avg'], 1)) ?></div>
        <?php $value = (float) $rvSubject['avg']; $size = 22; require APP_PATH . '/Views/partials/stars.php'; $size = 16; ?>
        <div class="note" style="margin-top:4px;color:var(--muted)"><?= (int) $rvSubject['count'] ?> <?= (int) $rvSubject['count'] === 1 ? 'review' : 'reviews' ?></div>
        <div class="bars"><?php foreach ($dist as $s => $n): $pct = $rtotal ? round(100 * $n / $rtotal) : 0; ?>
          <div class="bar"><span><?= $s ?> star<?= $s > 1 ? 's' : '' ?></span><i><b style="width:<?= $pct ?>%"></b></i><span><?= $n ?></span></div>
        <?php endforeach; ?></div>
      </div>
      <p class="rvhow">Reviews are written by inoutin members about their own visits. Every published review counts in the average, whether it is positive or negative, and we never take payment to add, change or remove reviews. Some reviews are checked by a person before they appear. <a href="/review-guidelines">How reviews work</a></p>
    </div>

    <div class="rvtools">
      <form method="get" action="<?= e($base) ?>#reviews"><label class="note" for="sort">Sort by </label>
        <select id="sort" name="sort" onchange="this.form.submit()"><?php foreach (Reviews::SORTS as $k => $label): ?><option value="<?= e($k) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
        <noscript><button type="submit">Sort</button></noscript></form>
      <span class="note"><?= $rtotal ?> <?= $rtotal === 1 ? 'review' : 'reviews' ?></span>
    </div>

    <?php foreach ($reviews as $r): $own = $me && (int) $me['id'] === (int) $r['user_id']; ?>
      <article class="rvi" id="review-<?= (int) $r['id'] ?>">
        <div class="who"><span class="av"><?= e(mb_strtoupper(mb_substr($r['display_name'], 0, 1))) ?></span>
          <div><strong><?= e($r['display_name']) ?></strong><div class="meta"><?= (int) $r['author_reviews'] ?> <?= (int) $r['author_reviews'] === 1 ? 'review' : 'reviews' ?></div></div></div>
        <div style="margin-top:12px"><?php $value = (int) $r['rating']; require APP_PATH . '/Views/partials/stars.php'; ?></div>
        <h3><?= e($r['title']) ?></h3>
        <div class="meta">Visited <?= e(date('F Y', strtotime((string) $r['visit_month']))) ?><?= $r['trip_type'] ? ' · ' . e(Reviews::TRIP_TYPES[$r['trip_type']] ?? '') : '' ?></div>
        <p class="txt"><?= e($r['body']) ?></p>
        <div class="meta">Written <?= e(date('j F Y', strtotime((string) $r['published_at']))) ?><?= $r['edited_at'] ? ' · edited ' . e(date('j F Y', strtotime((string) $r['edited_at']))) : '' ?></div>
        <div class="acts">
          <?php if ($own): ?>
            <a href="<?= e($base) ?>/review">Edit your review</a>
          <?php elseif ($me): ?>
            <form method="post" action="/reviews/<?= (int) $r['id'] ?>/helpful"><?= $csrf ?><input type="hidden" name="back" value="<?= e($here) ?>">
              <button type="submit" aria-pressed="<?= $r['voted'] ? 'true' : 'false' ?>">Helpful<?= (int) $r['helpful_count'] > 0 ? ' (' . (int) $r['helpful_count'] . ')' : '' ?></button></form>
            <details><summary>Report</summary>
              <form method="post" action="/reviews/<?= (int) $r['id'] ?>/report"><?= $csrf ?><input type="hidden" name="back" value="<?= e($here) ?>">
                <select name="reason" required aria-label="Reason"><?php foreach (Reviews::REPORT_REASONS as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?></select>
                <input type="text" name="note" maxlength="500" placeholder="Anything else we should know? (optional)">
                <button type="submit" style="justify-self:start;color:var(--hibiscus-dark)">Send report</button>
              </form></details>
          <?php else: ?>
            <span class="note"><?= (int) $r['helpful_count'] > 0 ? (int) $r['helpful_count'] . ' found this helpful · ' : '' ?><a href="/signin?next=<?= e(rawurlencode($here)) ?>">Sign in</a> to vote or report</span>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>

    <?php if ($pages > 1): ?><nav class="pager" aria-label="Review pages">
      <?php for ($p = 1; $p <= $pages; $p++): $u = $base . '?' . http_build_query(array_filter(['sort' => $sort !== 'newest' ? $sort : null, 'rpage' => $p > 1 ? $p : null])) . '#reviews'; ?>
        <?php if ($p === $rpage): ?><span aria-current="page"><?= $p ?></span><?php else: ?><a href="<?= e($u) ?>"><?= $p ?></a><?php endif; ?>
      <?php endfor; ?></nav><?php endif; ?>
  <?php endif; ?>
</section>
