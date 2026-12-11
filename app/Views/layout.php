<?php
/** @var string $content */
$title       = $title ?? 'inoutin';
$description = $description ?? 'inoutin is an AI trip planner for day outings and longer holidays.';
$canonical   = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'inoutin.com') . strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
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
<meta property="og:type" content="website">
<meta property="og:site_name" content="inoutin">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e(\App\Services\Seo::base() . (!empty($ogImage) ? $ogImage : '/assets/img/og-image.png')) ?>">
<?php if (!empty($jsonld)): ?><?= \App\Services\Seo::script($jsonld) ?>
<?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<style>
/* Fonts are self-hosted (no third-party font requests). Plus Jakarta Sans, SIL OFL 1.1 */
@font-face{font-family:"Plus Jakarta Sans";font-style:normal;font-weight:400;font-display:swap;src:url(/assets/fonts/plus-jakarta-sans-latin-400-normal.woff2) format("woff2")}
@font-face{font-family:"Plus Jakarta Sans";font-style:normal;font-weight:700;font-display:swap;src:url(/assets/fonts/plus-jakarta-sans-latin-700-normal.woff2) format("woff2")}
@font-face{font-family:"Plus Jakarta Sans";font-style:normal;font-weight:800;font-display:swap;src:url(/assets/fonts/plus-jakarta-sans-latin-800-normal.woff2) format("woff2")}
:root{
  --hibiscus:#F0306E; --hibiscus-dark:#C81E57; --hibiscus-soft:#FFE3EC;
  --ink:#0E1024; --muted:#5A5F7A; --line:#ECECF2; --bg:#FFFFFF; --bg-soft:#FFF7F9;
  --radius:20px; --font:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
}
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;padding:0}
body{font-family:var(--font);color:var(--ink);background:var(--bg);-webkit-font-smoothing:antialiased;line-height:1.5}
a{color:var(--hibiscus-dark)} a:hover{color:var(--hibiscus)}
img,svg{max-width:100%;display:block}
.wrap{width:min(1120px,100% - 40px);margin-inline:auto}
:focus-visible{outline:3px solid var(--hibiscus);outline-offset:3px;border-radius:6px}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}}
</style>
</head>
<body>
<?= $content ?>
<?php require APP_PATH . '/Views/partials/partner-script.php'; ?>
</body>
</html>
