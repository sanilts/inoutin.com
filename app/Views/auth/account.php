<?php require APP_PATH . '/Views/partials/site-header.php'; require APP_PATH . '/Views/partials/form-styles.php';
$csrf = \App\Core\Session::csrfField();
$live = count(array_filter($reviews, static fn($r) => $r['status'] === 'published'));
$waiting = count(array_filter($reviews, static fn($r) => $r['status'] === 'pending'));
$initial = mb_strtoupper(mb_substr((string) $user['display_name'], 0, 1));
$statusLabel = ['published' => 'Live', 'pending' => 'Waiting for a check', 'rejected' => 'Not published', 'removed' => 'Removed'];
$svg = static fn(string $d, int $s = 18) => '<svg viewBox="0 0 24 24" width="' . $s . '" height="' . $s . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
$ic = [
    'trip'   => '<path d="M3 7h18v13H3z"/><path d="M8 7V4h8v3"/><path d="M3 12h18"/>',
    'star'   => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
    'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'shield' => '<path d="M12 3 4 6v6c0 5 3.4 8 8 9 4.6-1 8-4 8-9V6z"/>',
    'pin'    => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
    'plus'   => '<path d="M12 5v14M5 12h14"/>',
    'out'    => '<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h10"/>',
    'down'   => '<path d="M12 4v11"/><path d="m7 10 5 5 5-5"/><path d="M5 20h14"/>',
    'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    'check'  => '<path d="M20 6 9 17l-5-5"/>',
];
?>
<style>
.acc{margin:24px auto 0}
.acc-head{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:22px;align-items:center;padding:28px 30px;border-radius:26px;background:linear-gradient(120deg,#FFE9F0 0%,#F3ECFF 55%,#E6F0FF 100%);border:1px solid #F3DCE6}
.acc-av{width:84px;height:84px;border-radius:50%;display:grid;place-items:center;font-size:36px;font-weight:800;color:#fff;background:linear-gradient(140deg,#F0306E,#7A2EA8);box-shadow:0 10px 24px -10px rgba(240,48,110,.6)}
.acc-head h1{margin:0 0 4px;font-size:clamp(26px,3vw,36px);letter-spacing:-.03em;line-height:1.1}
.acc-meta{display:flex;flex-wrap:wrap;gap:6px 14px;align-items:center;font-size:14.5px;color:#454962;font-weight:600}
.acc-meta span{display:inline-flex;align-items:center;gap:6px}
.vbadge{padding:3px 10px;border-radius:99px;font-size:12.5px;font-weight:800}
.vbadge.ok{background:#E3F6EF;color:#0B5A43}.vbadge.no{background:#FFF1DB;color:#8A4B00}
.acc-actions{display:flex;gap:10px;flex-wrap:wrap;justify-content:flex-end}
.acc-actions .btn{gap:8px}
.acc-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:16px 0 0}
.acc-stat{background:#fff;border:1px solid var(--line);border-radius:18px;padding:16px 18px;display:flex;align-items:center;gap:14px;text-decoration:none;color:inherit}
.acc-stat:hover{border-color:#F5C2D3}
.acc-stat .ib{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;background:#FFF0F5;color:#D81B5A;flex:none}
.acc-stat b{display:block;font-size:24px;line-height:1;letter-spacing:-.02em}
.acc-stat span{font-size:13.5px;color:var(--muted);font-weight:600}
.acc-verify{display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin:16px 0 0;padding:16px 20px;border-radius:18px;background:#FFFBEF;border:1px solid #F5D58A}
.acc-verify p{margin:0;font-size:15px}.acc-verify b{display:block;margin-bottom:2px}
.acc-tabs{display:flex;gap:6px;margin:26px 0 0;border-bottom:1px solid var(--line);overflow-x:auto;scrollbar-width:none}
.acc-tabs::-webkit-scrollbar{display:none}
.acc-tab{display:inline-flex;align-items:center;gap:8px;padding:12px 16px;border:0;background:none;font:inherit;font-weight:700;font-size:15px;color:#5A5E78;border-bottom:3px solid transparent;margin-bottom:-1px;cursor:pointer;text-decoration:none;white-space:nowrap}
.acc-tab:hover{color:var(--ink)}
.acc-tab[aria-selected=true]{color:#B3134A;border-bottom-color:#F0306E}
.acc-tab .n{font-size:12px;background:#F1F2F7;color:#454962;border-radius:99px;padding:2px 8px}
.acc-tab[aria-selected=true] .n{background:#FFE3EC;color:#B3134A}
.acc-tab:focus-visible{outline:2px solid #E0245E;outline-offset:-2px;border-radius:8px}
.acc-panel{padding:24px 0 10px}
.acc-js .acc-panel:not(.on){display:none}
.acc-panel > h2{font-size:22px;margin:0 0 16px;letter-spacing:-.02em}
.acc-js .acc-panel > h2{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
.trips{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:18px}
.tcard{display:flex;flex-direction:column;border:1px solid var(--line);border-radius:20px;overflow:hidden;background:#fff;text-decoration:none;color:inherit;transition:box-shadow .2s,transform .2s}
.tcard:hover{box-shadow:0 18px 36px -22px rgba(14,16,36,.35);transform:translateY(-2px)}
.tcard .ph{aspect-ratio:16/9;background:linear-gradient(135deg,#FFE7EF,#E6EEFF);display:grid;place-items:center;color:#D81B5A;overflow:hidden}
.tcard .ph img{width:100%;height:100%;object-fit:cover;display:block}
.tcard .bd{padding:14px 16px 16px}
.tcard h3{margin:0 0 6px;font-size:17px;line-height:1.3}
.tcard .sub{display:flex;align-items:center;gap:6px;font-size:13.5px;color:#5A5E78;font-weight:600}
.tcard .when{font-size:12.5px;color:var(--muted);margin-top:8px}
.tnew{border:2px dashed #E2C4D1;background:#FFF9FB;display:grid;place-items:center;text-align:center;min-height:220px;padding:20px;color:#B3134A;font-weight:800}
.tnew span{display:grid;place-items:center;width:48px;height:48px;border-radius:50%;background:#fff;margin:0 auto 10px;box-shadow:0 6px 16px -8px rgba(240,48,110,.5)}
.empty{text-align:center;padding:40px 20px;border:1px solid var(--line);border-radius:22px;background:#fff}
.empty .ib{width:60px;height:60px;border-radius:50%;background:#FFF0F5;color:#D81B5A;display:grid;place-items:center;margin:0 auto 12px}
.empty h3{margin:0 0 6px;font-size:19px}
.empty p{margin:0 auto 16px;color:var(--muted);max-width:420px}
.revs{display:grid;gap:14px}
.rcard{border:1px solid var(--line);border-radius:18px;padding:16px 18px;background:#fff;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:6px 16px;align-items:start}
.rcard h3{margin:0;font-size:17px}
.rcard h3 a{color:var(--ink);text-decoration:none}.rcard h3 a:hover{color:var(--hibiscus-dark)}
.rcard .rt{margin:4px 0 0;font-size:14.5px;color:#454962;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.rcard .why{grid-column:1/-1;margin:4px 0 0;font-size:13.5px;color:#9B1C1C;background:#FFF5F5;border-radius:10px;padding:8px 10px}
.rcard .act{display:flex;flex-direction:column;align-items:flex-end;gap:8px}
.cols{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;align-items:start}
.card2{border:1px solid var(--line);border-radius:20px;padding:22px;background:#fff}
.card2 h3{display:flex;align-items:center;gap:10px;margin:0 0 4px;font-size:18px}
.card2 h3 .ib{width:36px;height:36px;border-radius:11px;background:#FFF0F5;color:#D81B5A;display:grid;place-items:center}
.card2 > p{margin:0 0 16px;color:var(--muted);font-size:14.5px}
.card2.danger{border-color:#F3C5C5;background:#FFFBFB}
.card2.danger h3 .ib{background:#FFE8E8;color:#B42318}
.card2 details summary{cursor:pointer;font-weight:700;color:#B42318;list-style:none}
.card2 details summary::-webkit-details-marker{display:none}
.card2 details summary::before{content:'\203A';display:inline-block;margin-right:8px;transition:transform .2s}
.card2 details[open] summary::before{transform:rotate(90deg)}
.pw-wrap{position:relative}
.pw-wrap input{padding-right:64px}
.pw-wrap .eye{position:absolute;right:6px;top:50%;transform:translateY(-50%);border:0;background:none;padding:8px 10px;border-radius:10px;cursor:pointer;color:#5A5E78;font:inherit;font-size:13px;font-weight:700}
.pw-wrap .eye:hover{background:#F1F2F7}
@media (max-width:860px){
  .acc-head{grid-template-columns:auto minmax(0,1fr);padding:22px}
  .acc-actions{grid-column:1/-1;justify-content:flex-start}
  .acc-av{width:64px;height:64px;font-size:28px}
  .cols{grid-template-columns:minmax(0,1fr)}
}
@media (max-width:560px){
  .acc-stats{grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
  .acc-stat{flex-direction:column;align-items:flex-start;gap:8px;padding:12px}
  .acc-stat .ib{width:34px;height:34px;border-radius:10px}
  .acc-stat b{font-size:20px}
  .acc-stat span{font-size:12px}
  .acc-actions .btn{flex:1}
  .acc-tabs{display:grid;grid-template-columns:1fr 1fr;gap:8px;border-bottom:0;overflow:visible}
  .acc-tab{justify-content:center;border:1.5px solid var(--line);border-radius:14px;margin:0;padding:11px 8px;font-size:14px;white-space:normal;text-align:center}
  .acc-tab[aria-selected=true]{background:#FFF0F5;border-color:#F0306E}
  .acc-tab svg{display:none}
  .rcard{grid-template-columns:minmax(0,1fr)}
  .rcard .act{flex-direction:row;align-items:center}
}
</style>
<main class="wrap acc" id="acc">
  <section class="acc-head" aria-label="Your profile">
    <div class="acc-av" aria-hidden="true"><?= e($initial) ?></div>
    <div>
      <h1>Hi, <?= e($user['display_name']) ?></h1>
      <div class="acc-meta">
        <span><?= $svg($ic['mail'], 16) ?><?= e($user['email']) ?></span>
        <?php if ($user['email_verified_at']): ?><span class="vbadge ok">Email confirmed</span><?php else: ?><span class="vbadge no">Email not confirmed</span><?php endif; ?>
        <span>Member since <?= e(date('F Y', strtotime((string) $user['created_at']))) ?></span>
      </div>
    </div>
    <div class="acc-actions">
      <a class="btn primary" href="/plan"><?= $svg($ic['plus'], 18) ?>Plan a trip</a>
      <form method="post" action="/signout"><?= $csrf ?><button class="btn ghost" type="submit"><?= $svg($ic['out'], 18) ?>Sign out</button></form>
    </div>
  </section>

  <div class="acc-stats">
    <a class="acc-stat" href="#trips" data-go="trips"><span class="ib"><?= $svg($ic['trip'], 20) ?></span><div><b><?= count($trips) ?></b><span><?= count($trips) === 1 ? 'Trip kept' : 'Trips kept' ?></span></div></a>
    <a class="acc-stat" href="#reviews" data-go="reviews"><span class="ib"><?= $svg($ic['star'], 20) ?></span><div><b><?= $live ?></b><span><?= $live === 1 ? 'Review live' : 'Reviews live' ?></span></div></a>
    <a class="acc-stat" href="#reviews" data-go="reviews"><span class="ib"><?= $svg($ic['check'], 20) ?></span><div><b><?= $waiting ?></b><span>Waiting for a check</span></div></a>
  </div>

  <?php if (!$user['email_verified_at']): ?>
    <div class="acc-verify" role="status">
      <p><b>Please confirm your email</b>We sent a link to <?= e($user['email']) ?>. Confirm it to write reviews and comments.</p>
      <form method="post" action="/account/resend"><?= $csrf ?><button class="btn ghost small" type="submit">Send a new link</button></form>
    </div>
  <?php endif; ?>

  <nav class="acc-tabs" role="tablist" aria-label="Your account">
    <a class="acc-tab" role="tab" id="t-trips" href="#trips" aria-controls="p-trips" data-tab="trips"><?= $svg($ic['trip'], 17) ?>My trips <span class="n"><?= count($trips) ?></span></a>
    <a class="acc-tab" role="tab" id="t-reviews" href="#reviews" aria-controls="p-reviews" data-tab="reviews"><?= $svg($ic['star'], 17) ?>Reviews <span class="n"><?= count($reviews) ?></span></a>
    <a class="acc-tab" role="tab" id="t-settings" href="#settings" aria-controls="p-settings" data-tab="settings"><?= $svg($ic['user'], 17) ?>Profile and password</a>
    <a class="acc-tab" role="tab" id="t-data" href="#data" aria-controls="p-data" data-tab="data"><?= $svg($ic['shield'], 17) ?>Privacy and data</a>
  </nav>

  <section class="acc-panel" id="p-trips" role="tabpanel" aria-labelledby="t-trips" data-panel="trips">
    <h2>My trips</h2>
    <?php if (empty($trips)): ?>
      <div class="empty"><div class="ib"><?= $svg($ic['trip'], 26) ?></div><h3>No trips kept yet</h3><p>Build a trip, then press "Keep in My trips" to find it here any time.</p><a class="btn primary" href="/plan">Plan a trip</a></div>
    <?php else: ?>
      <div class="trips">
        <?php foreach ($trips as $t): $pr = json_decode((string) $t['params'], true) ?: []; $days = (int) ($pr['days'] ?? 0); ?>
          <a class="tcard" href="/trip/<?= e($t['token']) ?>">
            <div class="ph"><?php if ($t['dest_id'] && $t['has_photo']): ?><img src="/media/d/<?= (int) $t['dest_id'] ?>" alt="" loading="lazy" decoding="async"><?php else: ?><?= $svg($ic['pin'], 34) ?><?php endif; ?></div>
            <div class="bd">
              <h3><?= e($t['title']) ?></h3>
              <div class="sub"><?= $svg($ic['pin'], 15) ?><?= e(trim(($t['dest_name'] ? $t['dest_name'] . ($t['country'] ? ', ' . $t['country'] : '') : 'Trip plan') . ($days ? ' · ' . $days . ($days === 1 ? ' day' : ' days') : ''))) ?></div>
              <div class="when">Changed <?= e(date('j M Y', strtotime((string) $t['updated_at'] . ' UTC'))) ?></div>
            </div>
          </a>
        <?php endforeach; ?>
        <a class="tcard tnew" href="/plan"><div><span><?= $svg($ic['plus'], 22) ?></span>Plan a new trip</div></a>
      </div>
    <?php endif; ?>
  </section>

  <section class="acc-panel" id="p-reviews" role="tabpanel" aria-labelledby="t-reviews" data-panel="reviews">
    <h2>Reviews</h2>
    <?php if (!$reviews): ?>
      <div class="empty"><div class="ib"><?= $svg($ic['star'], 26) ?></div><h3>No reviews yet</h3><p>Been somewhere good (or not)? Find the place in Destinations and press "Write a review". It helps other travellers choose.</p><a class="btn primary" href="/destinations">Find a place</a></div>
    <?php else: ?>
      <div class="revs">
        <?php foreach ($reviews as $r): $href = $r['subject_url'] ?: null; ?>
          <article class="rcard">
            <div>
              <h3><?= $href ? '<a href="' . e($href) . '">' . e($r['subject_name']) . '</a>' : 'A place no longer listed' ?></h3>
              <p class="rt"><?php $value = (int) $r['rating']; require APP_PATH . '/Views/partials/stars.php'; ?> <span><?= e($r['title']) ?></span></p>
            </div>
            <div class="act">
              <span class="pill <?= e($r['status']) ?>"><?= e($statusLabel[$r['status']] ?? $r['status']) ?></span>
              <?php if ($href): ?><a class="btn ghost small" href="<?= e($href) ?>/review">Edit</a><?php endif; ?>
            </div>
            <?php if ($r['status_reason']): ?><p class="why">Reason: <?= e($r['status_reason']) ?></p><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="acc-panel" id="p-settings" role="tabpanel" aria-labelledby="t-settings" data-panel="settings">
    <h2>Profile and password</h2>
    <div class="cols">
      <div class="card2">
        <h3><span class="ib"><?= $svg($ic['user'], 18) ?></span>Your name</h3>
        <p>Shown on your reviews and comments.</p>
        <form method="post" action="/account/name"><?= $csrf ?>
          <div class="field"><label for="name">Name</label><input type="text" id="name" name="name" value="<?= e($user['display_name']) ?>" maxlength="40" required></div>
          <button class="btn primary small" type="submit">Save name</button>
        </form>
      </div>
      <div class="card2">
        <h3><span class="ib"><?= $svg('<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>', 18) ?></span>Password</h3>
        <p>Use at least 10 characters. A phrase of a few words works well.</p>
        <form method="post" action="/account/password"><?= $csrf ?>
          <div class="field"><label for="cur">Current password</label><div class="pw-wrap"><input type="password" id="cur" name="password" autocomplete="current-password" required><button type="button" class="eye" aria-pressed="false" aria-label="Show password">Show</button></div></div>
          <div class="field"><label for="newp">New password</label><div class="pw-wrap"><input type="password" id="newp" name="new_password" minlength="10" autocomplete="new-password" required><button type="button" class="eye" aria-pressed="false" aria-label="Show password">Show</button></div></div>
          <button class="btn primary small" type="submit">Change password</button>
        </form>
      </div>
    </div>
  </section>

  <section class="acc-panel" id="p-data" role="tabpanel" aria-labelledby="t-data" data-panel="data">
    <h2>Privacy and data</h2>
    <div class="cols">
      <div class="card2">
        <h3><span class="ib"><?= $svg($ic['down'], 18) ?></span>Download your data</h3>
        <p>A file with your account, reviews, comments and trips. See the <a href="/privacy">Privacy notice</a> for how we use it.</p>
        <a class="btn ghost small" href="/account/export"><?= $svg($ic['down'], 16) ?>&nbsp;Download my data</a>
      </div>
      <div class="card2 danger">
        <h3><span class="ib"><?= $svg('<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/>', 18) ?></span>Delete your account</h3>
        <p>Removes your account, reviews and comments straight away. This cannot be undone.</p>
        <details>
          <summary>I want to delete my account</summary>
          <form method="post" action="/account/delete" style="margin-top:14px"><?= $csrf ?>
            <div class="field"><label for="delp">Type your password to confirm</label><input type="password" id="delp" name="password" autocomplete="current-password" required></div>
            <button class="btn danger small" type="submit">Delete my account and reviews</button>
          </form>
        </details>
      </div>
    </div>
  </section>
</main>
<script>
(function () {
  var root = document.getElementById('acc'), tabs = [].slice.call(root.querySelectorAll('.acc-tab'));
  var names = tabs.map(function (t) { return t.getAttribute('data-tab'); });
  root.classList.add('acc-js');
  function show(n, focus) {
    if (names.indexOf(n) < 0) n = names[0];
    tabs.forEach(function (t) { var on = t.getAttribute('data-tab') === n; t.setAttribute('aria-selected', on ? 'true' : 'false'); t.tabIndex = on ? 0 : -1; if (on && focus) t.focus(); });
    root.querySelectorAll('.acc-panel').forEach(function (p) { p.classList.toggle('on', p.getAttribute('data-panel') === n); });
  }
  function go(n) { history.replaceState(null, '', '#' + n); show(n); }
  tabs.forEach(function (t, k) {
    t.addEventListener('click', function (e) { e.preventDefault(); go(t.getAttribute('data-tab')); });
    t.addEventListener('keydown', function (e) {
      var j = e.key === 'ArrowRight' ? (k + 1) % tabs.length : e.key === 'ArrowLeft' ? (k - 1 + tabs.length) % tabs.length : null;
      if (j === null) return; e.preventDefault(); history.replaceState(null, '', '#' + names[j]); show(names[j], true);
    });
  });
  root.querySelectorAll('[data-go]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); go(a.getAttribute('data-go')); document.querySelector('.acc-tabs').scrollIntoView({ behavior: 'smooth', block: 'start' }); }); });
  window.addEventListener('hashchange', function () { show(location.hash.slice(1)); });
  show(location.hash.slice(1));
  root.querySelectorAll('.pw-wrap .eye').forEach(function (b) {
    b.addEventListener('click', function () { var i = b.parentNode.querySelector('input'), s = i.type === 'password'; i.type = s ? 'text' : 'password'; b.textContent = s ? 'Hide' : 'Show'; b.setAttribute('aria-pressed', s ? 'true' : 'false'); });
  });
})();
</script>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
