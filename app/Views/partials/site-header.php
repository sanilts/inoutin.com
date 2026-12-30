<style>
.site-head{position:sticky;top:0;z-index:40;background:rgba(255,255,255,.96);backdrop-filter:blur(8px);border-bottom:1px solid var(--line)}
.site-head .wrap{display:flex;align-items:center;gap:8px;min-height:68px}
.site-head .logo{flex:none;display:block;margin-right:14px}
.site-head .logo img{height:32px;width:auto}
.site-head .logo.festive{position:relative;line-height:0}
.site-head .logo .nyhat{position:absolute;left:10%;top:-42%;width:25%;height:auto;transform:rotate(-16deg);transform-origin:20% 90%;filter:drop-shadow(0 2px 2px rgba(14,16,36,.25));pointer-events:none;animation:hatbob 3.2s ease-in-out infinite}
.site-head .logo:hover .nyhat{animation-duration:.8s}
@keyframes hatbob{50%{transform:rotate(-10deg)}}
.site-head .logo .spark{animation:spark 1.8s ease-in-out infinite}.site-head .logo .spark+.spark{animation-delay:-.9s}
@keyframes spark{50%{opacity:.1}}
@media (prefers-reduced-motion:reduce){.site-head .logo .nyhat,.site-head .logo .spark{animation:none}}
.site-head nav{display:flex;gap:4px;align-items:center}
.site-head nav.main{flex:1}
.site-head nav a,.site-head .mmbtn{display:inline-flex;align-items:center;gap:6px;padding:10px 14px;border-radius:12px;border:0;background:none;font:inherit;font-weight:700;font-size:15px;color:var(--ink);text-decoration:none;white-space:nowrap;cursor:pointer}
.site-head nav a:hover,.site-head nav a[aria-current],.site-head .mmbtn:hover,.site-head .mmbtn[aria-expanded="true"]{background:var(--hibiscus-soft);color:var(--hibiscus-dark)}
.site-head .mmbtn svg.chev{width:14px;height:14px;transition:transform .2s}
.site-head .mmbtn[aria-expanded="true"] svg.chev{transform:rotate(180deg)}
.site-head nav a.cta{background:var(--hibiscus-btn);color:#fff;padding:11px 18px}
.site-head nav a.cta:hover{background:var(--hibiscus-dark);color:#fff}
.site-head nav a.sicon{padding:10px}
.site-head .burger{display:none;padding:10px}
.site-head .burger svg,.site-head nav a.sicon svg{width:22px;height:22px}
.mm{position:absolute;left:0;right:0;top:100%;background:#fff;border-bottom:1px solid var(--line);box-shadow:0 30px 60px -30px rgba(14,16,36,.35);max-height:calc(100vh - 68px);max-height:calc(100dvh - 68px);overflow-y:auto}
.mm[hidden]{display:none}
.site-head .mm .in{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(0,1fr);gap:36px;padding:26px 0 30px;align-items:start;min-height:0}
.mm h3{margin:0 0 12px;font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.07em;color:var(--muted)}
.mm .tiles{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.mm .tile{position:relative;display:block;aspect-ratio:4/3;border-radius:18px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/34% no-repeat;color:#fff;text-decoration:none}
.mm .tile img{width:100%;height:100%;object-fit:cover;transition:transform .5s}
.mm .tile:hover img{transform:scale(1.06)}
.mm .tile span{position:absolute;inset:auto 0 0 0;padding:28px 12px 10px;background:linear-gradient(transparent,rgba(14,16,36,.78));display:flex;flex-direction:column;line-height:1.2}
.mm .tile b{font-size:16px}
.mm .tile small{font-size:12.5px;opacity:.85;font-weight:600}
.mm .clist{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:1fr 1fr;gap:4px 10px}
.mm .clist a{display:flex;align-items:center;gap:10px;padding:7px 8px;border-radius:12px;text-decoration:none;color:var(--ink);font-weight:700;font-size:14.5px;min-width:0}
.mm .clist a:hover{background:var(--bg-soft);color:var(--hibiscus-dark)}
.mm .clist i{flex:none;width:36px;height:36px;border-radius:50%;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/60% no-repeat}
.mm .clist img{width:100%;height:100%;object-fit:cover}
.mm .clist span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.mm .clist small{display:block;font-weight:600;color:var(--muted);font-size:12px}
.mm .allc{display:inline-flex;margin-top:12px;font-weight:800;color:var(--hibiscus-dark);text-decoration:none}
.mm .promo{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-top:18px;padding:16px 18px;border-radius:18px;background:var(--bg-soft);border:1px solid #F6D3DF}
.mm .promo b{display:block;font-size:15.5px}
.mm .promo span{font-size:13.5px;color:var(--muted)}
.mm .promo a{flex:none;display:inline-flex;align-items:center;min-height:44px;padding:0 16px;border-radius:12px;background:var(--hibiscus-btn);color:#fff;font-weight:800;text-decoration:none}
.mm .promo a:hover{background:var(--hibiscus-dark)}
.mm .links{display:none}
.mm-dim{position:fixed;inset:68px 0 0 0;z-index:30;background:rgba(14,16,36,.32)}
.mm-dim[hidden]{display:none}
@media (max-width:400px){
  .site-head .wrap{gap:2px}
  .site-head .logo{margin-right:auto}
  .site-head .logo img{height:24px!important}
  .site-head nav{gap:2px}
  .site-head nav a.cta{padding:9px 12px!important;font-size:13.5px!important}
  .site-head nav a.sicon,.site-head .burger{padding:9px}
  .site-head nav a.sicon svg,.site-head .burger svg{width:21px;height:21px;flex:none}
}
@media (max-width:900px){
  .site-head nav.main,.site-head nav .hide-md{display:none}
  .site-head .wrap{justify-content:space-between}
  .site-head .burger{display:inline-flex}
  .site-head .mm .in{grid-template-columns:1fr;gap:24px;padding:18px 0 28px}
  .mm .tiles{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;margin-inline:-20px;padding:0 20px;scrollbar-width:none}
  .mm .tile{flex:none;width:62%;max-width:260px;scroll-snap-align:start}
  .mm .links{display:flex;flex-direction:column;order:2}
  .mm .cn{order:3}
  .mm .links a{display:flex;align-items:center;justify-content:space-between;min-height:52px;padding:0 6px;font-weight:800;font-size:17px;color:var(--ink);text-decoration:none;border-bottom:1px solid var(--line)}
  .mm .links a:hover{color:var(--hibiscus-dark)}
}
.crumbs{display:flex;flex-wrap:wrap;gap:6px;font-size:14px;color:var(--muted);margin:22px 0 6px}
.crumbs a{color:var(--muted);text-decoration:none}.crumbs a:hover{color:var(--hibiscus-dark);text-decoration:underline}
.cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:18px}
.card{display:flex;flex-direction:column;border:1px solid var(--line);border-radius:20px;overflow:hidden;background:#fff;text-decoration:none;color:var(--ink);transition:transform .2s,box-shadow .2s}
.card:hover{transform:translateY(-3px);box-shadow:0 14px 30px -18px rgba(14,16,36,.35);color:var(--ink)}
.ph{position:relative;aspect-ratio:4/3;background:var(--hibiscus-soft);overflow:hidden}
.ph img{width:100%;height:100%;object-fit:cover;transition:transform .5s}
.card:hover .ph img{transform:scale(1.04)}
.ph.noimg::after{content:"";position:absolute;inset:0;background:url(/assets/img/symbol.svg) center/38% no-repeat;opacity:.35}
.ph .rank{position:absolute;top:10px;left:10px;background:#fff;color:var(--ink);font-weight:800;font-size:13px;padding:4px 9px;border-radius:99px}
.card .body{padding:14px 16px 16px;display:flex;flex-direction:column;gap:4px}
.card h3{margin:0;font-size:18px;letter-spacing:-.01em}
.card p{margin:0;font-size:14px;color:var(--muted);line-height:1.4}
.tag{align-self:flex-start;margin-top:6px;font-size:12px;font-weight:700;color:var(--hibiscus-dark);background:var(--hibiscus-soft);padding:3px 9px;border-radius:8px;line-height:1.35}
.dhead{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:36px;align-items:start;margin-top:8px}
.dphoto{border-radius:24px;overflow:hidden;background:var(--hibiscus-soft);aspect-ratio:4/3}
.dphoto img{width:100%;height:100%;object-fit:cover}
.dphoto.noimg{background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/30% no-repeat}
details.credits{margin:8px 2px 0;font-size:12.5px;color:var(--muted)}
details.credits summary{cursor:pointer;width:max-content}
details.credits ol{margin:6px 0 0;padding-left:18px;line-height:1.6}
details.credits a{color:var(--muted)}
.credit{margin:8px 2px 0;font-size:12.5px;color:var(--muted)}
.credit a{color:var(--muted)}
.dinfo h1{margin:0;font-size:clamp(34px,4.6vw,52px);letter-spacing:-.035em;line-height:1.05}
.dinfo .sub{margin:8px 0 0;color:var(--muted);font-size:17px}
.dinfo .summary{margin:20px 0 0;font-size:17px;line-height:1.65}
.dinfo .src{margin:8px 0 0;font-size:12.5px;color:var(--muted)}
.facts{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0 0}
.facts span,.facts a{font-size:13.5px;font-weight:700;padding:6px 12px;border-radius:99px;background:#F4F4F8;color:var(--ink);text-decoration:none}
.facts a:hover{background:var(--hibiscus-soft);color:var(--hibiscus-dark)}
.actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:24px}
.btn{display:inline-flex;align-items:center;min-height:50px;padding:0 22px;border-radius:16px;font-weight:800;text-decoration:none;font-size:16px}
.btn.primary{background:var(--hibiscus-btn);color:#fff}.btn.primary:hover{background:var(--hibiscus-dark);color:#fff}
.btn.ghost{border:2px solid var(--line);color:var(--ink)}.btn.ghost:hover{border-color:var(--hibiscus);color:var(--hibiscus-dark)}
.near{margin-top:56px}
.near h2{margin:0 0 16px;font-size:26px;letter-spacing:-.02em}
.near .more{display:inline-block;margin-top:16px;font-weight:800;color:var(--hibiscus-dark)}
.sechead{display:flex;align-items:baseline;justify-content:space-between;gap:4px 16px;flex-wrap:wrap;margin:0 0 16px}
.sechead h2{margin:0}
.sechead a{font-weight:800;color:var(--hibiscus-dark);text-decoration:none}
@media (max-width:820px){.dhead{grid-template-columns:1fr;gap:22px}}
.chead{padding:6px 0 20px}
.chead h1{margin:0;font-size:clamp(32px,4.6vw,50px);letter-spacing:-.035em;line-height:1.08}
.chead p{margin:10px 0 0;color:var(--muted);font-size:17px}
.filters{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0 24px}
.filters a{padding:9px 15px;border-radius:99px;border:1px solid var(--line);font-weight:700;font-size:14px;color:var(--ink);text-decoration:none;min-height:40px;display:inline-flex;align-items:center;gap:6px}
.filters a small{color:var(--muted);font-weight:600}
.filters a:hover{border-color:var(--hibiscus)}
.filters a[aria-current]{background:var(--ink);border-color:var(--ink);color:#fff}
.filters a[aria-current] small{color:#C9CBD6}
@media (max-width:560px){.filters{flex-wrap:nowrap;overflow-x:auto;margin-inline:-20px;padding:0 20px 4px;scrollbar-width:none}.filters a{flex:none}}
.badge{display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:800;color:#0B6B4F;background:#E3F6EF;padding:3px 9px;border-radius:99px}
.ph .badge{position:absolute;bottom:10px;left:10px}
.pager{display:flex;gap:8px;justify-content:center;margin-top:28px}
.pager a,.pager span{min-width:44px;min-height:44px;display:inline-flex;align-items:center;justify-content:center;padding:0 14px;border-radius:12px;border:1px solid var(--line);font-weight:700;text-decoration:none;color:var(--ink)}
.pager span{background:var(--ink);color:#fff;border-color:var(--ink)}
[id]{scroll-margin-top:84px}
a.rating-line{text-decoration:none}
.site-head .me{display:inline-flex;align-items:center;gap:8px}
.av{display:inline-grid;place-items:center;width:30px;height:30px;border-radius:50%;background:var(--hibiscus-soft);color:var(--hibiscus-dark);font-weight:800;font-size:14px}
.flash{margin:18px 0 0;padding:14px 18px;border-radius:14px;background:#E3F6EF;color:#0B5A43;font-weight:600}
.flash.error{background:#FFE8E8;color:#9B1C1C}
.stars{display:inline-flex;gap:2px;color:var(--hibiscus);vertical-align:-2px}
.stars svg{width:16px;height:16px}
.rating-line{display:inline-flex;align-items:center;gap:6px;font-size:13.5px;font-weight:700;color:var(--ink)}
.rating-line small{color:var(--muted);font-weight:600}
@media (max-width:560px){.hide-sm{display:none!important}.near h2{font-size:22px}.site-head nav a.cta{padding:10px 14px;font-size:14px}.site-head .logo img{height:28px}.cards{grid-template-columns:repeat(2,1fr);gap:12px}.card h3{font-size:15.5px}.card p{display:none}}
</style>
<?php
$me = \App\Core\Auth::user();
$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$navData = \App\Services\NavMenu::data();
$navPlaces = array_slice($navData['places'], 0, 6);
$navCountries = $navData['countries'];
$myCc = \App\Services\Locale::country();
if ($myCc !== null && isset($navData['all'][$myCc])) {
    $navMine = array_values(array_filter($navCountries, static fn($c) => $c['name'] === $navData['all'][$myCc]));
    if ($navMine) {
        $navCountries = array_merge($navMine, array_values(array_filter($navCountries, static fn($c) => $c['name'] !== $navData['all'][$myCc])));
    }
}
$navCountries = array_slice($navCountries, 0, 8);
$here = static fn(string $p) => str_starts_with($uri, $p) ? ' aria-current="page"' : '';
$nyHat = ((int) date('n') === 12 && (int) date('j') >= 26) || ((int) date('n') === 1 && (int) date('j') <= 6);
$chev = '<svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
?>
<header class="site-head" id="sitehead">
  <div class="wrap">
    <a class="logo<?= $nyHat ? ' festive' : '' ?>" href="/" aria-label="inoutin home"><img src="<?= e(asset('assets/img/logo.svg')) ?>" alt="inoutin" width="128" height="34"><?php if ($nyHat): ?><svg class="nyhat" viewBox="0 0 60 48" aria-hidden="true" focusable="false"><defs><linearGradient id="nh-p" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FF5C92"/><stop offset="1" stop-color="#B01049"/></linearGradient><linearGradient id="nh-g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFE9A0"/><stop offset="1" stop-color="#E0A92C"/></linearGradient><linearGradient id="nh-w" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff"/><stop offset="1" stop-color="#D9DCE6"/></linearGradient><clipPath id="nh-c"><path d="M29 6 L 47 42 L 11 42 Z"/></clipPath></defs><g clip-path="url(#nh-c)"><rect x="0" y="0" width="60" height="48" fill="url(#nh-p)"/><path d="M2 20 H 58 V 25 H 2 Z" fill="url(#nh-g)"/><path d="M2 31 H 58 V 36 H 2 Z" fill="url(#nh-g)"/><path d="M21 7 C 24 17, 26 29, 26 42" stroke="#fff" stroke-width="2" opacity=".2" fill="none"/></g><rect x="8" y="38.5" width="42" height="8" rx="4" fill="url(#nh-w)" stroke="#C9CCD8" stroke-width=".7"/><circle cx="29" cy="5" r="5" fill="url(#nh-g)" stroke="#C08A14" stroke-width=".7"/><g fill="#FFE9A0"><circle class="spark" cx="53" cy="13" r="1.9"/><circle class="spark" cx="5" cy="27" r="1.5"/></g></svg><?php endif; ?></a>
    <nav class="main" aria-label="Main">
      <a href="/destinations" class="mmbtn" id="mm-open" aria-expanded="false" aria-controls="mm"<?= preg_match('~^/(destinations|things-to-do)~', $uri) ? ' aria-current="page"' : '' ?>>Destinations<?= $chev ?></a>
      <a href="/plan/nearby"<?= $here('/plan/nearby') ?>>Day out near me</a>
      <?php if (\App\Services\Flights::enabled()): ?><a href="/flights"<?= $here('/flights') ?>>Flights</a><?php endif; ?>
      <a href="/blog"<?= str_starts_with($uri, '/blog') ? ' aria-current="page"' : '' ?>>Blog</a>
    </nav>
    <nav aria-label="Account">
      <a href="/search" class="sicon" aria-label="Search"<?= $here('/search') ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg></a>
      <?php if ($me): ?>
        <?php if (in_array($me['role'] ?? '', ['writer', 'editor', 'admin'], true)): ?><a href="<?= e(console_home()) ?>" class="hide-md">Console</a><?php endif; ?>
        <a href="/account" class="me hide-md" title="Your account"<?= $here('/account') ?>><span class="av"><?= e(mb_strtoupper(mb_substr($me['display_name'], 0, 1))) ?></span><span><?= e(mb_substr($me['display_name'], 0, 14)) ?></span></a>
      <?php else: ?>
        <a href="/signin?next=<?= e(rawurlencode($uri)) ?>" class="hide-md">Sign in</a>
      <?php endif; ?>
      <a href="/plan" class="cta">Plan a trip</a>
      <button type="button" class="mmbtn burger" id="mm-burger" aria-expanded="false" aria-controls="mm" aria-label="Menu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
    </nav>
  </div>
  <div class="mm" id="mm" hidden>
    <div class="wrap in">
      <div>
        <?php if ($navPlaces): ?>
          <h3>Popular destinations</h3>
          <div class="tiles">
            <?php foreach ($navPlaces as $np): ?>
              <a class="tile" href="<?= e($np['url']) ?>"><img src="<?= e($np['img']) ?>" alt="" loading="lazy" decoding="async" width="300" height="225" onerror="this.remove()"><span><b><?= e($np['name']) ?></b><small><?= e($np['country']) ?></small></span></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="promo"><div><b>Not sure where to go?</b><span>Tell us your days and who is going. We plan the rest, free.</span></div><a href="/plan">Plan a trip</a></div>
      </div>
      <div class="cn">
        <?php if ($navCountries): ?>
          <h3>Explore by country</h3>
          <ul class="clist">
            <?php foreach ($navCountries as $nc): ?>
              <li><a href="<?= e($nc['url']) ?>"><i><?php if ($nc['img']): ?><img src="<?= e($nc['img']) ?>?s=s" alt="" loading="lazy" decoding="async" width="36" height="36" onerror="this.remove()"><?php endif; ?></i><span><?= e($nc['name']) ?><small><?= (int) $nc['count'] ?> <?= $nc['count'] === 1 ? 'place' : 'places' ?></small></span></a></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <a class="allc" href="/destinations">See all destinations &rarr;</a>
      </div>
      <div class="links">
        <a href="/destinations">All destinations<span aria-hidden="true">&rsaquo;</span></a>
        <a href="/plan/nearby">Day out near me<span aria-hidden="true">&rsaquo;</span></a>
        <?php if (\App\Services\Flights::enabled()): ?><a href="/flights">Flights<span aria-hidden="true">&rsaquo;</span></a><?php endif; ?>
        <a href="/blog">Travel blog<span aria-hidden="true">&rsaquo;</span></a>
        <a href="/search">Search<span aria-hidden="true">&rsaquo;</span></a>
        <?php $hl = \App\Services\Locale::current(); ?>
        <a href="#" data-locale-open><?= e((\App\Services\Locale::countryName($hl['country']) ?? $hl['country'] ?? 'Anywhere') . ' · ' . $hl['currency']) ?><span aria-hidden="true"><?= \App\Services\Locale::flag($hl['country']) ?></span></a>
        <?php if ($me): ?>
          <a href="/account">My account and trips<span aria-hidden="true">&rsaquo;</span></a>
          <?php if (in_array($me['role'] ?? '', ['writer', 'editor', 'admin'], true)): ?><a href="<?= e(console_home()) ?>">Console<span aria-hidden="true">&rsaquo;</span></a><?php endif; ?>
        <?php else: ?>
          <a href="/signin?next=<?= e(rawurlencode($uri)) ?>">Sign in<span aria-hidden="true">&rsaquo;</span></a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>
<div class="mm-dim" id="mm-dim" hidden></div>
<script>
(function () {
  var mm = document.getElementById('mm'), dim = document.getElementById('mm-dim'), head = document.getElementById('sitehead');
  var btns = [document.getElementById('mm-open'), document.getElementById('mm-burger')], opener = null, t = null;
  if (!mm) return;
  function set(open, by) {
    mm.hidden = !open; dim.hidden = !open;
    btns.forEach(function (b) { if (b) b.setAttribute('aria-expanded', String(open && b === by)); });
    if (open) opener = by; else if (opener && by === 'esc') opener.focus();
  }
  btns.forEach(function (b) {
    if (!b) return;
    b.addEventListener('click', function (e) { e.preventDefault(); clearTimeout(t); set(mm.hidden || opener !== b, b); });
  });
  var hov = window.matchMedia('(hover:hover) and (min-width:901px)'), trig = btns[0];
  trig.addEventListener('mouseenter', function () { if (!hov.matches) return; clearTimeout(t); t = setTimeout(function () { set(true, trig); }, 120); });
  head.addEventListener('mouseleave', function () { if (!hov.matches || opener !== trig) return; clearTimeout(t); t = setTimeout(function () { set(false); }, 250); });
  head.addEventListener('mouseenter', function () { clearTimeout(t); });
  dim.addEventListener('click', function () { set(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !mm.hidden) set(false, 'esc'); });
  window.addEventListener('resize', function () { if (!mm.hidden && opener === trig && !hov.matches) set(false); });
})();
</script>
<?php $flash = $flash ?? \App\Core\Session::takeFlash(); if ($flash): ?>
<div class="wrap"><p class="flash <?= e($flash[0]) ?>" role="status"><?= e($flash[1]) ?></p></div>
<?php endif; ?>
