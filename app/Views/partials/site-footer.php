<?php
$footData = \App\Services\NavMenu::data();
// show different places from the header menu where we can
$footPlaces = array_slice($footData['places'], 6, 6);
if (count($footPlaces) < 6) {
    $footPlaces = array_slice($footData['places'], 0, 6);
}
$footCountries = array_slice($footData['countries'], 0, 6);
$footMe = \App\Core\Auth::user();
$cookieLink = (string) \App\Services\Settings::get('tp_mode', 'off') === 'consent' && (int) \App\Services\Settings::get('tp_project_id', '') > 0;
?>
<style>
.site-foot{margin-top:88px;background:var(--ink);color:#C9CBD9;font-size:14.5px}
.site-foot a{color:#fff;text-decoration:none}
.site-foot a:hover{color:#FF8FB2;text-decoration:underline}
.site-foot .next{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,2.2fr);gap:28px;align-items:center;padding:44px 0 40px;border-bottom:1px solid rgba(255,255,255,.1)}
.site-foot .next h2{margin:0;color:#fff;font-size:clamp(26px,3vw,34px);letter-spacing:-.03em;line-height:1.1}
.site-foot .next p{margin:10px 0 18px;color:#C9CBD9}
.site-foot .next .go{display:inline-flex;align-items:center;min-height:50px;padding:0 22px;border-radius:16px;background:var(--hibiscus);color:#fff;font-weight:800;font-size:16px;text-decoration:none}
.site-foot .next .go:hover{background:#FF4F86;color:#fff;text-decoration:none}
.site-foot .strip{display:grid;grid-template-columns:repeat(6,1fr);gap:10px}
.site-foot .strip a{position:relative;display:block;aspect-ratio:3/4;border-radius:16px;overflow:hidden;background:#1D2040 url(/assets/img/symbol.svg) center/40% no-repeat}
.site-foot .strip img{width:100%;height:100%;object-fit:cover;transition:transform .5s}
.site-foot .strip a:hover img{transform:scale(1.06)}
.site-foot .strip span{position:absolute;inset:auto 0 0 0;padding:26px 10px 9px;background:linear-gradient(transparent,rgba(14,16,36,.85));color:#fff;font-weight:800;font-size:13.5px;line-height:1.2}
.site-foot .strip a:hover span{text-decoration:none}
.site-foot .cols{display:grid;grid-template-columns:minmax(0,1.5fr) repeat(3,minmax(0,1fr));gap:32px;padding:44px 0 36px}
.site-foot .brand img{height:34px;width:auto}
.site-foot .brand p{margin:14px 0 0;max-width:330px;line-height:1.6}
.site-foot .brand .free{display:inline-flex;align-items:center;gap:8px;margin-top:16px;padding:7px 12px;border-radius:99px;background:rgba(255,255,255,.08);color:#fff;font-weight:700;font-size:13px}
.site-foot .brand .free i{width:8px;height:8px;border-radius:50%;background:#3DDC97}
.site-foot h3{margin:0 0 14px;color:#fff;font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.08em}
.site-foot ul{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:10px}
.site-foot ul a{color:#C9CBD9}
.site-foot ul a:hover{color:#fff}
.site-foot .base{display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px 28px;padding:22px 0 30px;border-top:1px solid rgba(255,255,255,.1);font-size:12.5px;color:#9A9CB2;line-height:1.6}
.site-foot .base p{margin:0;max-width:760px}
.site-foot .base a{color:#C9CBD9;text-decoration:underline}
@media (max-width:900px){
  .site-foot .next{grid-template-columns:1fr}
  .site-foot .strip{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;margin-inline:-20px;padding:0 20px;scrollbar-width:none}
  .site-foot .strip a{flex:none;width:38%;max-width:170px;scroll-snap-align:start}
  .site-foot .cols{grid-template-columns:1fr 1fr;gap:30px 20px}
  .site-foot .brand{grid-column:1/-1}
}
</style>
<footer class="site-foot">
  <div class="wrap">
    <?php if ($footPlaces): ?>
      <section class="next" aria-labelledby="ft-next">
        <div>
          <h2 id="ft-next">Where to next?</h2>
          <p>Pick a place, choose your days and get a plan with real travel times.</p>
          <a class="go" href="/plan">Plan a trip</a>
        </div>
        <div class="strip">
          <?php foreach ($footPlaces as $fp): ?>
            <a href="<?= e($fp['url']) ?>"><img src="<?= e($fp['img']) ?>" alt="" loading="lazy" decoding="async" width="180" height="240" onerror="this.remove()"><span><?= e($fp['name']) ?></span></a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
    <div class="cols">
      <div class="brand">
        <a href="/" aria-label="inoutin home"><img src="<?= e(asset('assets/img/logo-white.svg')) ?>" alt="inoutin" width="128" height="34" loading="lazy"></a>
        <p>Trip plans for a quick day out or a long holiday, with real travel times, things to do and honest reviews from travellers.</p>
        <span class="free"><i aria-hidden="true"></i>Free to use. We never take payments here.</span>
      </div>
      <nav aria-labelledby="ft-ex">
        <h3 id="ft-ex">Explore</h3>
        <ul>
          <li><a href="/destinations">All destinations</a></li>
          <?php foreach ($footCountries as $fc): ?><li><a href="<?= e($fc['url']) ?>"><?= e($fc['name']) ?></a></li><?php endforeach; ?>
        </ul>
      </nav>
      <nav aria-labelledby="ft-pl">
        <h3 id="ft-pl">Plan</h3>
        <ul>
          <li><a href="/plan">Plan a trip</a></li>
          <li><a href="/plan/nearby">Day out near me</a></li>
          <li><a href="/search">Search</a></li>
          <?php if ($footMe): ?><li><a href="/account">My trips and reviews</a></li>
          <?php else: ?><li><a href="/signup">Create a free account</a></li><li><a href="/signin">Sign in</a></li><?php endif; ?>
        </ul>
      </nav>
      <nav aria-labelledby="ft-ab">
        <h3 id="ft-ab">About</h3>
        <ul>
          <li><a href="/terms#money">How inoutin makes money</a></li>
          <li><a href="/review-guidelines">How reviews work</a></li>
          <li><a href="/privacy">Privacy notice</a></li>
          <li><a href="/terms">Terms of use</a></li>
          <?php if ($cookieLink): ?><li><a href="/privacy#cookies" onclick="return window.inoutinCookieSettings ? window.inoutinCookieSettings() : true">Cookie settings</a></li><?php endif; ?>
        </ul>
      </nav>
    </div>
    <div class="base">
      <p>Destination data from <a href="https://www.wikidata.org/" rel="noopener">Wikidata</a> (CC0). Travel guide extracts from <a href="https://en.wikivoyage.org/" rel="noopener">Wikivoyage</a> and <a href="https://en.wikipedia.org/" rel="noopener">Wikipedia</a> (CC BY-SA 4.0). Photos from <a href="https://commons.wikimedia.org/" rel="noopener">Wikimedia Commons</a>, credited on each page.</p>
      <p>&copy; <?= date('Y') ?> inoutin.com</p>
    </div>
  </div>
</footer>
