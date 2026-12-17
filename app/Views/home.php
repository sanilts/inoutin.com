<?php
/** @var array $menu @var array $reviews @var ?array $local @var ?array $thingsCountry @var ?array $tourDest */
require APP_PATH . '/Views/partials/site-header.php';
$places = $menu['places'] ?? [];
$things = $menu['things'] ?? [];
$tot = $menu['totals'] ?? [];
// banner photos: famous sights first, then places; up to five, each with its name and link
$slides = [];
foreach (array_merge($things, $places) as $p) {
    if (count($slides) >= 5) break;
    if (!empty($p['img']) && !isset($slides[$p['img']])) $slides[$p['img']] = $p;
}
$slides = array_values($slides);
$popular = array_slice($places, 0, 5);
$dayPic = $places[5]['img'] ?? ($places[0]['img'] ?? null);
$ringPins = array_slice($places, 6, 4) ?: array_slice($places, 0, 4);
// Christmas season (1 December to 6 January): a sleigh flies across the headline
$xmas = (int) date('n') === 12 || ((int) date('n') === 1 && (int) date('j') <= 6);
$rotate = ['day out', 'weekend away', 'family holiday', 'road trip', 'beach break', 'city break'];
$tryNames = array_values(array_unique(array_map(static fn($p) => $p['name'], array_slice($places, 0, 8))));
$wave = 'M2 9 C8 4 14 4 20 8.5 C25 12 31 11.5 35 6 C39 1 45 1 50 6 C55 11 61 12 66 8 C71 4 77 4 82 8';
$sq = '<svg class="sq" viewBox="0 0 84 14" aria-hidden="true"><path d="' . $wave . '"/></svg>';
$n = static fn($v) => number_format((int) $v);
$months = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Aug', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec'];
$tcats = \App\Repos\Things::CATEGORIES;
$catIcon = [
    'landmarks' => '<path d="M12 3l2 5h5l-4 3 1.5 5L12 13l-4.5 3L9 11 5 8h5z"/>',
    'historic' => '<path d="M4 21V9l4-3 4 3 4-3 4 3v12z"/><path d="M9 21v-5h6v5"/>',
    'museums' => '<path d="M3 21h18M5 21V10M10 21V10M14 21V10M19 21V10M2 10l10-6 10 6z"/>',
    'religious' => '<path d="M12 3c2 3 2 5 0 7-2-2-2-4 0-7z"/><path d="M4 15c2.5 3 5 4 8 4s5.5-1 8-4c-3-1-5.5-1-8 1-2.5-2-5-2-8-1z"/>',
    'nature' => '<path d="M3 20l6-10 4 6 3-4 5 8z"/>',
    'beaches' => '<path d="M2 18c2 1.5 4 1.5 6 0s4-1.5 6 0 4 1.5 6 0"/><path d="M12 14V4M12 4c-4 0-7 2-8 5h16c-1-3-4-5-8-5z"/>',
    'family' => '<circle cx="12" cy="7" r="3"/><path d="M6 21v-3a6 6 0 0112 0v3"/>',
    'markets' => '<path d="M5 8h14l-1 12H6z"/><path d="M9 8V6a3 3 0 016 0v2"/>',
    'venues' => '<path d="M4 10h16v10H4z"/><path d="M4 10l8-6 8 6"/>',
];
$tints = [['#EAF4FB', '#1C4A66'], ['#EAF7F1', '#0B6B4F'], ['#FDF0E3', '#8A4A12'], ['#F1EDFB', '#4A3590'], ['#FFE3EC', '#B0174C'], ['#FFF6DB', '#7A5B00']];
?>
<style>
.home{overflow:hidden;padding-bottom:8px}
.home section{margin-top:84px}
.home .wrap > section:first-child{margin-top:64px}
.home .hd{display:flex;align-items:flex-end;justify-content:space-between;gap:8px 20px;flex-wrap:wrap;margin-bottom:22px}
.home .hd h2{margin:0;font-size:clamp(26px,3.2vw,36px);letter-spacing:-.035em;line-height:1.08}
.home .hd .sq{display:block;width:84px;height:14px;margin:8px 0 0;overflow:visible}
.home .hd .sq path{fill:none;stroke:var(--hibiscus);stroke-width:3.2;stroke-linecap:round;stroke-dasharray:120;stroke-dashoffset:120}
.home .hd.in .sq path{transition:stroke-dashoffset 1.1s cubic-bezier(.65,0,.35,1) .25s;stroke-dashoffset:0}
.home .hd p{margin:8px 0 0;color:var(--muted);font-size:16.5px}
.home .hd .more{display:inline-flex;align-items:center;gap:6px;font-weight:800;color:var(--hibiscus-dark);text-decoration:none;white-space:nowrap}
.home .hd .more i{font-style:normal;transition:transform .25s}
.home .hd .more:hover i{transform:translateX(5px)}
/* ---------- banner ---------- */
.banner{position:relative;overflow:hidden;min-height:clamp(560px,calc(100vh - 69px),760px);display:flex;flex-direction:column;justify-content:flex-end;background:#2A2D4A;isolation:isolate}
.banner .sl{position:absolute;inset:0;z-index:-2;opacity:0;transition:opacity 1.4s ease}
.banner .sl.on{opacity:1}
.banner .sl img{width:100%;height:100%;object-fit:cover;object-position:center 45%;transform:scale(1.02)}
.banner .sl.on img{animation:kb 9s ease-out both}
@keyframes kb{from{transform:scale(1.02)}to{transform:scale(1.12)}}
.banner::after{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(180deg,rgba(14,16,36,0) 30%,rgba(14,16,36,.62) 100%),linear-gradient(90deg,rgba(14,16,36,.35),rgba(14,16,36,0) 55%)}
.banner .inner{position:relative;z-index:2;padding:0 0 48px;display:flex;flex-direction:column;gap:16px}
.banner .feat{align-self:flex-start;display:inline-flex;align-items:center;gap:8px;padding:8px 14px 8px 10px;border-radius:99px;background:rgba(255,255,255,.95);color:var(--ink);font-size:13.5px;font-weight:800;text-decoration:none;box-shadow:0 8px 20px -10px rgba(14,16,36,.5)}
.banner .feat i{width:9px;height:9px;border-radius:50%;background:var(--hibiscus-btn);animation:pulse 1.6s ease-in-out infinite}
.banner .feat:hover{color:var(--hibiscus-dark)}
@keyframes pulse{50%{transform:scale(1.7);opacity:.45}}
.xsky{position:absolute;left:0;top:0;z-index:2;height:0;overflow:hidden;pointer-events:none;visibility:hidden}
.xsky.go{visibility:visible}
.sleigh{position:absolute;left:0;top:var(--pad,20px);width:auto;height:clamp(62px,9.5vw,124px);overflow:visible;pointer-events:none;transform:translate3d(var(--x0,120vw),0,0);filter:drop-shadow(0 8px 12px rgba(14,16,36,.38));font-family:inherit}
.xsky.go .sleigh{animation:fly 13s linear infinite}
@keyframes fly{0%{transform:translate3d(var(--x0),0,0)}72%,100%{transform:translate3d(var(--x1),0,0)}}
.xcloud{position:absolute;left:0;top:0;z-index:3;width:auto;pointer-events:none;opacity:0;filter:drop-shadow(0 10px 16px rgba(14,16,36,.28))}
.xcloud.go{animation:cloud 13s ease-in-out infinite}
@keyframes cloud{0%{opacity:0;transform:scale(.9)}12%{opacity:1;transform:scale(1)}64%{transform:scale(1)}70%{transform:scale(1.07)}76%{transform:scale(.98)}82%{transform:scale(1);opacity:1}96%,100%{opacity:0;transform:scale(.94)}}
.snow{position:absolute;inset:0;z-index:1;width:100%;height:100%;pointer-events:none}
.sleigh .deer{animation:gallop .56s ease-in-out infinite alternate}
.sleigh .d2{animation-delay:-.28s}
@keyframes gallop{from{transform:translateY(-2px)}to{transform:translateY(2px)}}
.sleigh .leg{fill:none;stroke:#5C361A;stroke-width:4.2;stroke-linecap:round;transform-box:fill-box;animation:kick .56s ease-in-out infinite alternate}
.sleigh .lf,.sleigh .lf2{transform-origin:100% 0}.sleigh .lb,.sleigh .lb2{transform-origin:0 0}
.sleigh .lf{--k:14deg}.sleigh .lf2{--k:-12deg}.sleigh .lb{--k:-14deg}.sleigh .lb2{--k:12deg}
@keyframes kick{from{transform:rotate(0)}to{transform:rotate(var(--k))}}
.sleigh .leg.far{stroke:#3F2410}
.sleigh .glow{animation:tw 1.4s ease-in-out infinite}
.sleigh .spk{animation:spk 2.4s linear infinite}
@keyframes spk{0%{transform:translate(0,0);opacity:0}15%{opacity:1}100%{transform:translate(18px,26px);opacity:0}}
.sleigh .ant{fill:none;stroke:#E6D2A8;stroke-width:2.2;stroke-linecap:round}
.sleigh .tw{animation:tw 1.1s ease-in-out infinite}
.sleigh .tw:nth-of-type(2){animation-delay:-.4s}.sleigh .tw:nth-of-type(3){animation-delay:-.8s}
@keyframes tw{50%{opacity:.15}}
@media (prefers-reduced-motion:reduce){.xsky,.xcloud,.snow{display:none}}
.banner h1{margin:0;color:#fff;font-size:clamp(30px,5.2vw,68px);line-height:1.02;letter-spacing:-.045em;text-shadow:0 4px 30px rgba(14,16,36,.35);max-width:820px}
.rot{position:relative;display:inline-grid;vertical-align:bottom;color:#FFD2E0}
.rot span{grid-area:1/1;white-space:nowrap;opacity:0;transform:translateY(60%);transition:opacity .5s,transform .6s cubic-bezier(.2,.8,.2,1)}
.rot span.on{opacity:1;transform:none}
.rot span.out{opacity:0;transform:translateY(-60%)}
.banner .dots{position:absolute;right:max(20px,calc((100% - 1240px) / 2));top:26px;display:flex;gap:6px}
.banner .dots{gap:2px}
.banner .dots button{position:relative;width:24px;height:24px;padding:0;border:0;background:none;cursor:pointer}
.banner .dots button::before{content:"";position:absolute;left:50%;top:50%;width:10px;height:10px;margin:-5px 0 0 -5px;border-radius:99px;background:rgba(255,255,255,.55);transition:width .3s,margin .3s,background .3s}
.banner .dots button.on{width:36px}
.banner .dots button.on::before{width:28px;margin-left:-14px;background:#fff}
/* search card */
.sc{background:#fff;border-radius:24px;padding:10px;box-shadow:0 30px 60px -30px rgba(14,16,36,.7);max-width:960px}
.sc .tabs{display:flex;gap:6px;padding:4px 4px 10px;flex-wrap:wrap}
.sc .tabs button{display:inline-flex;align-items:center;gap:7px;border:0;border-radius:99px;background:#F4F4F8;color:var(--ink);font:inherit;font-weight:700;font-size:14.5px;padding:10px 16px;cursor:pointer;transition:background .2s,color .2s}
.sc .tabs button svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.sc .tabs button[aria-selected="true"]{background:var(--ink);color:#fff}
.sc .tabs button svg{flex:none}
.sc form{display:grid;gap:8px}
.sc [role=tabpanel][hidden]{display:none}
.sc .f{position:relative;display:flex;flex-direction:column;gap:2px;padding:10px 16px;border-radius:16px;background:#F4F4F8;font-size:12px;font-weight:800;color:var(--muted);min-width:0;transition:box-shadow .2s,background .2s}
.sc .f:focus-within{background:#fff;box-shadow:0 0 0 2px var(--hibiscus)}
.sc .f input,.sc .f select{border:0;outline:0;background:none;font:inherit;font-size:16.5px;font-weight:600;color:var(--ink);padding:3px 0;min-width:0;width:100%}
.sc .go{border:0;border-radius:16px;background:var(--hibiscus-btn);color:#fff;font:inherit;font-weight:800;font-size:16.5px;padding:0 30px;min-height:58px;cursor:pointer;transition:background .2s,transform .2s}
.sc .go:hover{background:var(--hibiscus-dark);transform:translateY(-1px)}
.sc .s1{grid-template-columns:minmax(0,1fr) auto}
.sc .s2{grid-template-columns:minmax(0,2fr) minmax(0,1fr) auto}
.sc .s3{grid-template-columns:minmax(0,1fr) auto}
.sc .ac{position:absolute;left:0;right:0;top:calc(100% + 6px);z-index:5;list-style:none;margin:0;padding:6px;background:#fff;border-radius:16px;box-shadow:0 20px 40px -16px rgba(14,16,36,.45);max-height:300px;overflow:auto}
.sc .ac[hidden]{display:none}
.sc .ac li{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:12px;cursor:pointer;color:var(--ink);font-size:15px;font-weight:700}
.sc .ac li small{color:var(--muted);font-weight:600}
.sc .ac li img{width:36px;height:36px;border-radius:10px;object-fit:cover;background:var(--hibiscus-soft)}
.sc .ac li.on,.sc .ac li:hover{background:var(--bg-soft)}
.banner .stats{display:flex;flex-wrap:wrap;gap:6px 22px;color:#fff;font-size:14.5px;font-weight:600}
.banner .stats b{font-size:17px;font-variant-numeric:tabular-nums}
/* ---------- category tiles ---------- */
.cats{display:grid;grid-template-columns:repeat(auto-fit,minmax(118px,1fr));gap:12px}
.cats a{display:flex;flex-direction:column;align-items:center;gap:8px;padding:20px 10px 16px;border-radius:22px;text-decoration:none;font-weight:800;font-size:14.5px;text-align:center;transition:transform .3s cubic-bezier(.2,.8,.2,1),box-shadow .3s}
.cats a:hover{transform:translateY(-5px);box-shadow:0 18px 30px -20px rgba(14,16,36,.45)}
.cats a svg{width:34px;height:34px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;transition:transform .4s cubic-bezier(.3,1.6,.5,1)}
.cats a:hover svg{transform:scale(1.15) rotate(-6deg)}
.cats a small{font-weight:700;font-size:12.5px;opacity:.75}
/* ---------- near you: a grid, no sideways scrolling ---------- */
.car .track{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:22px 18px}
.car .it{display:flex;flex-direction:column;text-decoration:none;color:var(--ink);min-width:0}
.car .it .pic{position:relative;aspect-ratio:4/3;border-radius:20px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/30% no-repeat;transition:transform .35s cubic-bezier(.2,.8,.2,1),box-shadow .35s}
.car .it:hover .pic{transform:translateY(-5px);box-shadow:0 20px 36px -24px rgba(14,16,36,.55)}
.car .it img{width:100%;height:100%;object-fit:cover;transition:transform 1.2s cubic-bezier(.2,.8,.2,1)}
.car .it:hover img{transform:scale(1.07)}
.car .it .rk{position:absolute;top:10px;left:10px;background:#fff;color:var(--ink);font-weight:800;font-size:12.5px;padding:4px 10px;border-radius:99px}
.car .it b{margin:11px 2px 0;font-size:16.5px;transition:color .2s}
.car .it:hover b{color:var(--hibiscus-dark)}
.car .it small{margin:2px 2px 0;font-size:13.5px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
/* ---------- popular bento ---------- */
.bento{display:grid;grid-template-columns:repeat(4,1fr);grid-template-rows:240px 240px;gap:14px}
.bento a{position:relative;display:block;border-radius:26px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/30% no-repeat;color:#fff;text-decoration:none}
.bento a:first-child{grid-column:1/3;grid-row:1/3}
.bento img{width:100%;height:100%;object-fit:cover;transition:transform 1.2s cubic-bezier(.2,.8,.2,1)}
.bento a:hover img{transform:scale(1.08)}
.bento span{position:absolute;inset:auto 0 0 0;padding:50px 18px 16px;background:linear-gradient(transparent,rgba(14,16,36,.8));display:flex;flex-direction:column}
.bento b{font-size:21px;letter-spacing:-.01em;line-height:1.15}
.bento a:first-child b{font-size:clamp(28px,3vw,40px)}
.bento small{font-size:14px;font-weight:600;opacity:.9}
/* ---------- top 10 ---------- */
.top10{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 18px}
.top10 a{min-width:0}
.top10 a{display:flex;align-items:center;gap:16px;padding:10px 14px 10px 10px;border-radius:20px;border:1px solid var(--line);background:#fff;text-decoration:none;color:var(--ink);transition:border-color .2s,transform .3s cubic-bezier(.2,.8,.2,1),box-shadow .3s}
.top10 a:hover{border-color:var(--hibiscus);transform:translateX(4px);box-shadow:0 16px 30px -24px rgba(14,16,36,.5)}
.top10 .no{flex:none;width:42px;text-align:center;font-size:30px;font-weight:800;letter-spacing:-.04em;color:var(--hibiscus)}
.top10 .th{position:relative;flex:none;display:grid;place-items:center;width:96px;height:72px;border-radius:14px;overflow:hidden}
.top10 .th svg{width:32px;height:32px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;transition:transform .4s cubic-bezier(.3,1.6,.5,1)}
.top10 a:hover .th svg{transform:scale(1.15) rotate(-6deg)}
.top10 .th img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .8s cubic-bezier(.2,.8,.2,1)}
.top10 a:hover .th img{transform:scale(1.08)}
.top10 .tx{display:flex;flex-direction:column;gap:2px;min-width:0}
.top10 .tx b{font-size:16.5px;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.top10 .tx small{font-size:13.5px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.top10 .tx .badge{align-self:flex-start;margin-top:3px}
/* ---------- day out ---------- */
.dayout{position:relative;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);border-radius:32px;overflow:hidden;background:var(--hibiscus-btn)}
.dayout .txt{position:relative;padding:50px 46px;color:#fff}
.dayout h2{margin:0;font-size:clamp(30px,3.6vw,44px);letter-spacing:-.035em;line-height:1.05}
.dayout p{margin:14px 0 26px;font-size:17px;line-height:1.55;color:#FFE3EC;max-width:440px}
.dayout .go{display:inline-flex;align-items:center;gap:8px;min-height:56px;padding:0 24px;border-radius:16px;background:#fff;color:var(--ink);font-weight:800;font-size:16px;text-decoration:none;transition:transform .2s,background .2s,color .2s}
.dayout .go:hover{background:var(--ink);color:#fff;transform:translateY(-2px)}
.reach{position:relative;min-height:340px;background:#FF7AA2 url(/assets/img/symbol.svg) center/24% no-repeat;overflow:hidden}
.reach img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;animation:kb2 24s ease-in-out infinite alternate}
@keyframes kb2{to{transform:scale(1.15) translate(-2%,-2%)}}
.reach::after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(240,48,110,.35),transparent 40%)}
.reach .ring{position:absolute;z-index:1;left:50%;top:50%;width:70px;height:70px;margin:-35px 0 0 -35px;border-radius:50%;border:2px solid rgba(255,255,255,.9);background:rgba(255,255,255,.12);animation:ring 3.6s cubic-bezier(.2,.6,.3,1) infinite}
.reach .ring:nth-of-type(2){animation-delay:1.2s}.reach .ring:nth-of-type(3){animation-delay:2.4s}
@keyframes ring{from{transform:scale(.3);opacity:1}to{transform:scale(5);opacity:0}}
.reach .me{position:absolute;z-index:2;left:50%;top:50%;width:26px;height:26px;margin:-13px 0 0 -13px;border-radius:50%;background:var(--ink);border:4px solid #fff;box-shadow:0 6px 16px rgba(14,16,36,.4)}
.reach .pin{position:absolute;z-index:2;display:flex;align-items:center;gap:6px;background:#fff;color:var(--ink);font-weight:800;font-size:12.5px;padding:5px 10px 5px 6px;border-radius:99px;box-shadow:0 10px 22px -10px rgba(14,16,36,.6);animation:pinpop 7.2s ease-in-out infinite}
.reach .pin i{width:10px;height:10px;border-radius:50%;background:var(--hibiscus-btn)}
.reach .p1{left:14%;top:20%;animation-delay:.4s}.reach .p2{right:10%;top:28%;animation-delay:1.6s}.reach .p3{left:20%;bottom:18%;animation-delay:2.8s}.reach .p4{right:16%;bottom:24%;animation-delay:4s}
@keyframes pinpop{0%,8%{opacity:0;transform:translateY(8px) scale(.6)}14%,78%{opacity:1;transform:none}86%,100%{opacity:0;transform:translateY(-6px) scale(.9)}}
/* ---------- reviews ---------- */
.revs{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.rv1{display:flex;flex-direction:column;border:1px solid var(--line);border-radius:24px;overflow:hidden;text-decoration:none;color:var(--ink);background:#fff;transition:transform .35s cubic-bezier(.2,.8,.2,1),box-shadow .35s,border-color .2s}
.rv1:hover{border-color:var(--hibiscus);transform:translateY(-5px);box-shadow:0 26px 46px -30px rgba(14,16,36,.45)}
.rv1 .top{display:flex;align-items:center;gap:12px;padding:14px 16px;border-bottom:1px solid var(--line)}
.rv1 .top i{flex:none;width:52px;height:52px;border-radius:14px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/60% no-repeat}
.rv1 .top img{width:100%;height:100%;object-fit:cover}
.rv1 .top b{display:block;font-size:15.5px;line-height:1.25}
.rv1 .top small{color:var(--muted);font-size:13px}
.rv1 .txt{padding:14px 16px 18px}
.rv1 h3{margin:8px 0 6px;font-size:16.5px}
.rv1 p{margin:0;color:var(--muted);font-size:14.5px;line-height:1.55;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.rv1 .by{margin-top:10px;font-size:13px;font-weight:700}
.home .tours{margin-top:84px}
.home .tours .sechead h2{font-size:clamp(26px,3.2vw,36px);letter-spacing:-.035em}
@media (max-width:1000px){
  .car .track{grid-template-columns:repeat(3,minmax(0,1fr))}.car .it:nth-child(n+7){display:none}
  .top10{grid-template-columns:minmax(0,1fr)}
  .revs{grid-template-columns:minmax(0,1fr)}
  .banner .inner{padding:0 0 34px}
  .dayout{grid-template-columns:1fr}.reach{min-height:240px;order:-1}
  .sc .s2{grid-template-columns:1fr 1fr}.sc .s2 .f:first-child{grid-column:1/-1}
}
@media (max-width:640px){
  .home section{margin-top:56px}
  .home .hd h2{font-size:26px}
  .banner{min-height:0;padding-top:170px}
  .banner .inner{padding:0 0 18px;gap:12px}
  .banner .dots{right:20px;top:16px}
  .banner .feat{font-size:12.5px;padding:6px 12px 6px 9px}
  .banner .stats{font-size:13px;gap:4px 14px}.banner .stats b{font-size:15px}.banner .stats span:last-child{display:none}
  .sc{padding:8px;border-radius:20px}
  .sc .tabs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px;padding:2px 2px 8px}
  .sc .tabs button{justify-content:center;padding:10px 6px;font-size:13.5px;gap:5px;min-height:44px}
  .sc .tabs .lg{display:none}
  .sc .s1,.sc .s2,.sc .s3{grid-template-columns:1fr}
  .sc .go{min-height:54px}
  .car .track{grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 12px}.car .it:nth-child(n+5){display:none}.car .it b{font-size:15px}
  .bento{grid-template-columns:1fr 1fr;grid-template-rows:240px 150px 150px}
  .bento a:first-child{grid-column:1/3;grid-row:1}
  .bento b{font-size:17px}
  .top10 .th{width:76px;height:60px}.top10 .no{width:30px;font-size:24px}
  .dayout .txt{padding:32px 24px}
}
@media (max-width:380px){
  .banner{padding-top:140px}
  .sc .tabs button svg{display:none}
  .car .it small{display:none}
  .cats{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (min-width:1600px){
  .banner .inner{padding-bottom:64px}
}
</style>
<main class="home">
    <div class="banner">
      <?php foreach ($slides as $i => $sl): ?>
        <div class="sl<?= $i === 0 ? ' on' : '' ?>" data-name="<?= e($sl['name']) ?>" data-url="<?= e($sl['url']) ?>"><img <?= wide_img($sl['img']) ?> alt="" width="1600" height="900" decoding="async"<?= $i ? ' loading="lazy"' : ' fetchpriority="high"' ?>></div>
      <?php endforeach; ?>
      <?php if (count($slides) > 1): ?>
        <div class="dots" role="group" aria-label="Featured photos"><?php foreach ($slides as $i => $sl): ?><button type="button" aria-label="Show <?= e($sl['name']) ?>"<?= $i === 0 ? ' class="on" aria-pressed="true"' : ' aria-pressed="false"' ?> data-i="<?= $i ?>"></button><?php endforeach; ?></div>
      <?php endif; ?>
      <?php if ($xmas): ?><canvas class="snow" id="snow" aria-hidden="true"></canvas><?php endif; ?>
      <div class="inner wrap">
        <?php if ($slides): ?><a class="feat" id="feat" href="<?= e($slides[0]['url']) ?>"><i aria-hidden="true"></i><span>Featured: <span id="feat-n"><?= e($slides[0]['name']) ?></span></span></a><?php endif; ?>
<?php if ($xmas): ?><div class="xsky" id="xsky" aria-hidden="true"><?php require APP_PATH . '/Views/partials/xmas-sleigh.php'; ?></div>
        <svg class="xcloud" id="xcloud" viewBox="0 0 240 130" aria-hidden="true" focusable="false"><defs><linearGradient id="xc-g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFFFFF"/><stop offset=".55" stop-color="#F4F7FB"/><stop offset="1" stop-color="#CBD5E3"/></linearGradient><radialGradient id="xc-h" cx=".4" cy=".3" r=".6"><stop offset="0" stop-color="#fff"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient><filter id="xc-s" x="-10%" y="-10%" width="120%" height="120%"><feGaussianBlur stdDeviation="1.4"/></filter></defs><g filter="url(#xc-s)" fill="url(#xc-g)"><circle cx="58" cy="78" r="34"/><circle cx="96" cy="54" r="40"/><circle cx="142" cy="48" r="36"/><circle cx="182" cy="70" r="32"/><circle cx="34" cy="92" r="24"/><circle cx="212" cy="92" r="20"/><rect x="30" y="74" width="186" height="42" rx="21"/></g><g fill="url(#xc-h)"><circle cx="92" cy="46" r="30"/><circle cx="140" cy="40" r="26"/><circle cx="56" cy="70" r="22"/></g></svg>
        <?php endif; ?>
        <h1><span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)">Plan the perfect trip</span><span aria-hidden="true">Plan the perfect <span class="rot" id="rot"><?php foreach ($rotate as $i => $w): ?><span<?= $i === 0 ? ' class="on"' : '' ?>><?= e($w) ?></span><?php endforeach; ?></span></span></h1>

        <div class="sc">
          <div class="tabs" role="tablist" aria-label="What are you looking for?">
            <button type="button" role="tab" id="tb1" aria-controls="sf1" aria-selected="true"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>Search</button>
            <button type="button" role="tab" id="tb2" aria-controls="sf2" aria-selected="false" tabindex="-1"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><span>Plan<span class="lg"> a trip</span></span></button>
            <button type="button" role="tab" id="tb3" aria-controls="sf3" aria-selected="false" tabindex="-1"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><span>Day out<span class="lg"> near me</span></span></button>
          </div>
          <div role="tabpanel" id="sf1" aria-labelledby="tb1"><form class="s1" action="/search" method="get">
            <label class="f">Where to?<input id="hq" name="q" type="search" placeholder="Places to go, things to do" autocomplete="off" minlength="2" maxlength="80" required data-try="<?= e(json_encode($tryNames, JSON_UNESCAPED_UNICODE)) ?>"></label>
            <button class="go" type="submit">Search</button>
          </form></div>
          <div role="tabpanel" id="sf2" aria-labelledby="tb2" hidden><form class="s2" action="/plan" method="get">
            <label class="f">Where to?<input id="pw" type="text" placeholder="Pick a destination" autocomplete="off" maxlength="60" aria-autocomplete="list" aria-controls="pw-ac"><input type="hidden" name="to" id="pw-id"><ul class="ac" id="pw-ac" role="listbox" hidden></ul></label>
            <label class="f">How long?<select name="days"><option value="1">1 day</option><option value="2" selected>2 days (a weekend)</option><option value="3">3 days</option><option value="5">5 days</option><option value="7">A week</option></select></label>
            <button class="go" type="submit">Build my plan</button>
          </form></div>
          <div role="tabpanel" id="sf3" aria-labelledby="tb3" hidden><form class="s3" action="/plan/nearby" method="get">
            <div class="f" style="justify-content:center"><span style="font-size:16px;font-weight:700;color:var(--ink)">See every place you can reach in 1, 2 or 3 hours, with driving times that take traffic into account.</span></div>
            <button class="go" type="submit">Find a day out</button>
          </form></div>
        </div>
        <?php if (($tot['destinations'] ?? 0) > 0): ?>
          <div class="stats"><span><b data-n="<?= (int) $tot['destinations'] ?>"><?= $n($tot['destinations']) ?></b> destinations</span><?php if (($tot['things'] ?? 0) > 0): ?><span><b data-n="<?= (int) $tot['things'] ?>"><?= $n($tot['things']) ?></b> things to do</span><?php endif; ?><span><b data-n="<?= (int) $tot['countries'] ?>"><?= $n($tot['countries']) ?></b> countries</span><span>Free to use</span></div>
        <?php endif; ?>
      </div>
    </div>

  <div class="wrap">
    <?php if ($thingsCountry && $thingsCountry['counts']): $tcn = $thingsCountry['country']; $k = 0; ?>
      <section aria-labelledby="h-cats">
        <div class="hd rv"><div><h2 id="h-cats">Things to do in <?= e($tcn['name']) ?></h2><?= $sq ?><p>Pick what you are in the mood for.</p></div><a class="more" href="/destinations/<?= e($tcn['slug']) ?>/things-to-do">See all <i>&rarr;</i></a></div>
        <div class="cats" data-reveal>
          <?php foreach ($tcats as $key => $label): if (empty($thingsCountry['counts'][$key])) continue; [$bg, $fg] = $tints[$k++ % count($tints)]; ?>
            <a href="/destinations/<?= e($tcn['slug']) ?>/things-to-do?type=<?= e($key) ?>" style="background:<?= $bg ?>;color:<?= $fg ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $catIcon[$key] ?? $catIcon['landmarks'] ?></svg><?= e($label) ?><small><?= (int) $thingsCountry['counts'][$key] ?> places</small></a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if (!empty($local['places'])): $lc = $local['country']; ?>
      <section aria-labelledby="h-local">
        <div class="hd rv"><div><h2 id="h-local">Explore near you</h2><?= $sq ?><p>The best places to visit in <?= e($lc['name']) ?>.</p></div><a class="more" href="/destinations/<?= e($lc['slug']) ?>">All <?= (int) $lc['dest_count'] ?> places <i>&rarr;</i></a></div>
        <div class="car">
          <div class="track" id="near" data-reveal>
            <?php foreach ($local['places'] as $d): ?>
              <a class="it" href="/destinations/<?= e($lc['slug']) ?>/<?= e($d['slug']) ?>"><span class="pic"><img src="/media/d/<?= (int) $d['id'] ?>" alt="" loading="lazy" decoding="async" width="300" height="300" onerror="this.remove()"><?php if ((int) $d['rank_in_country'] > 0): ?><span class="rk">#<?= (int) $d['rank_in_country'] ?></span><?php endif; ?></span><b><?= e($d['name']) ?></b><small><?= e($d['description'] ? ucfirst($d['description']) : (\App\Repos\Places::CATEGORIES[$d['category']] ?? $lc['name'])) ?></small></a>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($popular): ?>
      <section aria-labelledby="h-pop">
        <div class="hd rv"><div><h2 id="h-pop">Popular destinations</h2><?= $sq ?><p>The world's most loved places, with things to do and ready-made plans.</p></div><a class="more" href="/destinations">All destinations <i>&rarr;</i></a></div>
        <div class="bento" data-reveal>
          <?php foreach ($popular as $p): ?>
            <a href="<?= e($p['url']) ?>"><img src="<?= e($p['img']) ?>" alt="" loading="lazy" decoding="async" width="600" height="450" onerror="this.remove()"><span><b><?= e($p['name']) ?></b><small><?= e($p['country']) ?></small></span></a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($tourDest): $toursName = $tourDest['name']; $toursParam = 'd'; $toursId = (int) $tourDest['id']; require APP_PATH . '/Views/partials/tours.php'; endif; ?>

    <?php if ($thingsCountry && $thingsCountry['top']): $tcn = $thingsCountry['country']; ?>
      <section aria-labelledby="h-top">
        <div class="hd rv"><div><h2 id="h-top">Top <?= count($thingsCountry['top']) ?> things to do in <?= e($tcn['name']) ?></h2><?= $sq ?><p>The sights travellers know and love most.</p></div><a class="more" href="/destinations/<?= e($tcn['slug']) ?>/things-to-do">See the full list <i>&rarr;</i></a></div>
        <div class="top10" data-reveal>
          <?php foreach ($thingsCountry['top'] as $i => $t): ?>
            <a href="/things-to-do/<?= e($tcn['slug']) ?>/<?= e($t['slug']) ?>"><span class="no"><?= $i + 1 ?></span><?php [$tbg, $tfg] = $tints[$i % count($tints)]; ?><span class="th" style="background:<?= $tbg ?>;color:<?= $tfg ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $catIcon[$t['category']] ?? $catIcon['landmarks'] ?></svg><?php if ($t['image_file']): ?><img src="/media/a/<?= (int) $t['id'] ?>?s=s" alt="" loading="lazy" decoding="async" width="96" height="72" onerror="this.remove()"><?php endif; ?></span><span class="tx"><b><?= e($t['name']) ?></b><small><?= e(trim(($tcats[$t['category']] ?? '') . ($t['dest_name'] ? ' · ' . $t['dest_name'] : ''), ' ·')) ?></small><?php if ((int) $t['heritage'] === 1): ?><span class="badge">World Heritage</span><?php endif; ?></span></a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <section aria-labelledby="h-day">
      <div class="dayout rv">
        <div class="txt">
          <h2 id="h-day">Got a free day? Get out.</h2>
          <p>Tell us how long you want to travel. We show the places you can reach, with driving times that take traffic into account.</p>
          <a class="go" href="/plan/nearby">Find a day out near me <span aria-hidden="true">&rarr;</span></a>
        </div>
        <div class="reach" aria-hidden="true">
          <?php if ($dayPic): ?><img src="<?= e($dayPic) ?>" alt="" loading="lazy" decoding="async" width="600" height="400" onerror="this.remove()"><?php endif; ?>
          <i class="ring"></i><i class="ring"></i><i class="ring"></i><i class="me"></i>
          <?php foreach ($ringPins as $k2 => $rp): ?><span class="pin p<?= $k2 + 1 ?>"><i></i><?= e($rp['name']) ?></span><?php endforeach; ?>
        </div>
      </div>
    </section>

    <?php if ($reviews): ?>
      <section aria-labelledby="h-rev">
        <div class="hd rv"><div><h2 id="h-rev">Fresh from travellers</h2><?= $sq ?><p>Real reviews from inoutin members.</p></div><a class="more" href="/review-guidelines">How reviews work <i>&rarr;</i></a></div>
        <div class="revs" data-reveal>
          <?php foreach ($reviews as $r): $vm = (string) $r['visit_month']; ?>
            <a class="rv1" href="<?= e($r['subject_url'] . '#reviews') ?>">
              <div class="top"><i><?php if ($r['subject_img']): ?><img src="<?= e($r['subject_img']) ?>?s=s" alt="" loading="lazy" decoding="async" width="52" height="52" onerror="this.remove()"><?php endif; ?></i><div><b><?= e($r['subject_name']) ?></b><small><?= e($r['country']) ?></small></div></div>
              <div class="txt">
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
  </div>
</main>
<script>
(function () {
  var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  /* banner photos: fade from one place to the next; the dots and the Featured label follow */
  var sl = [].slice.call(document.querySelectorAll('.banner .sl')), dots = [].slice.call(document.querySelectorAll('.banner .dots button'));
  var feat = document.getElementById('feat'), featN = document.getElementById('feat-n'), cur = 0, timer = null;
  function show(i) {
    if (!sl.length) return;
    sl[cur].classList.remove('on'); if (dots[cur]) { dots[cur].classList.remove('on'); dots[cur].setAttribute('aria-pressed', 'false'); }
    cur = (i + sl.length) % sl.length;
    sl[cur].classList.add('on'); if (dots[cur]) { dots[cur].classList.add('on'); dots[cur].setAttribute('aria-pressed', 'true'); }
    if (feat) { feat.href = sl[cur].getAttribute('data-url'); featN.textContent = sl[cur].getAttribute('data-name'); }
  }
  function auto() { clearInterval(timer); if (!still && sl.length > 1) timer = setInterval(function () { show(cur + 1); }, 6500); }
  dots.forEach(function (d) { d.addEventListener('click', function () { show(+d.getAttribute('data-i')); auto(); }); });
  auto();
  /* rotating word in the headline */
  var rot = document.getElementById('rot');
  if (rot && !still) {
    var w = rot.children, ri = 0;
    rot.style.minWidth = Math.max.apply(null, [].map.call(w, function (s) { return s.offsetWidth; })) + 'px';
    setInterval(function () {
      var c = w[ri]; c.classList.remove('on'); c.classList.add('out');
      setTimeout(function () { c.classList.remove('out'); }, 600);
      ri = (ri + 1) % w.length; w[ri].classList.add('on');
    }, 2400);
  }
  /* Christmas: the sleigh flies in a straight line from the right and disappears into a cloud beside the headline */
  var sky = document.getElementById('xsky'), sleigh = document.getElementById('sleigh'), cloud = document.getElementById('xcloud');
  if (sky && sleigh && cloud && rot && !still) {
    var inner = sky.parentNode;
    var place = function () {
      var b = inner.getBoundingClientRect(), r = rot.getBoundingClientRect(), sr = sleigh.getBoundingClientRect();
      var h = sr.height, sw = sr.width, pad = Math.round(h * .25);
      var ch = Math.round(h * 1.4), cw = Math.round(ch * 240 / 130);
      var cx = r.right - b.left + 18 + cw / 2, cy = r.top - b.top + r.height / 2;
      var card = inner.querySelector('.sc');
      if (card) {
        // keep the cloud (and the sleigh line) clear of the search box below the headline
        var lim = card.getBoundingClientRect().top - b.top - 8;
        if (cy + ch * .44 > lim) cy = lim - ch * .44;
      }
      if (window.innerWidth - (b.left + cx) < cw + 120) {
        // small screens: the cloud sits over the photo above the Featured label
        var f = document.getElementById('feat'), ft = f ? f.getBoundingClientRect().top : r.top;
        cx = Math.round(b.width * .32); cy = Math.max(-b.top + 90 + h / 2, ft - b.top - h / 2 - 24);
      }
      sky.style.left = cx + 'px'; sky.style.top = (cy - h / 2 - pad) + 'px';
      sky.style.width = Math.max(0, window.innerWidth - (b.left + cx)) + 'px'; sky.style.height = (h + pad * 2) + 'px';
      sky.style.setProperty('--pad', pad + 'px');
      sky.style.setProperty('--x0', (window.innerWidth - (b.left + cx) + 10) + 'px');
      sky.style.setProperty('--x1', (-sw - 10) + 'px');
      cloud.style.height = ch + 'px'; cloud.style.left = (cx - cw / 2) + 'px'; cloud.style.top = (cy - ch / 2) + 'px';
      sky.classList.remove('go'); cloud.classList.remove('go'); void sky.offsetWidth;
      sky.classList.add('go'); cloud.classList.add('go');
    };
    place();
    window.addEventListener('resize', place);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(place);
  }
  /* Christmas: gentle snowfall over the banner photo (stops when scrolled away) */
  var snow = document.getElementById('snow');
  if (snow && snow.getContext && !still) {
    var sx = snow.getContext('2d'), flakes = [], SW = 0, SH = 0, live = true, dpr = Math.min(2, window.devicePixelRatio || 1);
    var sizeSnow = function () {
      SW = snow.clientWidth; SH = snow.clientHeight; snow.width = SW * dpr; snow.height = SH * dpr; sx.setTransform(dpr, 0, 0, dpr, 0, 0);
      flakes = []; for (var i = 0, n = Math.round(Math.min(110, SW / 12)); i < n; i++) flakes.push({ x: Math.random() * SW, y: Math.random() * SH, r: .7 + Math.random() * 2.6, v: .25 + Math.random() * .8, d: Math.random() * 6.28, a: .35 + Math.random() * .55 });
    };
    var fall = function () {
      if (!live) return;
      sx.clearRect(0, 0, SW, SH); sx.fillStyle = '#fff';
      for (var i = 0; i < flakes.length; i++) {
        var f = flakes[i]; f.y += f.v; f.d += .012; f.x += Math.sin(f.d) * .35 * f.r;
        if (f.y > SH + 4) { f.y = -4; f.x = Math.random() * SW; }
        sx.globalAlpha = f.a; sx.beginPath(); sx.arc(f.x, f.y, f.r, 0, 6.2832); sx.fill();
      }
      requestAnimationFrame(fall);
    };
    sizeSnow(); window.addEventListener('resize', sizeSnow);
    if ('IntersectionObserver' in window) new IntersectionObserver(function (e) { var was = live; live = e[0].isIntersecting; if (live && !was) fall(); }).observe(snow);
    fall();
  }
  /* search card tabs */
  var tabs = [].slice.call(document.querySelectorAll('.sc [role=tab]'));
  function pick(t, how) {
    tabs.forEach(function (x) {
      var on = x === t; x.setAttribute('aria-selected', String(on)); x.tabIndex = on ? 0 : -1;
      document.getElementById(x.getAttribute('aria-controls')).hidden = !on;
    });
    if (how === 'key') { t.focus(); return; }
    var f = document.getElementById(t.getAttribute('aria-controls')).querySelector('input:not([type=hidden]),select,button');
    if (f) setTimeout(function () { f.focus(); }, 30);
  }
  tabs.forEach(function (t, i) {
    t.addEventListener('click', function () { pick(t); });
    t.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); pick(tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length], 'key'); }
    });
  });
  /* search box shows example places, letter by letter */
  var q = document.getElementById('hq'), names = [];
  try { names = JSON.parse(q.getAttribute('data-try') || '[]'); } catch (e) {}
  if (q && names.length && !still) {
    var n = 0, c = 0, del = false;
    (function type() {
      if (document.activeElement === q || q.value) { q.placeholder = 'Places to go, things to do'; setTimeout(type, 1500); return; }
      var word = names[n]; c += del ? -1 : 1;
      q.placeholder = 'Try "' + word.slice(0, c) + (c < word.length || del ? '' : '"');
      if (!del && c === word.length) { del = true; setTimeout(type, 1600); return; }
      if (del && c === 0) { del = false; n = (n + 1) % names.length; setTimeout(type, 350); return; }
      setTimeout(type, del ? 35 : 85);
    })();
  }
  /* "Plan a trip": pick a destination from our list */
  var pw = document.getElementById('pw'), pid = document.getElementById('pw-id'), ac = document.getElementById('pw-ac'), at = null, items = [], sel = -1;
  function close() { ac.hidden = true; pw.setAttribute('aria-expanded', 'false'); sel = -1; }
  function choose(r) { pw.value = r.label; pid.value = r.id; close(); }
  function draw() {
    ac.textContent = '';
    items.forEach(function (r, i) {
      var li = document.createElement('li'); li.setAttribute('role', 'option'); li.id = 'pw-o' + i;
      if (i === sel) { li.className = 'on'; pw.setAttribute('aria-activedescendant', li.id); }
      if (r.photo) { var im = new Image(); im.src = r.photo; im.alt = ''; li.appendChild(im); }
      var t = document.createElement('span'); t.textContent = r.label + ' '; var s = document.createElement('small'); s.textContent = r.detail || ''; t.appendChild(s); li.appendChild(t);
      li.addEventListener('mousedown', function (e) { e.preventDefault(); choose(r); });
      ac.appendChild(li);
    });
    ac.hidden = !items.length; pw.setAttribute('aria-expanded', String(!!items.length));
  }
  if (pw) {
    pw.addEventListener('input', function () {
      pid.value = ''; clearTimeout(at); var v = pw.value.trim();
      if (v.length < 2) { items = []; draw(); return; }
      at = setTimeout(function () {
        fetch('/api/destinations/search?q=' + encodeURIComponent(v)).then(function (r) { return r.json(); }).then(function (d) { items = (d.results || []).slice(0, 7); sel = -1; draw(); }).catch(function () {});
      }, 180);
    });
    pw.addEventListener('keydown', function (e) {
      if (ac.hidden) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); sel = Math.min(items.length - 1, sel + 1); draw(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(0, sel - 1); draw(); }
      else if (e.key === 'Enter' && sel >= 0) { e.preventDefault(); choose(items[sel]); }
      else if (e.key === 'Escape') close();
    });
    pw.addEventListener('blur', function () { setTimeout(close, 120); });
    document.querySelector('#sf2 form').addEventListener('submit', function () { if (!pid.value && items[0]) pid.value = items[0].id; });
  }
  /* numbers count up */
  var nums = [].slice.call(document.querySelectorAll('.stats b[data-n]'));
  if (nums.length && !still) nums.forEach(function (el) {
    var to = +el.getAttribute('data-n'), t0 = performance.now(), d = 1400;
    (function step(t) { var p = Math.min(1, (t - t0) / d), v = Math.round(to * (1 - Math.pow(1 - p, 3))); el.textContent = v.toLocaleString('en'); if (p < 1) requestAnimationFrame(step); })(t0);
  });
})();
</script>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
