<?php require APP_PATH . '/Views/partials/site-header.php'; ?>
<style>
body{background:var(--bg-soft)}
.tb-card [hidden]{display:none!important}
.tb-wrap{width:min(1240px,100% - 40px);margin:26px auto 0}
.tb-head{display:flex;align-items:flex-end;justify-content:space-between;gap:10px 24px;flex-wrap:wrap;margin-bottom:18px}
.tb-head h1{margin:0;font-size:clamp(26px,3vw,34px);letter-spacing:-.03em}
.tb-head p{margin:4px 0 0;color:var(--muted);font-size:15.5px}
.tb-grid{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:26px;align-items:start}
/* summary panel */
.tb-sum{position:sticky;top:88px;display:flex;flex-direction:column;gap:14px}
.sum-card{background:#fff;border-radius:26px;box-shadow:0 20px 50px -34px rgba(14,16,36,.4);overflow:hidden}
.sum-ph{position:relative;aspect-ratio:16/10;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/26% no-repeat;overflow:hidden}
.sum-ph img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;animation:fadein .5s ease}
@keyframes fadein{from{opacity:0}to{opacity:1}}
.sum-ph span{position:absolute;left:0;right:0;bottom:0;padding:30px 18px 14px;background:linear-gradient(transparent,rgba(14,16,36,.75));color:#fff}
.sum-ph b{display:block;font-size:22px;letter-spacing:-.02em;line-height:1.15}
.sum-ph small{font-size:13.5px;font-weight:600;opacity:.9}
.sum-ph.empty span{background:none;color:var(--hibiscus-dark);text-align:center;padding:14px}
.sum-list{list-style:none;margin:0;padding:8px}
.sum-list button{display:flex;align-items:center;gap:12px;width:100%;padding:11px 10px;border:0;border-radius:14px;background:none;font:inherit;text-align:left;cursor:pointer;color:var(--ink)}
.sum-list button:hover:not(:disabled){background:var(--bg-soft)}
.sum-list button:disabled{cursor:default}
.sum-list i{flex:none;display:grid;place-items:center;width:38px;height:38px;border-radius:12px;background:#F4F4F8;color:var(--muted);font-style:normal}
.sum-list i svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.sum-list .set i{background:var(--hibiscus-soft);color:var(--hibiscus-dark)}
.sum-list span{display:flex;flex-direction:column;min-width:0}
.sum-list small{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:var(--muted)}
.sum-list b{font-size:15px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sum-list .unset b{color:#9A9CB0;font-weight:600}
.sum-list em{margin-left:auto;font-style:normal;font-size:13px;font-weight:800;color:var(--hibiscus-dark);opacity:0;transition:opacity .2s}
.sum-list button:hover:not(:disabled) em{opacity:1}
.sum-alt{display:flex;align-items:center;gap:12px;padding:16px 18px;border-radius:22px;background:#fff;border:1px solid #F6D3DF;text-decoration:none;color:var(--ink)}
.sum-alt:hover{border-color:var(--hibiscus)}
.sum-alt i{flex:none;display:grid;place-items:center;width:40px;height:40px;border-radius:12px;background:#FFF4D6;color:#B7791F}
.sum-alt i svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}
.sum-alt b{display:block;font-size:15px}.sum-alt small{color:var(--muted);font-size:13px}
.tb-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}
.tb-steps{list-style:none;margin:0;padding:0;display:flex;gap:6px;flex-wrap:wrap}
.tb-steps button{display:inline-flex;align-items:center;gap:8px;min-height:42px;padding:0 14px 0 6px;border-radius:99px;border:0;background:#fff;color:var(--muted);font:inherit;font-weight:800;font-size:14px;cursor:pointer;box-shadow:0 1px 0 var(--line);transition:background .2s,color .2s}
.tb-steps button:disabled{cursor:default;opacity:.6}
.tb-steps i{display:grid;place-items:center;width:30px;height:30px;border-radius:50%;background:#F4F4F8;font-style:normal;font-size:13px;transition:background .2s,color .2s}
.tb-steps li.done button{color:var(--ink)}
.tb-steps li.done i{background:var(--hibiscus-soft);color:var(--hibiscus-dark)}
.tb-steps li.cur button{background:var(--ink);color:#fff}
.tb-steps li.cur i{background:var(--hibiscus-btn);color:#fff}
.tb-alt{font-size:14px;font-weight:700;color:var(--muted);text-decoration:none}
.tb-alt:hover{color:var(--hibiscus-dark)}
.tb-card{position:relative;background:#fff;border-radius:28px;box-shadow:0 20px 50px -30px rgba(14,16,36,.35);padding:36px 40px 28px;overflow:hidden;min-height:560px;display:flex;flex-direction:column}
.tb-step{display:none;flex-direction:column;gap:18px;flex:1}
.tb-step.on{display:flex;animation:slide .42s cubic-bezier(.2,.8,.2,1)}
.tb-step.back.on{animation-name:slideback}
@keyframes slide{from{opacity:0;transform:translateX(26px)}to{opacity:1;transform:none}}
@keyframes slideback{from{opacity:0;transform:translateX(-26px)}to{opacity:1;transform:none}}
.tb-step h1,.tb-step h2{margin:0;font-size:clamp(28px,4vw,38px);letter-spacing:-.03em;line-height:1.1}
.tb-step .sub{margin:-8px 0 0;color:var(--muted);font-size:16.5px}
.where{position:relative}
.where svg.lead-ico{position:absolute;left:18px;top:50%;transform:translateY(-50%);width:22px;height:22px;stroke:var(--hibiscus);fill:none;stroke-width:2}
.where input{width:100%;min-height:62px;padding:0 18px 0 52px;border-radius:18px;border:2px solid var(--line);font:inherit;font-size:19px;font-weight:700;color:var(--ink);background:#fff}
.where input:focus{outline:none;border-color:var(--hibiscus)}
.sugg{position:absolute;left:0;right:0;top:calc(100% + 6px);background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 18px 40px -20px rgba(14,16,36,.4);z-index:5;overflow:hidden}
.sugg button{display:flex;align-items:center;gap:12px;width:100%;padding:10px 14px;border:0;background:#fff;font:inherit;text-align:left;cursor:pointer;min-height:56px}
.sugg button:hover,.sugg button.act{background:var(--bg-soft)}
.sugg .th{flex:none;width:44px;height:44px;border-radius:12px;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/50% no-repeat;overflow:hidden}
.sugg .th img{width:100%;height:100%;object-fit:cover}
.sugg b{display:block;font-size:16px}.sugg small{color:var(--muted);font-size:13.5px}
.sugg .osm{font-size:12px;color:var(--muted);padding:8px 14px;border-top:1px solid var(--line)}
.picked{display:flex;align-items:center;gap:14px;padding:12px;border-radius:20px;background:var(--hibiscus-soft)}
.picked .th{flex:none;width:72px;height:72px;border-radius:16px;background:#fff url(/assets/img/symbol.svg) center/50% no-repeat;overflow:hidden}
.picked .th img{width:100%;height:100%;object-fit:cover}
.picked b{display:block;font-size:20px;letter-spacing:-.01em}.picked small{color:var(--hibiscus-dark);font-weight:700}
.picked button{margin-left:auto;border:0;background:#fff;border-radius:12px;min-height:44px;padding:0 14px;font:inherit;font-weight:800;color:var(--ink);cursor:pointer}
.ideas .ih{margin:6px 0 10px;font-weight:800;font-size:14px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}
.ideas .grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.idea{position:relative;border:0;padding:0;border-radius:18px;overflow:hidden;aspect-ratio:4/5;cursor:pointer;background:var(--hibiscus-soft);font:inherit;text-align:left}
.idea img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .4s}
.idea:hover img{transform:scale(1.06)}
.idea span{position:absolute;left:0;right:0;bottom:0;padding:22px 10px 9px;background:linear-gradient(transparent,rgba(14,16,36,.72));color:#fff;font-weight:800;font-size:15px;line-height:1.15}
.idea span small{display:block;font-weight:600;font-size:12px;opacity:.85}
.days{display:flex;align-items:center;gap:18px;flex-wrap:wrap}
.stepper{display:inline-flex;align-items:center;border:2px solid var(--line);border-radius:18px;overflow:hidden;background:#fff}
.stepper button{width:58px;height:58px;border:0;background:#fff;font-size:26px;font-weight:800;color:var(--hibiscus);cursor:pointer}
.stepper button:disabled{color:#D6D7E0;cursor:default}
.stepper output{min-width:120px;text-align:center;font-weight:800;font-size:20px}
.quick{display:flex;gap:8px;flex-wrap:wrap}
.quick button{min-height:44px;padding:0 16px;border-radius:99px;border:2px solid var(--line);background:#fff;font:inherit;font-weight:700;cursor:pointer}
.quick button[aria-pressed="true"]{border-color:var(--ink);background:var(--ink);color:#fff}
.datebox{display:flex;flex-wrap:wrap;gap:12px;align-items:center;padding:16px;border-radius:18px;background:#F7F7FA}
.datebox label{font-weight:700;font-size:15px;display:flex;gap:10px;align-items:center;cursor:pointer}
.datebox input[type=checkbox]{width:22px;height:22px;accent-color:var(--hibiscus)}
.datebox input[type=date]{min-height:48px;padding:0 12px;border-radius:12px;border:2px solid var(--line);font:inherit;font-size:16px}
.datebox small{flex-basis:100%;color:var(--muted);font-size:13.5px}
.tiles{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.tile{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;min-height:118px;padding:14px 8px;border-radius:20px;border:2px solid var(--line);background:#fff;font:inherit;font-weight:800;font-size:15.5px;color:var(--ink);cursor:pointer;transition:transform .15s,border-color .15s,background .15s;text-align:center}
.tile small{font-weight:600;font-size:12.5px;color:var(--muted);margin-top:-6px}
.tile svg{width:34px;height:34px;stroke:var(--hibiscus);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.tile:hover{border-color:#F7A9C2}
.tile[aria-pressed="true"]{border-color:var(--hibiscus);background:var(--hibiscus-soft);transform:scale(1.03)}
.tiles.small{grid-template-columns:repeat(6,1fr)}
.tiles.small .tile{min-height:96px;font-size:13.5px;gap:8px}
.tiles.small .tile svg{width:28px;height:28px}
.pace{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
.pace button{min-height:64px;border-radius:16px;border:2px solid var(--line);background:#fff;font:inherit;font-weight:800;font-size:16px;cursor:pointer;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px}
.pace button small{font-weight:600;font-size:12.5px;color:var(--muted)}
.pace button[aria-pressed="true"]{border-color:var(--ink);background:var(--ink);color:#fff}
.pace button[aria-pressed="true"] small{color:#C9CBD6}
.lbl{font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin:4px 0 -6px}
.tb-nav{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:auto;padding-top:22px}
.tb-nav .back{border:0;background:none;font:inherit;font-size:15px;font-weight:800;color:var(--muted);cursor:pointer;min-height:48px;padding:0 6px}
.tb-nav .back:hover{color:var(--ink)}
.tb-nav .next{min-height:56px;padding:0 30px;border-radius:18px;border:0;background:var(--hibiscus-btn);color:#fff;font:inherit;font-weight:800;font-size:17px;cursor:pointer;display:inline-flex;align-items:center;gap:10px;transition:background .15s,transform .15s}
.tb-nav .next:hover{background:var(--hibiscus-dark);transform:translateY(-1px)}
.tb-nav .next:disabled{background:#F6B9CC;cursor:not-allowed;transform:none}
.tb-err{margin:0;color:#9B1C1C;font-weight:700}
.building{position:absolute;inset:0;background:#fff;display:none;flex-direction:column;align-items:center;justify-content:center;gap:18px;text-align:center;padding:30px;z-index:10}
.building.on{display:flex;animation:slide .3s ease}
.building svg{width:150px;height:auto;overflow:visible}
.building path{stroke:var(--hibiscus);stroke-width:5;fill:none;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:420;stroke-dashoffset:420;animation:draw 1.6s cubic-bezier(.65,0,.35,1) infinite alternate}
@keyframes draw{to{stroke-dashoffset:0}}
.building h2{margin:0;font-size:26px;letter-spacing:-.02em}
.building p{margin:0;color:var(--muted);font-size:16px;min-height:24px;transition:opacity .3s}
.tb-foot{margin:16px 4px 0;font-size:13px;color:var(--muted)}
@media (max-width:1000px){
  .tb-grid{grid-template-columns:minmax(0,1fr)}
  .tb-sum{position:static}
  .sum-card{display:grid;grid-template-columns:240px minmax(0,1fr)}
  .sum-ph{aspect-ratio:auto;min-height:190px}
  .sum-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-content:center}
}
@media (max-width:640px){
  .tb-wrap{margin-top:16px}
  .tb-head{margin-bottom:12px}
  .tb-steps button{padding:0 10px 0 4px;font-size:12.5px;min-height:38px}.tb-steps i{width:26px;height:26px}
  .tb-steps li:not(.cur) span{display:none}.tb-steps li:not(.cur) button{padding-right:4px}
  .sum-card{grid-template-columns:minmax(0,1fr)}
  .sum-ph{min-height:0;aspect-ratio:16/7}
  .sum-ph.empty{aspect-ratio:auto;background-size:40px;background-position:center 18px}
  .sum-ph.empty span{position:static;padding:66px 14px 14px}
  .sum-list{grid-template-columns:minmax(0,1fr)}
  .tb-card{padding:24px 18px 18px;border-radius:24px;min-height:520px}
  .ideas .grid{grid-template-columns:repeat(2,1fr)}
  .tiles{grid-template-columns:repeat(2,1fr)}
  .tiles.small{grid-template-columns:repeat(3,1fr)}
  .tiles.small .tile{min-height:88px;font-size:12.5px}
  .tb-nav .next{padding:0 22px;flex:1;justify-content:center}
}
</style>

<main class="tb-wrap">
  <div class="tb-head">
    <div><p style="margin:0 0 2px;font-size:13px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--hibiscus-dark)">Free trip planner</p><span class="h1" style="display:block;font-size:clamp(26px,3vw,34px);font-weight:800;letter-spacing:-.03em;line-height:1.15">Plan your trip in four taps</span></div>
    <ol class="tb-steps" aria-label="Steps">
      <li class="cur"><button type="button" data-go="0"><i>1</i><span>Where</span></button></li>
      <li><button type="button" data-go="1"><i>2</i><span>How long</span></button></li>
      <li><button type="button" data-go="2"><i>3</i><span>Who</span></button></li>
      <li><button type="button" data-go="3"><i>4</i><span>Interests</span></button></li>
    </ol>
  </div>
  <div class="tb-grid">

  <div class="tb-card" id="tb">
    <section class="tb-step on" data-step="0" aria-labelledby="h0">
      <h1 id="h0">Where to?</h1>
      <p class="sub">Pick a city, island or region. We'll build a day-by-day plan around it.</p>
      <div class="where" id="where">
        <svg class="lead-ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
        <input type="search" id="q" placeholder="Search destinations, for example Goa or Kyoto" autocomplete="off" aria-label="Destination" aria-autocomplete="list" aria-controls="sugg" enterkeyhint="search">
        <div class="sugg" id="sugg" role="listbox" hidden></div>
      </div>
      <div class="picked" id="picked" hidden></div>
      <?php if ($popular): ?>
      <div class="ideas" id="ideas">
        <h2 class="ih">Or start with one of these</h2>
        <div class="grid">
          <?php foreach ($popular as $p): ?>
            <button type="button" class="idea" data-place="<?= e(json_encode($p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
              <img src="<?= e($p['photo']) ?>" alt="" loading="lazy" decoding="async"><span><?= e($p['label']) ?><small><?= e($p['detail']) ?></small></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </section>

    <section class="tb-step" data-step="1" aria-labelledby="h1">
      <h2 id="h1">How long is your trip?</h2>
      <p class="sub">Up to 14 days. You can change everything later.</p>
      <div class="days">
        <div class="stepper"><button type="button" id="dminus" aria-label="One day less">&minus;</button><output id="dout" aria-live="polite">3 days</output><button type="button" id="dplus" aria-label="One day more">+</button></div>
        <div class="quick" id="quick"><button type="button" data-d="1">Day trip</button><button type="button" data-d="2">Weekend</button><button type="button" data-d="5">5 days</button><button type="button" data-d="7">A week</button></div>
      </div>
      <div class="datebox">
        <label><input type="checkbox" id="hasdate"> I know my dates</label>
        <input type="date" id="start" hidden>
        <small id="datehint">With dates, travel times use the traffic for those days and hours.</small>
      </div>
    </section>

    <section class="tb-step" data-step="2" aria-labelledby="h2">
      <h2 id="h2">Who's going?</h2>
      <p class="sub">We'll pick places that suit the group.</p>
      <div class="tiles" id="who"></div>
    </section>

    <section class="tb-step" data-step="3" aria-labelledby="h3">
      <h2 id="h3">What do you love?</h2>
      <p class="sub">Choose up to four. Leave them all off for a bit of everything.</p>
      <div class="tiles small" id="vibes"></div>
      <p class="lbl">Pace</p>
      <div class="pace" id="pace"></div>
    </section>

    <div class="tb-nav">
      <button type="button" class="back" id="back" hidden>&larr; Back</button>
      <p class="tb-err" id="err" role="alert"></p>
      <button type="button" class="next" id="next" disabled>Next <span aria-hidden="true">&rarr;</span></button>
    </div>

    <div class="building" id="building" role="status" aria-live="polite">
      <svg viewBox="0 0 80 64" aria-hidden="true"><path d="M4 50 C10 45 16 45 22 49.5 C27 53 33 52.5 37 46.5 C42 40 58 34 58 22 A18 18 0 0 0 22 22 C22 34 38 40 43 46.5 C47 52.5 53 53 58 49.5 C64 45 70 45 76 50"/></svg>
      <h2 id="btitle">Building your trip</h2>
      <p id="bmsg">Finding the best things to do</p>
    </div>
  </div>
  <aside class="tb-sum" aria-label="Your trip so far">
    <div class="sum-card">
      <div class="sum-ph empty" id="sum-ph"><span><b>Your trip</b><small>Pick a place to start</small></span></div>
      <ul class="sum-list">
        <li><button type="button" data-go="0" id="sum-0" class="unset"><i><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-5.5-7-11a7 7 0 0114 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></i><span><small>Where</small><b>Not chosen yet</b></span><em>Change</em></button></li>
        <li><button type="button" data-go="1" id="sum-1" class="unset"><i><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></i><span><small>How long</small><b>3 days</b></span><em>Change</em></button></li>
        <li><button type="button" data-go="2" id="sum-2" class="unset"><i><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20v-1a6 6 0 0112 0v1M15 20v-1a4 4 0 016-3.5"/></svg></i><span><small>Who</small><b>Not chosen yet</b></span><em>Change</em></button></li>
        <li><button type="button" data-go="3" id="sum-3" class="unset"><i><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.4-7-10a4 4 0 017-2.6A4 4 0 0119 10c0 5.6-7 10-7 10z"/></svg></i><span><small>Interests and pace</small><b>A bit of everything</b></span><em>Change</em></button></li>
      </ul>
    </div>
    <a class="sum-alt" href="/plan/nearby"><i><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></i><span><b>Just a day out?</b><small>See what you can reach in 1 to 3 hours</small></span></a>
  </aside>
  </div>
  <p class="tb-foot">Plans use our own place data, live traffic from Google for travel times, and tours from Viator. We never ask for or keep your home address.</p>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
<?php if ($prefill): ?><script type="application/json" id="tb-prefill"><?= json_encode($prefill, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endif; ?><script src="<?= e(asset('assets/js/trip-builder.js')) ?>" defer></script>
