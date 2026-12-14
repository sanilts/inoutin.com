<?php
/** @var string $content */
$title       = $title ?? 'inoutin';
$description = $description ?? 'inoutin is an AI trip planner for day outings and longer holidays.';
$canonical   = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'inoutin.com') . strtok($_SERVER['REQUEST_URI'] ?? '/', '?')
             . ((int) ($_GET['page'] ?? 1) > 1 ? '?page=' . (int) $_GET['page'] : ''); // later pages of a list are pages of their own
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<?php if (!empty($robots)): ?><meta name="robots" content="<?= e($robots) ?>">
<?php endif; ?>
<meta name="theme-color" content="#F0306E">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
<?php if (!empty($feed)): ?><link rel="alternate" type="application/rss+xml" title="inoutin blog" href="/blog/feed.xml">
<?php endif; ?>
<?php if (!is_console()): foreach (['google-site-verification' => 'google_site_verification', 'msvalidate.01' => 'bing_site_verification'] as $vName => $vKey): $vVal = trim((string) \App\Services\Settings::get($vKey)); if ($vVal !== '' && preg_match('/^[A-Za-z0-9_.-]{6,120}$/', $vVal)): ?><meta name="<?= $vName ?>" content="<?= e($vVal) ?>">
<?php endif; endforeach; endif; ?>
<meta property="og:site_name" content="inoutin">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e(\App\Services\Seo::base() . (!empty($ogImage) ? $ogImage : '/assets/img/og-image.png')) ?>">
<?php if (!empty($jsonld)): ?><?= \App\Services\Seo::script($jsonld) ?>
<?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<script>document.documentElement.className+=' js'</script>
<link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<style>
/* Fonts are self-hosted (no third-party font requests). Plus Jakarta Sans, SIL OFL 1.1 */
@font-face{font-family:"Plus Jakarta Sans";font-style:normal;font-weight:400;font-display:swap;src:url(/assets/fonts/plus-jakarta-sans-latin-400-normal.woff2) format("woff2")}
@font-face{font-family:"Plus Jakarta Sans";font-style:normal;font-weight:700;font-display:swap;src:url(/assets/fonts/plus-jakarta-sans-latin-700-normal.woff2) format("woff2")}
@font-face{font-family:"Plus Jakarta Sans";font-style:normal;font-weight:800;font-display:swap;src:url(/assets/fonts/plus-jakarta-sans-latin-800-normal.woff2) format("woff2")}
:root{
  --hibiscus:#F0306E; --hibiscus-btn:#E0245E; --hibiscus-dark:#C81E57; --hibiscus-soft:#FFE3EC;
  --ink:#0E1024; --muted:#5A5F7A; --line:#ECECF2; --bg:#FFFFFF; --bg-soft:#FFF7F9;
  --radius:20px; --font:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
}
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;padding:0}
body{font-family:var(--font);color:var(--ink);background:var(--bg);-webkit-font-smoothing:antialiased;line-height:1.5}
a{color:var(--hibiscus-dark)} a:hover{color:var(--hibiscus)}
img,svg{max-width:100%;display:block}
.wrap{width:min(1240px,100% - 40px);margin-inline:auto}
.sr-only{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}
input,select,textarea{min-width:0}
:focus-visible{outline:3px solid var(--hibiscus);outline-offset:3px;border-radius:6px}
/* scroll reveal: things slide up softly as they come into view (only with JavaScript, never in print) */
.js .rv{opacity:0;transform:translateY(26px);transition:opacity .75s cubic-bezier(.2,.8,.2,1) var(--rd,0s),transform .75s cubic-bezier(.2,.8,.2,1) var(--rd,0s)}
.js .rv.in{opacity:1;transform:none}
@media print{.js .rv{opacity:1!important;transform:none!important}}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}.js .rv{opacity:1;transform:none}}
</style>
</head>
<body>
<?= $content ?>
<script>
(function () {
  /* reveal on scroll: anything marked .rv, every card in a grid, and each child of [data-reveal] (staggered) */
  var els = [].slice.call(document.querySelectorAll('.rv, .cards > a, [data-reveal] > *'));
  els.forEach(function (el) {
    if (!el.classList.contains('rv')) el.classList.add('rv');
    var p = el.parentElement, i = p ? [].indexOf.call(p.children, el) : 0;
    if (!el.style.getPropertyValue('--rd')) el.style.setProperty('--rd', Math.min(i, 8) * 0.07 + 's');
  });
  if (!('IntersectionObserver' in window)) { els.forEach(function (el) { el.classList.add('in'); }); return; }
  var io = new IntersectionObserver(function (en) {
    en.forEach(function (x) { if (x.isIntersecting) { x.target.classList.add('in'); io.unobserve(x.target); } });
  }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
  els.forEach(function (el) { io.observe(el); });
})();
</script>
<?php if (!is_console() && !preg_match('#^/(admin|signin|signup|forgot|reset|account)(/|$)#', (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH))) { require APP_PATH . '/Views/partials/partner-script.php'; } ?>
<?php if (!is_console() && !\App\Services\Stats::skip()): ?>
<script>
/* inoutin visitor count: no cookies, no IP stored (see /privacy) */
(function () { try {
  var d = document, n = navigator, v = 0, vis = 0, last = Date.now(), hidden = d.visibilityState === 'hidden';
  function send(o, cb) {
    var b = JSON.stringify(o);
    if (!cb && n.sendBeacon) { n.sendBeacon('/s', new Blob([b], { type: 'application/json' })); return; }
    fetch('/s', { method: 'POST', body: b, headers: { 'Content-Type': 'application/json' }, keepalive: true, credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(cb || function () {}).catch(function () {});
  }
  function tick() { if (!hidden) vis += Date.now() - last; last = Date.now(); }
  function end() { tick(); if (v) send({ e: 'end', v: v, s: Math.round(vis / 1000) }); }
  d.addEventListener('visibilitychange', function () { var was = hidden; tick(); hidden = d.visibilityState === 'hidden'; if (hidden && !was) end(); });
  window.addEventListener('pagehide', end);
  send({ e: 'v', p: location.pathname + location.search, r: d.referrer, w: screen.width, l: n.language, x: <?= (int) http_response_code() ?> }, function (j) { v = (j && j.v) || 0; });
} catch (e) {} })();
</script>
<?php endif; ?>
</body>
</html>
