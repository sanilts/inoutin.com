<?php
/**
 * Two-panel layout for sign in, join, forgot and reset: a credited destination photo with what an account gives you,
 * and the form card. Set $authMode ('signin', 'signup', 'forgot', 'reset') before including; call $authEnd() after the form.
 */
require APP_PATH . '/Views/partials/site-header.php';
require APP_PATH . '/Views/partials/form-styles.php';
$ph = $authPhoto ?? null;
$side = [
    'signin' => ['Pick up where you left off', ['Your saved trips, ready to change', 'Reviews you have written', 'Plans with real travel times']],
    'signup' => ['Plan smarter. Travel better.', ['Free, with no payments taken here', 'Keep your trips in My trips', 'Review places you have been', 'Help other travellers choose well']],
    'forgot' => ['Back on the road in a minute', ['We email you a link that works for one hour', 'Your trips and reviews stay as they are']],
    'reset'  => ['Choose a new password', ['At least 10 characters', 'A phrase of a few words is easy to remember and hard to guess']],
][$authMode ?? 'signin'];
$ico = [
    'check' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
];
?>
<style>
.auth{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,1fr);gap:0;margin:26px auto 10px;min-height:min(720px,calc(100vh - 140px));border-radius:28px;overflow:hidden;background:#fff;border:1px solid var(--line);box-shadow:0 30px 60px -40px rgba(14,16,36,.35)}
.auth-art{position:relative;color:#fff;display:flex;flex-direction:column;justify-content:flex-end;padding:40px;background:linear-gradient(140deg,#F0306E,#7A2EA8 55%,#0E1024);isolation:isolate}
.auth-art img.bg{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:-2}
.auth-art::after{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(180deg,rgba(14,16,36,.05) 0%,rgba(14,16,36,.25) 40%,rgba(14,16,36,.82) 100%)}
.auth-art .brand{position:absolute;top:32px;left:40px;display:flex;align-items:center;gap:8px;font-weight:800;font-size:15px;letter-spacing:.02em;text-shadow:0 1px 8px rgba(0,0,0,.35)}
.auth-art h2{margin:0 0 16px;font-size:clamp(28px,3vw,40px);line-height:1.08;letter-spacing:-.03em;max-width:440px;text-shadow:0 2px 18px rgba(0,0,0,.3)}
.auth-art ul{list-style:none;margin:0 0 26px;padding:0;display:grid;gap:10px}
.auth-art li{display:flex;align-items:center;gap:10px;font-size:16px;font-weight:600}
.auth-art li span{width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.2);backdrop-filter:blur(6px);display:grid;place-items:center;flex:none}
.auth-art .place{display:flex;justify-content:space-between;align-items:flex-end;gap:14px;font-size:12.5px;color:rgba(255,255,255,.85);border-top:1px solid rgba(255,255,255,.25);padding-top:14px}
.auth-art .place a{color:#fff;font-weight:700;text-decoration:none}
.auth-art .place a:hover{text-decoration:underline}
.auth-art .place small{font-size:11.5px;text-align:right;max-width:55%}
.auth-art .place small a{font-weight:500;text-decoration:underline}
.auth-main{display:flex;align-items:center;justify-content:center;padding:44px clamp(24px,5vw,64px)}
.auth-card{width:100%;max-width:420px}
.auth-card h1{margin:0 0 6px;font-size:clamp(30px,3.2vw,38px);letter-spacing:-.035em;line-height:1.08}
.auth-card .lead{margin:0 0 26px;color:var(--muted);font-size:16px}
.auth-card .field label{display:flex;justify-content:space-between;align-items:baseline;gap:10px}
.auth-card .field label a{font-size:13.5px;font-weight:700;color:var(--hibiscus-dark);text-decoration:none}
.auth-card .field label a:hover{text-decoration:underline}
.inp{position:relative}
.inp > svg{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#8A8DA6;pointer-events:none}
.auth-card .field .inp input{padding-left:44px;height:52px;border-radius:14px;background:#FAFAFC}
.auth-card .field .inp input:focus{background:#fff}
.inp .eye{position:absolute;right:6px;top:50%;transform:translateY(-50%);border:0;background:none;padding:8px 10px;border-radius:10px;cursor:pointer;color:#5A5E78;font:inherit;font-size:13px;font-weight:700}
.inp .eye:hover{background:#F1F2F7;color:var(--ink)}
.inp.has-eye input{padding-right:64px}
.auth-card .btn.primary{width:100%;min-height:52px;font-size:16.5px;border-radius:14px;margin-top:6px}
.auth-card .btn.ghost{width:100%;min-height:50px;border-radius:14px}
.auth-alert{display:flex;gap:10px;align-items:flex-start;background:#FFF1F1;color:#9B1C1C;border:1px solid #F7CACA;border-radius:14px;padding:12px 14px;font-size:14.5px;font-weight:600;margin:0 0 18px}
.auth-ok{background:#ECFBF4;color:#0B5A43;border-color:#BFEBD6}
.or{display:flex;align-items:center;gap:12px;margin:22px 0 14px;color:var(--muted);font-size:13.5px;font-weight:600}
.or::before,.or::after{content:"";flex:1;height:1px;background:var(--line)}
.trust{display:flex;flex-wrap:wrap;justify-content:center;gap:6px 16px;margin:22px 0 0;font-size:12.5px;color:var(--muted);font-weight:600}
.trust span{display:inline-flex;align-items:center;gap:5px}
.trust svg{color:#1F9D57}
.meter{display:flex;gap:4px;margin-top:8px}
.meter i{flex:1;height:5px;border-radius:9px;background:#E7E8EF;transition:background .2s}
.meter[data-s="1"] i:nth-child(-n+1){background:#E5484D}
.meter[data-s="2"] i:nth-child(-n+2){background:#F5A524}
.meter[data-s="3"] i:nth-child(-n+3){background:#3DA35D}
.meter[data-s="4"] i{background:#1F9D57}
.checks{background:#FAFAFC;border:1px solid var(--line);border-radius:14px;padding:12px 14px 4px;margin:4px 0 6px}
.checks .check{font-size:14px}
@media (max-width:900px){
  .auth{grid-template-columns:minmax(0,1fr);min-height:0;margin-top:16px;border-radius:22px}
  .auth-art{min-height:210px;padding:22px 22px 18px}
  .auth-art .brand{top:18px;left:22px}
  .auth-art h2{font-size:26px;margin:0 0 6px}
  .auth-art ul{display:none}
  .auth-art .place{padding-top:10px}
  .auth-main{padding:28px 20px 30px}
}
@media (max-width:480px){.auth{border-radius:0;border-left:0;border-right:0;margin-left:-20px;margin-right:-20px}}
</style>
<main class="wrap">
<div class="auth">
  <aside class="auth-art" aria-label="Why join inoutin">
    <?php if ($ph): ?><img class="bg" src="/media/d/<?= (int) $ph['id'] ?>" alt="" decoding="async" fetchpriority="high"><?php endif; ?>
    <div class="brand"><img src="/assets/img/logo-white.svg" alt="inoutin" height="26"></div>
    <h2><?= e($side[0]) ?></h2>
    <ul><?php foreach ($side[1] as $li): ?><li><span><?= $ico['check'] ?></span><?= e($li) ?></li><?php endforeach; ?></ul>
    <?php if ($ph): ?>
      <div class="place">
        <a href="/destinations/<?= e($ph['country_slug']) ?>/<?= e($ph['slug']) ?>"><?= e($ph['name']) ?>, <?= e($ph['country']) ?></a>
        <small>Photo: <?= e(mb_substr(strip_tags((string) $ph['image_author']), 0, 60) ?: 'Wikimedia Commons') ?>, <?php if ($ph['image_license_url']): ?><a href="<?= e($ph['image_license_url']) ?>" target="_blank" rel="noopener nofollow license"><?= e($ph['image_license']) ?></a><?php else: ?><?= e($ph['image_license']) ?><?php endif; ?></small>
      </div>
    <?php endif; ?>
  </aside>
  <section class="auth-main">
    <div class="auth-card">
<?php
$authEnd = static function (): void { ?>
      <p class="trust"><span><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>Secure sign-in</span><span><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Free to use</span><span><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>No payments taken here</span></p>
    </div>
  </section>
</div>
</main>
<script>
document.querySelectorAll('.inp .eye').forEach(function (b) {
  b.addEventListener('click', function () {
    var i = b.parentNode.querySelector('input'), show = i.type === 'password';
    i.type = show ? 'text' : 'password';
    b.textContent = show ? 'Hide' : 'Show';
    b.setAttribute('aria-pressed', show ? 'true' : 'false');
    i.focus();
  });
});
document.querySelectorAll('[data-meter]').forEach(function (i) {
  var m = document.getElementById(i.getAttribute('data-meter')), t = document.getElementById(i.getAttribute('data-meter') + '-t');
  var words = ['', 'Too short', 'Fair', 'Good', 'Strong'];
  i.addEventListener('input', function () {
    var v = i.value, s = 0;
    if (v.length >= 1) s = 1;
    if (v.length >= 10) s = 2;
    if (v.length >= 10 && /[a-z]/i.test(v) && (/\d/.test(v) || /[^a-z0-9]/i.test(v))) s = 3;
    if (v.length >= 14 && /[a-z]/.test(v) && /[A-Z0-9]/.test(v) && /[^a-z0-9]/i.test(v)) s = 4;
    if (v.length >= 20) s = Math.max(s, 3);
    m.setAttribute('data-s', s);
    t.textContent = v ? words[s] + (v.length < 10 ? ': ' + (10 - v.length) + ' more character' + (10 - v.length === 1 ? '' : 's') : '') : 'At least 10 characters.';
  });
});
</script>
<?php require APP_PATH . '/Views/partials/site-footer.php';
};
$icon = [
    'mail' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>',
    'lock' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>',
    'user' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>',
];
