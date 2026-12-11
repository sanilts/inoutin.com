<?php
/** @var array $menu @var array $reviews @var ?array $local */
require APP_PATH . '/Views/partials/site-header.php';
$places = $menu['places'] ?? [];
$things = $menu['things'] ?? [];
$countries = $menu['countries'] ?? [];
$tot = $menu['totals'] ?? [];
// hero: five landmark photos when there are enough, otherwise places; the sights row never repeats them
$enough = count($things) >= 9;
$hero = array_slice($enough ? $things : array_merge($things, array_slice($places, 5)), 0, 5);
$popular = array_slice($places, 0, 5);
$sights = $enough ? array_slice($things, 5, 8) : $things;
$dayPic = $places[5]['img'] ?? ($places[0]['img'] ?? null);
$n = static fn($v) => number_format((int) $v);
$months = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Aug', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec'];
?>
<style>
.home section{margin-top:84px}
.home .hd{display:flex;align-items:flex-end;justify-content:space-between;gap:8px 20px;flex-wrap:wrap;margin-bottom:20px}
.home .hd h2{margin:0;font-size:clamp(26px,3.2vw,36px);letter-spacing:-.03em;line-height:1.1}
.home .hd p{margin:6px 0 0;color:var(--muted);font-size:16.5px}
.home .hd a{font-weight:800;color:var(--hibiscus-dark);text-decoration:none;white-space:nowrap}
.home .hd a:hover{text-decoration:underline}
/* hero */
.hero2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.05fr);gap:48px;align-items:center;padding:44px 0 8px}
.hero2 .eyebrow{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:99px;background:var(--hibiscus-soft);color:var(--hibiscus-dark);font-weight:800;font-size:14px}
.hero2 .eyebrow i{width:8px;height:8px;border-radius:50%;background:var(--hibiscus)}
.hero2 h1{margin:18px 0 0;font-size:clamp(40px,5.4vw,66px);line-height:1.02;letter-spacing:-.045em}
.hero2 h1 em{font-style:normal;color:var(--hibiscus)}
.hero2 .lead{margin:18px 0 0;font-size:clamp(17px,1.6vw,19.5px);color:var(--muted);max-width:520px;line-height:1.55}
.hsearch{display:flex;gap:8px;margin-top:28px;padding:8px;border-radius:22px;background:#fff;border:2px solid var(--line);box-shadow:0 18px 40px -24px rgba(14,16,36,.35);max-width:560px}
.hsearch:focus-within{border-color:var(--hibiscus)}
.hsearch svg{flex:none;width:22px;height:22px;margin:14px 0 0 12px;color:var(--muted)}
.hsearch input{flex:1;min-width:0;border:0;outline:0;font:inherit;font-size:17px;padding:12px 4px;background:none;color:var(--ink)}
.hsearch button{flex:none;border:0;border-radius:16px;background:var(--ink);color:#fff;font:inherit;font-weight:800;font-size:16px;padding:0 22px;min-height:52px;cursor:pointer}
.hsearch button:hover{background:#262A4D}
.hero2 .acts{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
.hero2 .stats{display:flex;flex-wrap:wrap;gap:8px 26px;margin-top:30px}
.hero2 .stats b{display:block;font-size:26px;letter-spacing:-.02em}
.hero2 .stats span{font-size:14px;color:var(--muted);font-weight:600}
.collage{position:relative;display:grid;grid-template-columns:1.1fr 1fr 1fr;grid-template-rows:repeat(4,128px);gap:12px}
.collage a{position:relative;display:block;border-radius:24px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/34% no-repeat;box-shadow:0 18px 40px -26px rgba(14,16,36,.5);animation:pop .7s cubic-bezier(.2,.8,.2,1) both}
.collage a img{width:100%;height:100%;object-fit:cover;transition:transform .6s}
.collage a:hover img{transform:scale(1.06)}
.collage a span{position:absolute;left:10px;bottom:10px;max-width:calc(100% - 20px);background:rgba(255,255,255,.94);color:var(--ink);font-weight:800;font-size:13px;padding:6px 10px;border-radius:10px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.collage a:nth-child(1){grid-column:1;grid-row:1/4;animation-delay:.05s}
.collage a:nth-child(2){grid-column:2;grid-row:1/3;animation-delay:.15s}
.collage a:nth-child(3){grid-column:3;grid-row:2/5;animation-delay:.25s}
.collage a:nth-child(4){grid-column:2;grid-row:3/5;animation-delay:.35s}
.collage a:nth-child(5){grid-column:1;grid-row:4;animation-delay:.45s}
.collage .sticker{position:absolute;top:22px;right:-6px;z-index:2;display:flex;align-items:center;gap:8px;background:var(--hibiscus);color:#fff;font-weight:800;font-size:14px;padding:10px 14px;border-radius:16px;transform:rotate(4deg);box-shadow:0 12px 26px -12px rgba(240,48,110,.8)}
@keyframes pop{from{opacity:0;transform:translateY(16px) scale(.97)}to{opacity:1;transform:none}}
/* popular bento */
.bento{display:grid;grid-template-columns:repeat(4,1fr);grid-template-rows:230px 230px;gap:14px}
.bento a{position:relative;display:block;border-radius:24px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/30% no-repeat;color:#fff;text-decoration:none}
.bento a:first-child{grid-column:1/3;grid-row:1/3}
.bento img{width:100%;height:100%;object-fit:cover;transition:transform .6s}
.bento a:hover img{transform:scale(1.05)}
.bento span{position:absolute;inset:auto 0 0 0;padding:44px 18px 16px;background:linear-gradient(transparent,rgba(14,16,36,.8));display:flex;flex-direction:column}
.bento b{font-size:21px;letter-spacing:-.01em;line-height:1.15}
.bento a:first-child b{font-size:clamp(26px,3vw,36px)}
.bento small{font-size:14px;font-weight:600;opacity:.9}
/* sights */
.sights{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
.sight{display:flex;flex-direction:column;text-decoration:none;color:var(--ink)}
.sight .pic{position:relative;aspect-ratio:4/5;border-radius:22px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/34% no-repeat}
.sight img{width:100%;height:100%;object-fit:cover;transition:transform .6s}
.sight:hover img{transform:scale(1.05)}
.sight .pic .badge{position:absolute;top:12px;left:12px}
.sight h3{margin:12px 0 0;font-size:17px;letter-spacing:-.01em;line-height:1.25}
.sight p{margin:3px 0 0;font-size:14px;color:var(--muted)}
.sight:hover h3{color:var(--hibiscus-dark)}
/* how it works */
.how{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.how div{padding:26px 24px;border-radius:24px;background:var(--bg-soft);border:1px solid #F6D3DF}
.how div:nth-child(2){background:#FFF8E6;border-color:#F6E2AE}
.how div:nth-child(3){background:#EAF7F1;border-color:#BFE6D3}
.how svg{width:44px;height:44px;padding:10px;border-radius:14px;background:#fff;stroke:var(--hibiscus-dark);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.how div:nth-child(2) svg{stroke:#B7791F}
.how div:nth-child(3) svg{stroke:#0B6B4F}
.how h3{margin:16px 0 6px;font-size:19px}
.how p{margin:0;color:var(--muted);font-size:15px;line-height:1.55}
/* countries */
.hctry{display:grid;grid-template-columns:repeat(5,1fr);gap:14px}
.hctry a{position:relative;display:block;aspect-ratio:1/1;border-radius:22px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/34% no-repeat;color:#fff;text-decoration:none}
.hctry img{width:100%;height:100%;object-fit:cover;transition:transform .6s}
.hctry a:hover img{transform:scale(1.06)}
.hctry span{position:absolute;inset:auto 0 0 0;padding:36px 14px 13px;background:linear-gradient(transparent,rgba(14,16,36,.78));display:flex;flex-direction:column;line-height:1.2}
.hctry b{font-size:18px}
.hctry small{font-size:13px;font-weight:600;opacity:.9}
/* day out banner */
.dayout{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);border-radius:30px;overflow:hidden;background:var(--hibiscus)}
.dayout .txt{padding:46px 44px;color:#fff}
.dayout h2{margin:0;font-size:clamp(28px,3.4vw,40px);letter-spacing:-.03em;line-height:1.08}
.dayout p{margin:14px 0 24px;font-size:17px;line-height:1.55;color:#FFE3EC;max-width:440px}
.dayout .go{display:inline-flex;align-items:center;min-height:54px;padding:0 24px;border-radius:16px;background:#fff;color:var(--ink);font-weight:800;font-size:16px;text-decoration:none}
.dayout .go:hover{background:var(--ink);color:#fff}
.dayout .pic{min-height:300px;background:#FF7AA2 url(/assets/img/symbol.svg) center/24% no-repeat}
.dayout .pic img{width:100%;height:100%;object-fit:cover}
/* reviews */
.revs{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.rv1{display:flex;flex-direction:column;border:1px solid var(--line);border-radius:22px;overflow:hidden;text-decoration:none;color:var(--ink);background:#fff}
.rv1:hover{border-color:var(--hibiscus)}
.rv1 .top{display:flex;align-items:center;gap:12px;padding:14px 16px;border-bottom:1px solid var(--line)}
.rv1 .top i{flex:none;width:52px;height:52px;border-radius:14px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/60% no-repeat}
.rv1 .top img{width:100%;height:100%;object-fit:cover}
.rv1 .top b{display:block;font-size:15.5px;line-height:1.25}
.rv1 .top small{color:var(--muted);font-size:13px}
.rv1 .in{padding:14px 16px 18px}
.rv1 h3{margin:8px 0 6px;font-size:16.5px}
.rv1 p{margin:0;color:var(--muted);font-size:14.5px;line-height:1.55;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.rv1 .by{margin-top:10px;font-size:13px;font-weight:700}
@media (max-width:1000px){
  .hero2{grid-template-columns:1fr;gap:34px;padding-top:28px}
  .collage{grid-template-rows:repeat(4,96px)}
  .collage .sticker{right:8px}
  .sights{grid-template-columns:repeat(2,1fr)}
  .hctry{grid-template-columns:repeat(3,1fr)}
  .how,.revs{grid-template-columns:1fr}
  .dayout{grid-template-columns:1fr}.dayout .pic{min-height:220px;order:-1}
}
@media (max-width:640px){
  .home section{margin-top:60px}
  .hero2 .stats b{font-size:22px}
  .hsearch button{padding:0 16px}
  .collage{gap:8px;grid-template-rows:repeat(4,76px)}
  .collage a{border-radius:16px}.collage a span{font-size:11.5px;padding:4px 7px;left:6px;bottom:6px}
  .bento{grid-template-columns:1fr 1fr;grid-template-rows:240px 150px 150px}
  .bento a:first-child{grid-column:1/3;grid-row:1}
  .bento b{font-size:17px}
  .sights{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;margin-inline:-20px;padding:0 20px;gap:12px;scrollbar-width:none}
  .sight{flex:none;width:64%;scroll-snap-align:start}
  .hctry{grid-template-columns:1fr 1fr}
  .dayout .txt{padding:30px 24px}
}
</style>
<main class="wrap home">
  <div class="hero2">
    <div>
      <span class="eyebrow"><i aria-hidden="true"></i>Free AI trip planner</span>
      <h1>Plan trips that fit your <em>time</em>, budget and mood.</h1>
      <p class="lead">From a quick day out to a long holiday. Find places to go and things to do, with real travel times, tours and honest reviews from travellers.</p>
      <form class="hsearch" action="/search" method="get" role="search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
        <label for="hq" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)">Search places</label>
        <input id="hq" name="q" type="search" placeholder="Where do you want to go?" autocomplete="off" minlength="2" maxlength="80" required>
        <button type="submit">Search</button>
      </form>
      <div class="acts">
        <a class="btn primary" href="/plan">Plan a trip</a>
        <a class="btn ghost" href="/plan/nearby">Day out near me</a>
      </div>
      <?php if (($tot['destinations'] ?? 0) > 0): ?>
        <div class="stats">
          <div><b><?= $n($tot['destinations']) ?></b><span>destinations</span></div>
          <?php if (($tot['things'] ?? 0) > 0): ?><div><b><?= $n($tot['things']) ?></b><span>things to do</span></div><?php endif; ?>
          <div><b><?= $n($tot['countries']) ?></b><span>countries</span></div>
        </div>
      <?php endif; ?>
    </div>
    <?php if ($hero): ?>
      <div class="collage" aria-label="Places to explore">
        <?php foreach ($hero as $i => $h): ?>
          <a href="<?= e($h['url']) ?>"><img src="<?= e($h['img']) ?>" alt="<?= e($h['name']) ?>" width="480" height="480" decoding="async"<?= $i > 1 ? ' loading="lazy"' : ' fetchpriority="high"' ?> onerror="this.remove()"><span><?= e($h['name']) ?></span></a>
        <?php endforeach; ?>
        <div class="sticker" aria-hidden="true">Free to use</div>
      </div>
    <?php endif; ?>
  </div>

  <?php if (!empty($local['places'])): $lc = $local['country']; ?>
    <section aria-labelledby="h-local">
      <div class="hd"><div><h2 id="h-local">Explore <?= e($lc['name']) ?></h2><p>The best places to visit in <?= e($lc['name']) ?>, close to home.</p></div><a href="/destinations/<?= e($lc['slug']) ?>">All <?= (int) $lc['dest_count'] ?> places in <?= e($lc['name']) ?> &rarr;</a></div>
      <div class="cards">
        <?php $countrySlug = $lc['slug']; $showRank = true; foreach ($local['places'] as $d) { require APP_PATH . '/Views/partials/dest-card.php'; } ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($popular): ?>
    <section aria-labelledby="h-pop">
      <div class="hd"><div><h2 id="h-pop">Popular destinations</h2><p>Places travellers love, with things to do and ready-made plans.</p></div><a href="/destinations">See all destinations &rarr;</a></div>
      <div class="bento">
        <?php foreach ($popular as $p): ?>
          <a href="<?= e($p['url']) ?>"><img src="<?= e($p['img']) ?>" alt="" loading="lazy" decoding="async" width="600" height="450" onerror="this.remove()"><span><b><?= e($p['name']) ?></b><small><?= e($p['country']) ?></small></span></a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($sights): ?>
    <section aria-labelledby="h-sights">
      <div class="hd"><div><h2 id="h-sights">Top things to do</h2><p>Famous sights, from World Heritage wonders to local favourites.</p></div></div>
      <div class="sights">
        <?php foreach ($sights as $t): ?>
          <a class="sight" href="<?= e($t['url']) ?>">
            <div class="pic"><img src="<?= e($t['img']) ?>" alt="" loading="lazy" decoding="async" width="400" height="500" onerror="this.remove()"><?php if ($t['heritage']): ?><span class="badge">World Heritage</span><?php endif; ?></div>
            <h3><?= e($t['name']) ?></h3><p><?= e($t['where']) ?></p>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <section aria-labelledby="h-how">
    <div class="hd"><div><h2 id="h-how">How inoutin works</h2><p>A plan in under a minute, with a few taps.</p></div></div>
    <div class="how">
      <div><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-5.5-7-11a7 7 0 0114 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg><h3>1. Pick a place</h3><p>Choose a destination, or let us find day outs near where you are.</p></div>
      <div><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><h3>2. Tell us your days</h3><p>How long you have, who is going and what you enjoy. Just tap, no forms.</p></div>
      <div><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h10M4 18h7"/><path d="M17 15l2 2 4-4"/></svg><h3>3. Get your plan</h3><p>Day by day, with travel times, tours, places to stay and a calendar to save.</p></div>
    </div>
  </section>

  <?php if ($countries): ?>
    <section aria-labelledby="h-ctry">
      <div class="hd"><div><h2 id="h-ctry">Explore by country</h2><p>Every major destination, country by country.</p></div><a href="/destinations">All countries &rarr;</a></div>
      <div class="hctry">
        <?php foreach (array_slice($countries, 0, 10) as $c): ?>
          <a href="<?= e($c['url']) ?>"><?php if ($c['img']): ?><img src="<?= e($c['img']) ?>" alt="" loading="lazy" decoding="async" width="300" height="300" onerror="this.remove()"><?php endif; ?><span><b><?= e($c['name']) ?></b><small><?= (int) $c['count'] ?> <?= $c['count'] === 1 ? 'destination' : 'destinations' ?></small></span></a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <section aria-labelledby="h-day">
    <div class="dayout">
      <div class="txt">
        <h2 id="h-day">Got a free day? Get out.</h2>
        <p>Tell us how long you want to travel. We show the places you can reach, with driving times that take traffic into account.</p>
        <a class="go" href="/plan/nearby">Find a day out near me</a>
      </div>
      <div class="pic"><?php if ($dayPic): ?><img src="<?= e($dayPic) ?>" alt="" loading="lazy" decoding="async" width="600" height="400" onerror="this.remove()"><?php endif; ?></div>
    </div>
  </section>

  <?php if ($reviews): ?>
    <section aria-labelledby="h-rev">
      <div class="hd"><div><h2 id="h-rev">Fresh from travellers</h2><p>Real reviews from inoutin members.</p></div><a href="/review-guidelines">How reviews work &rarr;</a></div>
      <div class="revs">
        <?php foreach ($reviews as $r): $vm = (string) $r['visit_month']; ?>
          <a class="rv1" href="<?= e($r['subject_url'] . '#reviews') ?>">
            <div class="top"><i><?php if ($r['subject_img']): ?><img src="<?= e($r['subject_img']) ?>" alt="" loading="lazy" decoding="async" width="52" height="52" onerror="this.remove()"><?php endif; ?></i><div><b><?= e($r['subject_name']) ?></b><small><?= e($r['country']) ?></small></div></div>
            <div class="in">
              <?php $value = (float) $r['rating']; require APP_PATH . '/Views/partials/stars.php'; ?>
              <h3><?= e($r['title']) ?></h3>
              <p><?= e($r['body']) ?></p>
              <div class="by"><?= e(explode(' ', trim((string) $r['display_name']))[0]) ?><?php if (preg_match('/^(\d{4})-(\d{2})/', $vm, $m)): ?> · visited <?= e(($months[$m[2]] ?? '') . ' ' . $m[1]) ?><?php endif; ?></div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
