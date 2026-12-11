<style>
.site-head{position:sticky;top:0;z-index:20;background:rgba(255,255,255,.94);backdrop-filter:blur(8px);border-bottom:1px solid var(--line)}
.site-head .wrap{display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:64px}
.site-head img{height:30px;width:auto}
.site-head nav{display:flex;gap:6px;align-items:center}
.site-head nav a{padding:10px 14px;border-radius:12px;font-weight:700;font-size:15px;color:var(--ink);text-decoration:none}
.site-head nav a:hover,.site-head nav a[aria-current]{background:var(--hibiscus-soft);color:var(--hibiscus-dark)}
.site-head nav a.cta{background:var(--hibiscus);color:#fff}
.site-head nav a.sicon{display:inline-flex;align-items:center;padding:10px}
.site-head nav a.cta:hover{background:var(--hibiscus-dark);color:#fff}
.site-foot{margin-top:72px;border-top:1px solid var(--line);padding:28px 0 40px;font-size:13.5px;color:var(--muted)}
.site-foot p{margin:6px 0}
.site-foot a{color:var(--muted)}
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
.btn.primary{background:var(--hibiscus);color:#fff}.btn.primary:hover{background:var(--hibiscus-dark);color:#fff}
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
.site-head nav a{white-space:nowrap}
a.rating-line{text-decoration:none}
.site-head .me{display:inline-flex;align-items:center;gap:8px}
.av{display:inline-grid;place-items:center;width:30px;height:30px;border-radius:50%;background:var(--hibiscus-soft);color:var(--hibiscus-dark);font-weight:800;font-size:14px}
.flash{margin:18px 0 0;padding:14px 18px;border-radius:14px;background:#E3F6EF;color:#0B5A43;font-weight:600}
.flash.error{background:#FFE8E8;color:#9B1C1C}
.stars{display:inline-flex;gap:2px;color:var(--hibiscus);vertical-align:-2px}
.stars svg{width:16px;height:16px}
.rating-line{display:inline-flex;align-items:center;gap:6px;font-size:13.5px;font-weight:700;color:var(--ink)}
.rating-line small{color:var(--muted);font-weight:600}
@media (max-width:560px){.hide-sm{display:none!important}.near h2{font-size:22px}.site-head nav a{padding:9px 10px;font-size:14px}.site-head img{height:26px}.cards{grid-template-columns:repeat(2,1fr);gap:12px}.card h3{font-size:15.5px}.card p{display:none}}
</style>
<header class="site-head">
  <div class="wrap">
    <a href="/" aria-label="inoutin home"><img src="<?= e(asset('assets/img/logo.svg')) ?>" alt="inoutin" width="128" height="34"></a>
    <nav aria-label="Main">
      <?php $me = \App\Core\Auth::user(); ?>
      <a href="/search" class="sicon" aria-label="Search"<?= str_starts_with((string) ($_SERVER['REQUEST_URI'] ?? ''), '/search') ? ' aria-current="page"' : '' ?>><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg></a>
      <a href="/destinations"<?= preg_match('~^/(destinations|things-to-do)~', (string) ($_SERVER['REQUEST_URI'] ?? '')) ? ' aria-current="page"' : '' ?>>Destinations</a>
      <?php if ($me): ?>
        <?php if (($me['role'] ?? '') === 'admin'): ?><a href="/admin" class="hide-sm"<?= str_starts_with((string) ($_SERVER['REQUEST_URI'] ?? ''), '/admin') ? ' aria-current="page"' : '' ?>>Admin</a><?php endif; ?>
        <a href="/account" class="me" title="Your account"<?= str_starts_with((string) ($_SERVER['REQUEST_URI'] ?? ''), '/account') ? ' aria-current="page"' : '' ?>><span class="av"><?= e(mb_strtoupper(mb_substr($me['display_name'], 0, 1))) ?></span><span class="hide-sm"><?= e(mb_substr($me['display_name'], 0, 14)) ?></span></a>
      <?php else: ?>
        <a href="/signin?next=<?= e(rawurlencode((string) ($_SERVER['REQUEST_URI'] ?? '/'))) ?>">Sign in</a>
      <?php endif; ?>
      <a href="/plan" class="cta">Plan a trip</a>
    </nav>
  </div>
</header>
<?php $flash = $flash ?? \App\Core\Session::takeFlash(); if ($flash): ?>
<div class="wrap"><p class="flash <?= e($flash[0]) ?>" role="status"><?= e($flash[1]) ?></p></div>
<?php endif; ?>
