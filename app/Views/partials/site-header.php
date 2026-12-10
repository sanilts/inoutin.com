<style>
.site-head{position:sticky;top:0;z-index:20;background:rgba(255,255,255,.94);backdrop-filter:blur(8px);border-bottom:1px solid var(--line)}
.site-head .wrap{display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:64px}
.site-head img{height:30px;width:auto}
.site-head nav{display:flex;gap:6px;align-items:center}
.site-head nav a{padding:10px 14px;border-radius:12px;font-weight:700;font-size:15px;color:var(--ink);text-decoration:none}
.site-head nav a:hover,.site-head nav a[aria-current]{background:var(--hibiscus-soft);color:var(--hibiscus-dark)}
.site-head nav a.cta{background:var(--hibiscus);color:#fff}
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
.tag{align-self:flex-start;margin-top:6px;font-size:12px;font-weight:700;color:var(--hibiscus-dark);background:var(--hibiscus-soft);padding:3px 9px;border-radius:99px}
@media (max-width:560px){.site-head nav a{padding:9px 10px;font-size:14px}.site-head img{height:26px}.cards{grid-template-columns:repeat(2,1fr);gap:12px}.card h3{font-size:15.5px}.card p{display:none}}
</style>
<header class="site-head">
  <div class="wrap">
    <a href="/" aria-label="inoutin home"><img src="<?= e(asset('assets/img/logo.svg')) ?>" alt="inoutin" width="128" height="34"></a>
    <nav aria-label="Main">
      <a href="/destinations"<?= str_starts_with((string) ($_SERVER['REQUEST_URI'] ?? ''), '/destinations') ? ' aria-current="page"' : '' ?>>Destinations</a>
      <a href="/plan" class="cta">Plan a trip</a>
    </nav>
  </div>
</header>
