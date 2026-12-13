<?php
$footData = \App\Services\NavMenu::data();
// show different places from the header menu where we can
$footPlaces = array_slice($footData['places'], 6, 6);
if (count($footPlaces) < 6) {
    $footPlaces = array_slice($footData['places'], 0, 6);
}
// the best known countries first; older cached menus only have the list by number of places
$footCountries = array_slice($footData['popular'] ?? $footData['countries'], 0, 6);
$footMe = \App\Core\Auth::user();
$loc = \App\Services\Locale::current();
$locName = \App\Services\Locale::countryName($loc['country']) ?? $loc['country'] ?? 'Anywhere';
$locCur = \App\Services\Locale::CURRENCIES[$loc['currency']] ?? [$loc['currency'], $loc['currency']];
$cookieLink = (string) \App\Services\Settings::get('tp_mode', 'off') === 'consent' && (int) \App\Services\Settings::get('tp_project_id', '') > 0;
// the brand line: the logo's sea line runs the width of the footer and loops up into the pin once
$footWave = static function (float $from, float $to): string {
    $d = '';
    for ($x = $from; $x + 36 <= $to; $x += 36) {
        $d .= sprintf(' C%s 45 %s 45 %s 50 C%s 55 %s 55 %s 50', $x + 6, $x + 12, $x + 18, $x + 24, $x + 30, $x + 36);
    }
    return $d;
};
$footLine = 'M0 50' . $footWave(0, 540) . ' C546 50 550 48 562 49.5 C567 53 573 52.5 577 46.5 C582 40 598 34 598 22 A18 18 0 0 0 562 22 C562 34 578 40 583 46.5 C587 52.5 593 53 598 49.5 C604 46 608 50 612 50' . $footWave(612, 1200);
?>
<style>
.site-foot{position:relative;margin-top:96px;background:var(--ink);color:#BFC2D6;font-size:14.5px;line-height:1.55}
.site-foot a{color:#fff;text-decoration:none}
.site-foot a:hover{color:#FF8FB2}
.site-foot a:focus-visible{outline:2px solid #FF8FB2;outline-offset:3px;border-radius:6px}
/* where to next: a last nudge to plan, with photos of real places */
.site-foot .next{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,2.1fr);gap:40px;align-items:center;padding:56px 0 30px}
.site-foot .next h2{margin:0;color:#fff;font-size:clamp(28px,3.2vw,40px);letter-spacing:-.035em;line-height:1.05}
.site-foot .next p{margin:12px 0 22px;max-width:330px;color:#BFC2D6;font-size:15.5px}
.site-foot .acts{display:flex;flex-wrap:wrap;gap:10px}
.site-foot .go{display:inline-flex;align-items:center;gap:8px;min-height:50px;padding:0 22px;border-radius:16px;background:var(--hibiscus-btn);color:#fff;font-weight:800;font-size:16px}
.site-foot .go:hover{background:#FF4F86;color:#fff}
.site-foot .go.ghost{background:transparent;box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.28)}
.site-foot .go.ghost:hover{background:rgba(255,255,255,.08);box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.5)}
.site-foot .go svg{width:18px;height:18px;flex:none}
.site-foot .strip{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px}
.site-foot .strip a{position:relative;display:block;aspect-ratio:3/4;border-radius:18px;overflow:hidden;background:#1D2040 url(/assets/img/symbol.svg) center/40% no-repeat;transition:transform .35s cubic-bezier(.2,.8,.2,1)}
.site-foot .strip a:nth-child(even){transform:translateY(14px)}
.site-foot .strip a:hover{transform:translateY(-4px)}
.site-foot .strip img{width:100%;height:100%;object-fit:cover;transition:transform .6s}
.site-foot .strip a:hover img{transform:scale(1.07)}
.site-foot .strip span{position:absolute;inset:auto 0 0 0;padding:36px 11px 10px;background:linear-gradient(transparent,rgba(14,16,36,.92));color:#fff;font-weight:800;font-size:14px;line-height:1.2}
.site-foot .strip small{display:block;margin-top:2px;font-weight:600;font-size:11.5px;color:#D7D9E6}
.site-foot .strip a:hover{color:#fff}
/* the brand line between the two halves */
.site-foot .line{display:block;width:100%;height:auto;margin:34px 0 0;overflow:visible}
.site-foot .line path{fill:none;stroke:var(--hibiscus);stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;vector-effect:non-scaling-stroke;opacity:.9}
/* links */
.site-foot .cols{display:grid;grid-template-columns:minmax(0,1.45fr) repeat(3,minmax(0,1fr));gap:36px;padding:34px 0 40px}
.site-foot .brand img{height:36px;width:auto}
.site-foot .brand p{margin:16px 0 18px;max-width:340px}
.site-foot .promise{list-style:none;margin:0;padding:0;display:grid;gap:9px}
.site-foot .promise li{display:flex;align-items:center;gap:10px;color:#fff;font-weight:700;font-size:13.5px}
.site-foot .promise svg{flex:none;width:20px;height:20px;padding:3px;border-radius:50%;background:rgba(61,220,151,.16);color:#3DDC97}
.site-foot h3{margin:0 0 16px;color:#fff;font-size:15px;font-weight:800;letter-spacing:-.01em}
.site-foot nav ul{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:11px}
.site-foot nav ul a{color:#BFC2D6}
.site-foot nav ul a:hover{color:#fff}
.site-foot nav ul.ctry{gap:4px;margin:-5px 0 0 -6px}
.site-foot .cnt{display:flex;align-items:center;gap:12px;padding:5px 6px;border-radius:12px;color:#D9DBE8!important;font-weight:700}
.site-foot .cnt i{flex:none;width:32px;height:32px;border-radius:50%;overflow:hidden;background:#24284A url(/assets/img/symbol.svg) center/62% no-repeat;box-shadow:0 0 0 2px rgba(255,255,255,.1)}
.site-foot .cnt img{width:100%;height:100%;object-fit:cover}
.site-foot .cnt b{flex:1;min-width:0;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.site-foot .cnt svg{flex:none;width:16px;height:16px;opacity:0;transform:translateX(-4px);transition:.2s;color:#FF8FB2}
.site-foot .cnt:hover{background:rgba(255,255,255,.06);color:#fff!important}
.site-foot .cnt:hover i{box-shadow:0 0 0 2px var(--hibiscus)}
.site-foot .cnt:hover svg{opacity:1;transform:none}
.site-foot .all{display:inline-flex;align-items:center;gap:6px;margin:8px 0 0 6px}
.site-foot .all{font-weight:700;color:#FF8FB2!important}
.site-foot .all:hover{color:#fff!important}
/* the small print */
.site-foot .base{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:14px 32px;align-items:center;padding:22px 0 30px;border-top:1px solid rgba(255,255,255,.09);font-size:12.5px;color:#8F92AD}
.site-foot .base p{margin:0}
.site-foot .loc{display:flex;flex-direction:column;gap:8px;align-items:flex-start}
.site-foot .locbtn{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 14px;border-radius:12px;border:1px solid rgba(255,255,255,.22);background:rgba(255,255,255,.06);color:#fff;font:inherit;font-weight:700;font-size:14px;cursor:pointer}
.site-foot .locbtn:hover{background:rgba(255,255,255,.14)}
.site-foot .locbtn span{font-size:18px;line-height:1}
.locdlg{border:0;border-radius:24px;padding:0;width:min(460px,calc(100% - 32px));box-shadow:0 30px 80px -20px rgba(14,16,36,.5);color:var(--ink)}
.locdlg::backdrop{background:rgba(14,16,36,.5)}
.locdlg form{padding:26px 26px 22px;display:flex;flex-direction:column;gap:8px}
.locdlg h2{margin:0;font-size:22px;letter-spacing:-.02em}
.locdlg p{margin:0 0 8px;color:var(--muted);font-size:14.5px;line-height:1.5}
.locdlg p.small{font-size:12.5px;margin-top:4px}
.locdlg label{font-weight:800;font-size:14px;margin-top:6px}
.locdlg select{min-height:50px;border:2px solid var(--line);border-radius:14px;padding:0 12px;font:inherit;font-size:16px;background:#fff;color:var(--ink)}
.locdlg select:focus{border-color:var(--hibiscus);outline:0}
.locdlg .row{display:flex;gap:10px;justify-content:flex-end;margin-top:8px}
.locdlg .row button{min-height:48px;padding:0 20px;border-radius:14px;font:inherit;font-weight:800;font-size:15px;cursor:pointer}
.locdlg .cancel{border:2px solid var(--line);background:#fff;color:var(--ink)}
.locdlg .save{border:0;background:var(--hibiscus-btn);color:#fff}
.locdlg .save:hover{background:var(--hibiscus-dark)}
.site-foot .base .disc{color:#8F92AD;font-size:12.5px;max-width:620px;justify-self:center;text-align:center}
.site-foot .base .disc a{color:#BFC2D6;text-decoration:underline;text-underline-offset:2px}
.site-foot .top{display:inline-flex;align-items:center;gap:6px;color:#BFC2D6;font-weight:700}
.site-foot .top svg{width:16px;height:16px}
@media (max-width:980px){
  .site-foot .next{grid-template-columns:1fr;gap:28px;padding-top:44px}
  .site-foot .strip{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;margin-inline:-20px;padding:0 20px 16px;scrollbar-width:none}
  .site-foot .strip a{flex:none;width:40%;max-width:180px;scroll-snap-align:start}
  .site-foot .strip a:nth-child(even){transform:none}
  .site-foot .cols{grid-template-columns:1fr 1fr;gap:34px 22px}
  .site-foot .brand{grid-column:1/-1}
  .site-foot .base{grid-template-columns:1fr;text-align:center;justify-items:center}
  .site-foot .loc{align-items:center}
}
@media (prefers-reduced-motion:reduce){.site-foot *{transition:none!important}}
</style>
<footer class="site-foot">
  <div class="wrap">
    <?php if ($footPlaces): ?>
      <section class="next" aria-labelledby="ft-next">
        <div>
          <h2 id="ft-next">Where to next?</h2>
          <p>Pick a place, choose your days and get a plan with real travel times, not just distances.</p>
          <div class="acts">
            <a class="go" href="/plan">Plan a trip</a>
            <a class="go ghost" href="/plan/nearby"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>Day out near me</a>
          </div>
        </div>
        <div class="strip">
          <?php foreach ($footPlaces as $fp): ?>
            <a href="<?= e($fp['url']) ?>"><img src="<?= e($fp['img']) ?>?s=s" alt="" loading="lazy" decoding="async" width="180" height="240" onerror="this.remove()"><span><?= e($fp['name']) ?><?php if (!empty($fp['country']) && $fp['country'] !== $fp['name']): ?><small><?= e($fp['country']) ?></small><?php endif; ?></span></a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
    <svg class="line" viewBox="0 0 1200 56" preserveAspectRatio="xMidYMax meet" aria-hidden="true" focusable="false"><path d="<?= e($footLine) ?>"/></svg>
    <div class="cols">
      <div class="brand">
        <a href="/" aria-label="inoutin home"><img src="<?= e(asset('assets/img/logo-white.svg')) ?>" alt="inoutin" width="136" height="36" loading="lazy"></a>
        <p>Trip plans for a quick day out or a long holiday, with real travel times, things to do and honest reviews from travellers.</p>
        <ul class="promise">
          <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Free to use</li>
          <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>We never take payments here</li>
          <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Every photo credited to its maker</li>
        </ul>
      </div>
      <nav aria-labelledby="ft-ex">
        <h3 id="ft-ex">Popular countries</h3>
        <ul class="ctry">
          <?php foreach ($footCountries as $fc): ?>
            <li><a class="cnt" href="<?= e($fc['url']) ?>"><i aria-hidden="true"><?php if (!empty($fc['img'])): ?><img src="<?= e($fc['img']) ?>?s=s" alt="" loading="lazy" decoding="async" width="32" height="32" onerror="this.remove()"><?php endif; ?></i><b><?= e($fc['name']) ?></b><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a></li>
          <?php endforeach; ?>
        </ul>
        <a class="all" href="/destinations">See all destinations<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
      </nav>
      <nav aria-labelledby="ft-pl">
        <h3 id="ft-pl">Plan</h3>
        <ul>
          <li><a href="/plan">Plan a trip</a></li>
          <li><a href="/plan/nearby">Day out near me</a></li>
          <li><a href="/search">Search places</a></li>
          <li><a href="/blog">Travel blog</a></li>
          <?php if ($footMe): ?><li><a href="/account">My trips and reviews</a></li>
          <?php else: ?><li><a href="/signup">Create a free account</a></li><li><a href="/signin">Sign in</a></li><?php endif; ?>
        </ul>
      </nav>
      <nav aria-labelledby="ft-ab">
        <h3 id="ft-ab">About inoutin</h3>
        <ul>
          <li><a href="/terms#money">How inoutin makes money</a></li>
          <li><a href="/review-guidelines">How reviews work</a></li>
          <li><a href="/credits">Sources and credits</a></li>
          <li><a href="/privacy">Privacy notice</a></li>
          <li><a href="/terms">Terms of use</a></li>
          <?php if ($cookieLink): ?><li><a href="/privacy#cookies" onclick="return window.inoutinCookieSettings ? window.inoutinCookieSettings() : true">Cookie settings</a></li><?php endif; ?>
        </ul>
      </nav>
    </div>
    <div class="base">
      <div class="loc">
        <button type="button" class="locbtn" data-locale-open aria-haspopup="dialog"><span aria-hidden="true"><?= \App\Services\Locale::flag($loc['country']) ?></span><?= e($locName) ?> · <?= e(trim($locCur[0]) === $loc['currency'] ? $loc['currency'] : trim($locCur[0]) . ' ' . $loc['currency']) ?></button>
        <p>&copy; <?= date('Y') ?> inoutin.com</p>
      </div>
      <p class="disc">Some links go to partner sites for hotels, tours and transport. If you book through them we may earn a commission, at no extra cost to you. <a href="/terms#money">How we make money</a></p>
      <a class="top" href="#top" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5.5 11.5L12 5l6.5 6.5"/></svg>Back to top</a>
    </div>
  </div>
</footer>
<dialog class="locdlg" id="locdlg" aria-labelledby="locdlg-h">
  <form method="post" action="/locale">
    <h2 id="locdlg-h">Your country and currency</h2>
    <p>We use these to show prices in your currency, distances in <?= $loc['units'] === 'mi' ? 'miles' : 'km' ?>, and places in your country first.<?php if ($loc['source'] === 'ip'): ?> We guessed them from your internet connection.<?php endif; ?></p>
    <input type="hidden" name="back" value="<?= e(strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '#')) ?>">
    <label for="loc-c">Country or region</label>
    <select id="loc-c" name="country">
      <?php if (\App\Services\IPzentra::enabled()): ?><option value="AUTO"<?= !$loc['chosen'] ? ' selected' : '' ?>>Work it out for me</option><?php endif; ?>
      <option value="XX"<?= $loc['chosen'] && $loc['country'] === null ? ' selected' : '' ?>>Anywhere (no country)</option>
      <?php foreach (($footData['all'] ?? []) as $iso => $nm): ?><option value="<?= e($iso) ?>"<?= $loc['chosen'] && $loc['country'] === $iso ? ' selected' : '' ?>><?= e($nm) ?></option><?php endforeach; ?>
    </select>
    <label for="loc-u">Currency</label>
    <select id="loc-u" name="currency">
      <?php foreach (\App\Services\Locale::CURRENCIES as $code => [$sym, $nm]): ?><option value="<?= e($code) ?>"<?= $code === $loc['currency'] ? ' selected' : '' ?>><?= e($code . ' · ' . $nm) ?></option><?php endforeach; ?>
    </select>
    <p class="small">Prices on partner sites may be shown in another currency. Your choice is saved in a cookie on this device.</p>
    <div class="row"><button type="button" class="cancel" data-locale-close>Cancel</button><button type="submit" class="save">Save</button></div>
  </form>
</dialog>
<script>
(function () {
  var d = document.getElementById('locdlg'); if (!d || !d.showModal) return;
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-locale-open]'); if (o) { e.preventDefault(); d.showModal(); return; }
    if (e.target.closest('[data-locale-close]') || e.target === d) d.close();
  });
})();
</script>
