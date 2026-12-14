<?php require APP_PATH . '/Views/partials/site-header.php'; require APP_PATH . '/Views/partials/form-styles.php';
$f = static fn(string $k) => !empty($errors[$k]) ? ' err' : '';
$star = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2.6l2.8 6.1 6.6.7-5 4.5 1.4 6.5L12 17.1l-5.8 3.3 1.4-6.5-5-4.5 6.6-.7z"/></svg>';
$words = [1 => 'Terrible', 2 => 'Poor', 3 => 'Average', 4 => 'Very good', 5 => 'Excellent'];
$back = $subject['url']; ?>
<style>
.rv-grid{display:grid;grid-template-columns:minmax(0,1fr) 340px;column-gap:clamp(32px,5vw,64px);align-items:start;margin-top:8px}
.rv-grid .formwrap{max-width:none;margin:20px 0 0}
.rv-side{position:sticky;top:90px;display:grid;gap:16px;margin-top:20px}
.rv-card{border:1px solid var(--line);border-radius:20px;padding:18px 20px;background:#fff}
.rv-card h2{font-size:13px;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);margin:0 0 10px;font-weight:800}
.rv-card ul{margin:0;padding-left:20px;font-size:14.5px;line-height:1.5;color:#2D3150}
.rv-card li{margin:6px 0}
.rv-card li::marker{color:var(--hibiscus)}
.rv-card p{margin:0;font-size:14.5px;line-height:1.5;color:#454962}
.rv-card.tone{background:linear-gradient(135deg,#FFF0F5,#F3ECFF);border-color:#F3DCE6}
@media (max-width:960px){.rv-grid{grid-template-columns:minmax(0,1fr)}.rv-side{position:static;margin-top:0}}
</style>
<main class="wrap">
  <div class="rv-grid">
  <div class="formwrap wide">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= e($back) ?>"><?= e($subject['name']) ?></a></nav>
    <h1><?= $mine ? 'Edit your review' : 'Write a review' ?></h1>
    <p class="lead"><?= e($subject['name']) ?>, <?= e($subject['where']) ?></p>

    <?php if (!$user['email_verified_at']): ?>
      <div class="box" style="border-color:#F5D58A;background:#FFFBEF"><p style="margin:0">Please confirm your email before posting. <a href="/account">Send a new link from your account page</a>.</p></div>
    <?php endif; ?>
    <?php if ($mine && in_array($mine['status'], ['rejected', 'removed'], true)): ?>
      <div class="box" style="border-color:#F3C5C5;background:#FFF6F6"><p style="margin:0">This review is not published. Reason: <?= e($mine['status_reason']) ?>. If you change it, a person will check it again.</p></div>
    <?php endif; ?>

    <form class="box" method="post" action="<?= e($back) ?>/review" novalidate>
      <?= \App\Core\Session::csrfField() ?>
      <div class="field<?= $f('rating') ?>">
        <span class="lbl" id="rl">Your rating</span>
        <div class="starpick" role="radiogroup" aria-labelledby="rl">
          <?php for ($i = 5; $i >= 1; $i--): ?>
            <input type="radio" id="r<?= $i ?>" name="rating" value="<?= $i ?>"<?= (int) ($old['rating'] ?? 0) === $i ? ' checked' : '' ?>>
            <label for="r<?= $i ?>" title="<?= $words[$i] ?>"><?= $star ?><span class="sr"><?= $i ?> stars, <?= $words[$i] ?></span></label>
          <?php endfor; ?>
        </div>
        <?php if (!empty($errors['rating'])): ?><span class="err-msg"><?= e($errors['rating']) ?></span><?php endif; ?>
      </div>
      <div class="field<?= $f('visit') ?>">
        <label for="visit">When did you go?</label>
        <input type="month" id="visit" name="visit" value="<?= e($old['visit'] ?? '') ?>" max="<?= gmdate('Y-m') ?>" min="<?= gmdate('Y-m', strtotime('-10 years')) ?>" required>
        <?php if (!empty($errors['visit'])): ?><span class="err-msg"><?= e($errors['visit']) ?></span><?php endif; ?>
      </div>
      <div class="field">
        <label for="trip">Who did you go with? <span class="note">(optional)</span></label>
        <select id="trip" name="trip_type"><option value="">Choose</option>
          <?php foreach (\App\Repos\Reviews::TRIP_TYPES as $k => $label): ?><option value="<?= e($k) ?>"<?= ($old['trip_type'] ?? '') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field<?= $f('title') ?>">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" value="<?= e($old['title'] ?? '') ?>" maxlength="120" placeholder="Sum up your visit" required>
        <?php if (!empty($errors['title'])): ?><span class="err-msg"><?= e($errors['title']) ?></span><?php endif; ?>
      </div>
      <div class="field<?= $f('body') ?>">
        <label for="body">Your review</label>
        <textarea id="body" name="body" maxlength="5000" placeholder="<?= $subject['type'] === 'destination' ? 'What was your trip like? What should other travellers know: how many days to spend, best area to stay, getting around, food, safety, what not to miss?' : 'What was it like? What should other travellers know: best time to go, how long to spend, tickets, crowds, food, access?' ?>" required><?= e($old['body'] ?? '') ?></textarea>
        <span class="help"><span id="cnt"><?= mb_strlen((string) ($old['body'] ?? '')) ?></span> characters, at least 100. No links, phone numbers or email addresses.</span>
        <?php if (!empty($errors['body'])): ?><span class="err-msg"><?= e($errors['body']) ?></span><?php endif; ?>
      </div>
      <label class="check"><input type="checkbox" name="certify" value="1"> <span>This review is based on my own visit and is my honest opinion. I have no personal or business connection with this place or its competitors, and nobody has offered me payment, a discount or anything else to write it.</span></label>
      <?php if (!empty($errors['certify'])): ?><span class="err-msg"><?= e($errors['certify']) ?></span><?php endif; ?>
      <p class="note">Your review is shown with your name "<?= e($user['display_name']) ?>". It must follow our <a href="/review-guidelines" target="_blank">review guidelines</a>. Most reviews go live straight away; some wait for a person to read them first.</p>
      <p style="margin:18px 0 0;display:flex;gap:10px;flex-wrap:wrap">
        <button class="btn primary" type="submit"><?= $mine ? 'Save changes' : 'Post review' ?></button>
        <a class="btn ghost" href="<?= e($back) ?>">Cancel</a>
      </p>
    </form>
    <?php if ($mine): ?>
      <form method="post" action="/reviews/<?= (int) $mine['id'] ?>/delete"><?= \App\Core\Session::csrfField() ?><input type="hidden" name="back" value="<?= e($back) ?>">
        <button class="btn danger small" type="submit">Delete my review</button></form>
    <?php endif; ?>
  </div>
  <aside class="rv-side" aria-label="Writing a helpful review">
    <section class="rv-card tone"><h2>What makes a great review</h2><ul>
      <li>When you went and how long you stayed</li>
      <li>What you liked, and what could be better</li>
      <li>Practical tips: tickets, crowds, best time of day, getting there</li>
      <li>Who it suits: families, couples, solo travellers</li>
    </ul></section>
    <section class="rv-card"><h2>What happens next</h2><p>Most reviews go live straight away. Some wait for a person to read them first, usually within a day. You can edit or delete your review any time from your account.</p></section>
    <section class="rv-card"><h2>Please avoid</h2><ul>
      <li>Links, phone numbers and email addresses</li>
      <li>Reviews for a business you work for or know personally</li>
      <li>Second-hand stories from someone else's visit</li>
    </ul></section>
  </aside>
  </div>
</main>
<script>
(function(){var t=document.getElementById('body'),c=document.getElementById('cnt');if(t&&c){t.addEventListener('input',function(){c.textContent=t.value.length;});}})();
</script>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
