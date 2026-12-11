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
// photos for the animated hero: each tile swaps between two pictures
$pool = [];
foreach (array_merge($things, $places) as $p) {
    if (!isset($pool[$p['img']])) $pool[$p['img']] = $p;
}
$pool = array_values($pool);
$tiles = [];
foreach ($hero as $i => $h) {
    $alt = $pool[$i + 5] ?? null;
    $tiles[] = [$h, $alt && $alt['img'] !== $h['img'] ? $alt : null];
}
// the moving strip of places under the hero
$strip = array_slice(array_values(array_filter($places, static fn($x) => !empty($x['img']))), 0, 16);
$rotate = ['day out', 'weekend away', 'family holiday', 'road trip', 'beach break', 'city break'];
$tryNames = array_values(array_unique(array_map(static fn($p) => $p['name'], array_slice($places, 0, 8))));
$ringPins = array_slice($places, 6, 4) ?: array_slice($places, 0, 4);
$wave = 'M2 9 C8 4 14 4 20 8.5 C25 12 31 11.5 35 6 C39 1 45 1 50 6 C55 11 61 12 66 8 C71 4 77 4 82 8';
$months = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Aug', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec'];
?>
<style>
.home{overflow:hidden}
.home section{margin-top:96px}
.home .hd{display:flex;align-items:flex-end;justify-content:space-between;gap:8px 20px;flex-wrap:wrap;margin-bottom:22px}
.home .hd h2{margin:0;font-size:clamp(28px,3.4vw,40px);letter-spacing:-.035em;line-height:1.08}
.home .hd .sq{display:block;width:84px;height:14px;margin:8px 0 0;overflow:visible}
.home .hd .sq path{fill:none;stroke:var(--hibiscus);stroke-width:3.2;stroke-linecap:round;stroke-dasharray:120;stroke-dashoffset:120}
.home .hd.in .sq path{transition:stroke-dashoffset 1.1s cubic-bezier(.65,0,.35,1) .25s;stroke-dashoffset:0}
.home .hd p{margin:8px 0 0;color:var(--muted);font-size:16.5px}
.home .hd > a{display:inline-flex;align-items:center;gap:6px;font-weight:800;color:var(--hibiscus-dark);text-decoration:none;white-space:nowrap}
.home .hd > a i{display:inline-block;transition:transform .25s}
.home .hd > a:hover i{transform:translateX(5px)}
/* ---------- hero ---------- */
.herox{position:relative;isolation:isolate;padding:40px 0 30px}
.herox .blob{position:absolute;z-index:-1;border-radius:50%;filter:blur(60px);opacity:.55;animation:blob 18s ease-in-out infinite alternate}
.herox .b1{width:520px;height:520px;background:#FFC2D4;top:-180px;right:-120px}
.herox .b2{width:420px;height:420px;background:#FFE29A;top:180px;left:-160px;animation-duration:22s;animation-delay:-6s}
.herox .b3{width:360px;height:360px;background:#B9EBDD;bottom:-140px;right:28%;animation-duration:26s;animation-delay:-11s}
@keyframes blob{0%{transform:translate(0,0) scale(1)}50%{transform:translate(40px,-30px) scale(1.12)}100%{transform:translate(-30px,25px) scale(.94)}}
.hero2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.05fr);gap:52px;align-items:center}
.hero2 .eyebrow{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:99px;background:#fff;box-shadow:0 6px 20px -10px rgba(240,48,110,.6);color:var(--hibiscus-dark);font-weight:800;font-size:14px}
.hero2 .eyebrow i{width:8px;height:8px;border-radius:50%;background:var(--hibiscus);animation:pulse 1.6s ease-in-out infinite}
@keyframes pulse{50%{transform:scale(1.7);opacity:.45}}
.hero2 h1{margin:18px 0 0;font-size:clamp(40px,5.6vw,70px);line-height:1.02;letter-spacing:-.045em}
.rot{position:relative;display:inline-grid;vertical-align:bottom;color:var(--hibiscus)}
.rot span{grid-area:1/1;white-space:nowrap;opacity:0;transform:translateY(60%) rotateX(-40deg);transition:opacity .5s,transform .6s cubic-bezier(.2,.8,.2,1)}
.rot span.on{opacity:1;transform:none}
.rot span.out{opacity:0;transform:translateY(-60%) rotateX(40deg)}
.rot::after{content:"";position:absolute;left:0;right:0;bottom:.02em;height:.14em;border-radius:99px;background:#FFD6E3;z-index:-1}
.hero2 .lead{margin:18px 0 0;font-size:clamp(17px,1.6vw,19.5px);color:var(--muted);max-width:520px;line-height:1.55}
.hsearch{display:flex;gap:8px;margin-top:28px;padding:8px;border-radius:22px;background:#fff;border:2px solid transparent;box-shadow:0 22px 50px -26px rgba(14,16,36,.45),0 0 0 1px var(--line);max-width:560px;transition:box-shadow .25s,border-color .25s,transform .25s}
.hsearch:focus-within{border-color:var(--hibiscus);transform:translateY(-2px);box-shadow:0 26px 60px -26px rgba(240,48,110,.55)}
.hsearch svg{flex:none;width:22px;height:22px;margin:14px 0 0 12px;color:var(--muted)}
.hsearch input{flex:1;min-width:0;border:0;outline:0;font:inherit;font-size:17px;padding:12px 4px;background:none;color:var(--ink)}
.hsearch button{flex:none;border:0;border-radius:16px;background:var(--ink);color:#fff;font:inherit;font-weight:800;font-size:16px;padding:0 22px;min-height:52px;cursor:pointer;transition:background .2s,transform .2s}
.hsearch button:hover{background:var(--hibiscus);transform:scale(1.03)}
.hero2 .acts{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
.hero2 .acts .btn{transition:transform .2s,box-shadow .2s,background .2s}
.hero2 .acts .btn.primary{box-shadow:0 12px 26px -12px rgba(240,48,110,.8)}
.hero2 .acts .btn:hover{transform:translateY(-2px)}
.hero2 .stats{display:flex;flex-wrap:wrap;gap:8px 30px;margin-top:30px}
.hero2 .stats b{display:block;font-size:28px;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
.hero2 .stats span{font-size:14px;color:var(--muted);font-weight:600}
.hero-in{animation:rise .8s cubic-bezier(.2,.8,.2,1) both}
.hero-in.d1{animation-delay:.1s}.hero-in.d2{animation-delay:.2s}.hero-in.d3{animation-delay:.3s}.hero-in.d4{animation-delay:.4s}.hero-in.d5{animation-delay:.5s}
@keyframes rise{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:none}}
.collage{position:relative;display:grid;grid-template-columns:1.1fr 1fr 1fr;grid-template-rows:repeat(4,128px);gap:12px;perspective:1200px}
.collage .t{position:relative;display:block;border-radius:26px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/34% no-repeat;box-shadow:0 22px 44px -26px rgba(14,16,36,.55);animation:pop .8s cubic-bezier(.2,.8,.2,1) both,bob 7s ease-in-out infinite;will-change:transform}
.collage .t img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:opacity 1.1s ease,transform 6s ease}
.collage .t img.b{opacity:0}
.collage .t.sw img.a{opacity:0}.collage .t.sw img.b{opacity:1}
.collage .t:hover img{transform:scale(1.08)}
.collage .t span{position:absolute;left:10px;bottom:10px;z-index:1;max-width:calc(100% - 20px);background:rgba(255,255,255,.95);color:var(--ink);font-weight:800;font-size:13px;padding:6px 10px;border-radius:10px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;transition:transform .3s}
.collage .t:hover span{transform:translateY(-3px)}
.collage .t:nth-child(1){grid-column:1;grid-row:1/4;animation-delay:.05s,0s}
.collage .t:nth-child(2){grid-column:2;grid-row:1/3;animation-delay:.18s,-2s}
.collage .t:nth-child(3){grid-column:3;grid-row:2/5;animation-delay:.3s,-4s}
.collage .t:nth-child(4){grid-column:2;grid-row:3/5;animation-delay:.42s,-1s}
.collage .t:nth-child(5){grid-column:1;grid-row:4;animation-delay:.54s,-5s}
@keyframes pop{from{opacity:0;transform:translateY(24px) scale(.94)}to{opacity:1}}
@keyframes bob{0%,100%{translate:0 0}50%{translate:0 -8px}}
.chip{position:absolute;z-index:3;display:flex;align-items:center;gap:8px;background:#fff;color:var(--ink);font-weight:800;font-size:13.5px;padding:9px 13px;border-radius:14px;box-shadow:0 16px 34px -16px rgba(14,16,36,.5);animation:pop .8s cubic-bezier(.2,.8,.2,1) both,bob 5s ease-in-out infinite}
.chip i{display:grid;place-items:center;width:26px;height:26px;border-radius:8px;font-style:normal;font-size:14px}
.chip.c1{top:-12px;right:-8px;background:var(--hibiscus);color:#fff;transform:rotate(4deg);animation-delay:.8s,-1s}
.chip.c2{left:-22px;top:44%;animation-delay:1s,-3s}.chip.c2 i{background:#EAF7F1;color:#0B6B4F}
.chip.c3{right:-14px;bottom:18%;animation-delay:1.2s,-2s}.chip.c3 i{background:#FFF4D6;color:#B7791F}
/* ---------- moving row of tall photo cards ---------- */
.trend{margin-top:72px}
.trend .hd{margin-bottom:14px}
.strip2{overflow:hidden;mask-image:linear-gradient(90deg,transparent,#000 5%,#000 95%,transparent);-webkit-mask-image:linear-gradient(90deg,transparent,#000 5%,#000 95%,transparent)}
.strip2 .row{display:flex;gap:18px;width:max-content;padding:12px 0 26px;animation:slide 80s linear infinite}
.strip2:hover .row,.strip2:focus-within .row{animation-play-state:paused}
.strip2 a{position:relative;flex:none;display:block;width:250px;aspect-ratio:3/4;border-radius:26px;overflow:hidden;background:var(--ink);color:#fff;text-decoration:none;box-shadow:0 20px 40px -24px rgba(14,16,36,.6);transition:transform .45s cubic-bezier(.2,.8,.2,1),box-shadow .45s}
.strip2 a:hover{transform:translateY(-8px);box-shadow:0 30px 50px -26px rgba(14,16,36,.7)}
.strip2 a img{width:100%;height:100%;object-fit:cover;transition:transform 1.4s cubic-bezier(.2,.8,.2,1)}
.strip2 a:hover img{transform:scale(1.08)}
.strip2 a::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(14,16,36,.0) 45%,rgba(14,16,36,.85) 100%)}
.strip2 .no{position:absolute;z-index:1;top:14px;left:14px;min-width:38px;height:30px;padding:0 10px;display:grid;place-items:center;border-radius:99px;background:rgba(255,255,255,.92);color:var(--ink);font-weight:800;font-size:13px;backdrop-filter:blur(6px)}
.strip2 .cap{position:absolute;z-index:1;left:18px;right:18px;bottom:18px;display:flex;flex-direction:column;gap:4px}
.strip2 .cap b{font-size:22px;letter-spacing:-.02em;line-height:1.1;text-shadow:0 2px 12px rgba(0,0,0,.35)}
.strip2 .cap small{display:flex;align-items:center;gap:5px;font-size:13.5px;font-weight:700;opacity:.92}
.strip2 .cap small svg{width:13px;height:13px;flex:none}
.strip2 .go{position:absolute;z-index:1;top:14px;right:14px;display:grid;place-items:center;width:36px;height:36px;border-radius:50%;background:var(--hibiscus);color:#fff;font-weight:800;opacity:0;transform:scale(.6) rotate(-45deg);transition:opacity .3s,transform .35s cubic-bezier(.2,.8,.2,1)}
.strip2 a:hover .go{opacity:1;transform:none}
@keyframes slide{to{transform:translateX(-50%)}}
@media (max-width:640px){.trend{margin-top:56px}.strip2 a{width:190px;border-radius:22px}.strip2 .cap b{font-size:18px}.strip2 .row{animation-duration:60s}}
/* ---------- photo grids ---------- */
.bento{display:grid;grid-template-columns:repeat(4,1fr);grid-template-rows:240px 240px;gap:14px}
.bento a{position:relative;display:block;border-radius:26px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/30% no-repeat;color:#fff;text-decoration:none}
.bento a:first-child{grid-column:1/3;grid-row:1/3}
.bento img{width:100%;height:100%;object-fit:cover;transition:transform 1.2s cubic-bezier(.2,.8,.2,1)}
.bento a:hover img{transform:scale(1.09)}
.bento span{position:absolute;inset:auto 0 0 0;padding:50px 18px 16px;background:linear-gradient(transparent,rgba(14,16,36,.82));display:flex;flex-direction:column}
.bento b{font-size:21px;letter-spacing:-.01em;line-height:1.15}
.bento a:first-child b{font-size:clamp(28px,3vw,40px)}
.bento small{font-size:14px;font-weight:600;opacity:.9}
.bento em{position:absolute;top:14px;right:14px;font-style:normal;display:grid;place-items:center;width:42px;height:42px;border-radius:50%;background:#fff;color:var(--ink);font-weight:800;opacity:0;transform:scale(.6) rotate(-45deg);transition:opacity .3s,transform .35s cubic-bezier(.2,.8,.2,1)}
.bento a:hover em{opacity:1;transform:none}
.sights{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.sight{display:flex;flex-direction:column;text-decoration:none;color:var(--ink)}
.sight .pic{position:relative;aspect-ratio:4/5;border-radius:24px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/34% no-repeat;transition:transform .4s cubic-bezier(.2,.8,.2,1),box-shadow .4s}
.sight:hover .pic{transform:translateY(-6px) rotate(-1deg);box-shadow:0 26px 46px -26px rgba(14,16,36,.55)}
.sight img{width:100%;height:100%;object-fit:cover;transition:transform 1.2s cubic-bezier(.2,.8,.2,1)}
.sight:hover img{transform:scale(1.07)}
.sight .pic .badge{position:absolute;top:12px;left:12px}
.sight h3{margin:13px 0 0;font-size:17px;letter-spacing:-.01em;line-height:1.25;transition:color .2s}
.sight p{margin:3px 0 0;font-size:14px;color:var(--muted)}
.sight:hover h3{color:var(--hibiscus-dark)}
/* ---------- how it works ---------- */
.how{position:relative;display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.how .line{position:absolute;left:12%;right:12%;top:46px;height:4px;z-index:0;overflow:visible}
.how .line path{fill:none;stroke:#F6C2D3;stroke-width:3;stroke-dasharray:6 10;stroke-linecap:round;animation:march 1.4s linear infinite}
@keyframes march{to{stroke-dashoffset:-32}}
.how .st{position:relative;z-index:1;padding:26px 24px 28px;border-radius:26px;background:var(--bg-soft);border:1px solid #F6D3DF;transition:transform .35s cubic-bezier(.2,.8,.2,1),box-shadow .35s}
.how .st:hover{transform:translateY(-6px);box-shadow:0 26px 46px -30px rgba(14,16,36,.45)}
.how .st:nth-child(3){background:#FFF8E6;border-color:#F6E2AE}
.how .st:nth-child(4){background:#EAF7F1;border-color:#BFE6D3}
.how .ic{display:grid;place-items:center;width:56px;height:56px;border-radius:18px;background:#fff;box-shadow:0 10px 24px -14px rgba(14,16,36,.4)}
.how .ic svg{width:28px;height:28px;stroke:var(--hibiscus-dark);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.how .st:nth-child(3) .ic svg{stroke:#B7791F}.how .st:nth-child(4) .ic svg{stroke:#0B6B4F}
.how .st.in .ic{animation:boing .7s cubic-bezier(.3,1.6,.5,1) calc(var(--rd,0s) + .2s) both}
@keyframes boing{0%{transform:scale(.4) rotate(-20deg)}100%{transform:none}}
.how .num{position:absolute;top:16px;right:20px;font-size:54px;font-weight:800;letter-spacing:-.05em;color:rgba(14,16,36,.07);line-height:1}
.how h3{margin:18px 0 6px;font-size:19.5px}
.how p{margin:0;color:var(--muted);font-size:15px;line-height:1.55}
.hctry{display:grid;grid-template-columns:repeat(5,1fr);gap:14px}
.hctry a{position:relative;display:block;aspect-ratio:1/1;border-radius:24px;overflow:hidden;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/34% no-repeat;color:#fff;text-decoration:none}
.hctry img{width:100%;height:100%;object-fit:cover;transition:transform 1.2s cubic-bezier(.2,.8,.2,1),filter .4s}
.hctry a:hover img{transform:scale(1.1);filter:saturate(1.2)}
.hctry span{position:absolute;inset:auto 0 0 0;padding:40px 14px 13px;background:linear-gradient(transparent,rgba(14,16,36,.8));display:flex;flex-direction:column;line-height:1.2;transition:padding .3s}
.hctry a:hover span{padding-bottom:18px}
.hctry b{font-size:18px}
.hctry small{font-size:13px;font-weight:600;opacity:.9}
/* ---------- day out ---------- */
.dayout{position:relative;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);border-radius:32px;overflow:hidden;background:var(--hibiscus)}
.dayout::before{content:"";position:absolute;width:420px;height:420px;border-radius:50%;background:rgba(255,255,255,.08);left:-140px;bottom:-200px}
.dayout .txt{position:relative;padding:50px 46px;color:#fff}
.dayout h2{margin:0;font-size:clamp(30px,3.6vw,44px);letter-spacing:-.035em;line-height:1.05}
.dayout p{margin:14px 0 26px;font-size:17px;line-height:1.55;color:#FFE3EC;max-width:440px}
.dayout .go{display:inline-flex;align-items:center;gap:8px;min-height:56px;padding:0 24px;border-radius:16px;background:#fff;color:var(--ink);font-weight:800;font-size:16px;text-decoration:none;transition:transform .2s,background .2s,color .2s}
.dayout .go:hover{background:var(--ink);color:#fff;transform:translateY(-2px)}
.reach{position:relative;min-height:340px;background:#FF7AA2 url(/assets/img/symbol.svg) center/24% no-repeat;overflow:hidden}
.reach img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;animation:kb 24s ease-in-out infinite alternate}
@keyframes kb{to{transform:scale(1.15) translate(-2%,-2%)}}
.reach::after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(240,48,110,.35),transparent 40%)}
.reach .ring{position:absolute;z-index:1;left:50%;top:50%;width:70px;height:70px;margin:-35px 0 0 -35px;border-radius:50%;border:2px solid rgba(255,255,255,.9);background:rgba(255,255,255,.12);animation:ring 3.6s cubic-bezier(.2,.6,.3,1) infinite}
.reach .ring:nth-of-type(2){animation-delay:1.2s}.reach .ring:nth-of-type(3){animation-delay:2.4s}
@keyframes ring{from{transform:scale(.3);opacity:1}to{transform:scale(5);opacity:0}}
.reach .me{position:absolute;z-index:2;left:50%;top:50%;width:26px;height:26px;margin:-13px 0 0 -13px;border-radius:50%;background:var(--ink);border:4px solid #fff;box-shadow:0 6px 16px rgba(14,16,36,.4)}
.reach .pin{position:absolute;z-index:2;display:flex;align-items:center;gap:6px;background:#fff;color:var(--ink);font-weight:800;font-size:12.5px;padding:5px 10px 5px 6px;border-radius:99px;box-shadow:0 10px 22px -10px rgba(14,16,36,.6);animation:pinpop 7.2s ease-in-out infinite}
.reach .pin i{width:10px;height:10px;border-radius:50%;background:var(--hibiscus)}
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
@media (max-width:1000px){
  .hero2{grid-template-columns:1fr;gap:40px}
  .collage{grid-template-rows:repeat(4,100px)}
  .chip.c2{left:-6px}.chip.c3{right:-4px}
  .sights{grid-template-columns:repeat(2,1fr)}
  .hctry{grid-template-columns:repeat(3,1fr)}
  .how,.revs{grid-template-columns:1fr}.how .line{display:none}
  .dayout{grid-template-columns:1fr}.reach{min-height:260px;order:-1}
}
@media (max-width:640px){
  .home section{margin-top:64px}
  .herox{padding-top:24px}
  .hero2 .stats b{font-size:23px}
  .hsearch button{padding:0 16px}
  .collage{gap:8px;grid-template-rows:repeat(4,78px)}
  .collage .t{border-radius:16px}.collage .t span{font-size:11.5px;padding:4px 7px;left:6px;bottom:6px}
  .chip{font-size:12px;padding:7px 10px}.chip i{width:22px;height:22px}
  .bento{grid-template-columns:1fr 1fr;grid-template-rows:240px 150px 150px}
  .bento a:first-child{grid-column:1/3;grid-row:1}
  .bento b{font-size:17px}
  .sights{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;margin-inline:-20px;padding:0 20px 6px;gap:12px;scrollbar-width:none}
  .sight{flex:none;width:64%;scroll-snap-align:start}
  .hctry{grid-template-columns:1fr 1fr}
  .dayout .txt{padding:32px 24px}
}
</style>
<main class="home">
  <div class="herox">
    <i class="blob b1" aria-hidden="true"></i><i class="blob b2" aria-hidden="true"></i><i class="blob b3" aria-hidden="true"></i>
    <div class="wrap hero2">
      <div>
        <span class="eyebrow hero-in"><i aria-hidden="true"></i>Free AI trip planner</span>
        <h1 class="hero-in d1"><span class="sr" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)">Plan the perfect trip</span><span aria-hidden="true">Plan the perfect<br><span class="rot" id="rot"><?php foreach ($rotate as $i => $w): ?><span<?= $i === 0 ? ' class="on"' : '' ?>><?= e($w) ?></span><?php endforeach; ?></span></span></h1>
        <p class="lead hero-in d2">Trips that fit your time, budget and mood. Places to go, things to do, real travel times, tours and honest reviews from travellers.</p>
        <form class="hsearch hero-in d3" action="/search" method="get" role="search">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
          <label for="hq" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)">Search places</label>
          <input id="hq" name="q" type="search" placeholder="Where do you want to go?" autocomplete="off" minlength="2" maxlength="80" required data-try="<?= e(json_encode($tryNames, JSON_UNESCAPED_UNICODE)) ?>">
          <button type="submit">Search</button>
        </form>
        <div class="acts hero-in d4">
          <a class="btn primary" href="/plan">Plan a trip</a>
          <a class="btn ghost" href="/plan/nearby">Day out near me</a>
        </div>
        <?php if (($tot['destinations'] ?? 0) > 0): ?>
          <div class="stats hero-in d5">
            <div><b data-n="<?= (int) $tot['destinations'] ?>"><?= $n($tot['destinations']) ?></b><span>destinations</span></div>
            <?php if (($tot['things'] ?? 0) > 0): ?><div><b data-n="<?= (int) $tot['things'] ?>"><?= $n($tot['things']) ?></b><span>things to do</span></div><?php endif; ?>
            <div><b data-n="<?= (int) $tot['countries'] ?>"><?= $n($tot['countries']) ?></b><span>countries</span></div>
          </div>
        <?php endif; ?>
      </div>
      <?php if ($tiles): ?>
        <div class="collage" aria-label="Places to explore">
          <?php foreach ($tiles as $i => [$h, $alt]): ?>
            <a class="t" href="<?= e($h['url']) ?>"<?php if ($alt): ?> data-alt="<?= e(json_encode(['url' => $alt['url'], 'name' => $alt['name']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"<?php endif; ?>>
              <img class="a" src="<?= e($h['img']) ?>" alt="<?= e($h['name']) ?>" width="480" height="480" decoding="async"<?= $i > 1 ? ' loading="lazy"' : ' fetchpriority="high"' ?> onerror="this.remove()">
              <?php if ($alt): ?><img class="b" src="<?= e($alt['img']) ?>" alt="" width="480" height="480" decoding="async" loading="lazy" onerror="this.remove()"><?php endif; ?>
              <span><?= e($h['name']) ?></span>
            </a>
          <?php endforeach; ?>
          <div class="chip c1" aria-hidden="true">Free to use</div>
          <div class="chip c2" aria-hidden="true"><i>&#9201;</i>Real travel times</div>
          <div class="chip c3" aria-hidden="true"><i>&#9733;</i>Honest reviews</div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if (count($strip) >= 5): $pinIc = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-5.5-7-11a7 7 0 0114 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>'; ?>
    <section class="trend" aria-labelledby="h-trend">
      <div class="wrap"><div class="hd rv"><div><h2 id="h-trend">Where travellers are heading</h2><svg class="sq" viewBox="0 0 84 14" aria-hidden="true"><path d="<?= $wave ?>"/></svg><p>The world's most loved places. Hover to pause, tap one to explore it.</p></div><a href="/destinations">All destinations <i>&rarr;</i></a></div></div>
      <div class="strip2">
        <div class="row">
          <?php foreach ([0, 1] as $copy): foreach ($strip as $k => $x): $sub = ($x['country'] ?? '') !== $x['name'] ? ($x['country'] ?? '') : ''; ?>
            <a href="<?= e($x['url']) ?>"<?= $copy ? ' aria-hidden="true" tabindex="-1"' : '' ?>><img src="<?= e($x['img']) ?>" alt="" loading="lazy" decoding="async" width="250" height="333" onerror="this.remove()"><span class="no"><?= sprintf('%02d', $k + 1) ?></span><span class="go" aria-hidden="true">&#8599;</span><span class="cap"><b><?= e($x['name']) ?></b><?php if ($sub !== ''): ?><small><?= $pinIc ?><?= e($sub) ?></small><?php endif; ?></span></a>
          <?php endforeach; endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <div class="wrap">
  <?php $sq = '<svg class="sq" viewBox="0 0 84 14" aria-hidden="true"><path d="' . $wave . '"/></svg>'; ?>
  <?php if (!empty($local['places'])): $lc = $local['country']; ?>
    <section aria-labelledby="h-local">
      <div class="hd rv"><div><h2 id="h-local">Explore <?= e($lc['name']) ?></h2><?= $sq ?><p>The best places to visit in <?= e($lc['name']) ?>, close to home.</p></div><a href="/destinations/<?= e($lc['slug']) ?>">All <?= (int) $lc['dest_count'] ?> places in <?= e($lc['name']) ?> <i>&rarr;</i></a></div>
      <div class="cards">
        <?php $countrySlug = $lc['slug']; $showRank = true; foreach ($local['places'] as $d) { require APP_PATH . '/Views/partials/dest-card.php'; } ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($popular): ?>
    <section aria-labelledby="h-pop">
      <div class="hd rv"><div><h2 id="h-pop">Popular destinations</h2><?= $sq ?><p>Places travellers love, with things to do and ready-made plans.</p></div><a href="/destinations">See all destinations <i>&rarr;</i></a></div>
      <div class="bento" data-reveal>
        <?php foreach ($popular as $p): ?>
          <a href="<?= e($p['url']) ?>"><img src="<?= e($p['img']) ?>" alt="" loading="lazy" decoding="async" width="600" height="450" onerror="this.remove()"><em aria-hidden="true">&#8599;</em><span><b><?= e($p['name']) ?></b><small><?= e($p['country']) ?></small></span></a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($sights): ?>
    <section aria-labelledby="h-sights">
      <div class="hd rv"><div><h2 id="h-sights">Top things to do</h2><?= $sq ?><p>Famous sights, from World Heritage wonders to local favourites.</p></div></div>
      <div class="sights" data-reveal>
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
    <div class="hd rv"><div><h2 id="h-how">How inoutin works</h2><?= $sq ?><p>A plan in under a minute, with a few taps.</p></div></div>
    <div class="how" data-reveal>
      <svg class="line" viewBox="0 0 100 4" preserveAspectRatio="none" aria-hidden="true"><path d="M0 2 H100"/></svg>
      <div class="st"><span class="num" aria-hidden="true">01</span><div class="ic"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-5.5-7-11a7 7 0 0114 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></div><h3>Pick a place</h3><p>Choose a destination, or let us find day outs near where you are.</p></div>
      <div class="st"><span class="num" aria-hidden="true">02</span><div class="ic"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></div><h3>Tell us your days</h3><p>How long you have, who is going and what you enjoy. Just tap, no forms.</p></div>
      <div class="st"><span class="num" aria-hidden="true">03</span><div class="ic"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h10M4 18h7"/><path d="M17 15l2 2 4-4"/></svg></div><h3>Get your plan</h3><p>Day by day, with travel times, tours, places to stay and a calendar to save.</p></div>
    </div>
  </section>

  <?php if ($countries): ?>
    <section aria-labelledby="h-ctry">
      <div class="hd rv"><div><h2 id="h-ctry">Explore by country</h2><?= $sq ?><p>Every major destination, country by country.</p></div><a href="/destinations">All countries <i>&rarr;</i></a></div>
      <div class="hctry" data-reveal>
        <?php foreach (array_slice($countries, 0, 10) as $c): ?>
          <a href="<?= e($c['url']) ?>"><?php if ($c['img']): ?><img src="<?= e($c['img']) ?>" alt="" loading="lazy" decoding="async" width="300" height="300" onerror="this.remove()"><?php endif; ?><span><b><?= e($c['name']) ?></b><small><?= (int) $c['count'] ?> <?= $c['count'] === 1 ? 'destination' : 'destinations' ?></small></span></a>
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
        <?php foreach ($ringPins as $k => $rp): ?><span class="pin p<?= $k + 1 ?>"><i></i><?= e($rp['name']) ?></span><?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php if ($reviews): ?>
    <section aria-labelledby="h-rev">
      <div class="hd rv"><div><h2 id="h-rev">Fresh from travellers</h2><?= $sq ?><p>Real reviews from inoutin members.</p></div><a href="/review-guidelines">How reviews work <i>&rarr;</i></a></div>
      <div class="revs" data-reveal>
        <?php foreach ($reviews as $r): $vm = (string) $r['visit_month']; ?>
          <a class="rv1" href="<?= e($r['subject_url'] . '#reviews') ?>">
            <div class="top"><i><?php if ($r['subject_img']): ?><img src="<?= e($r['subject_img']) ?>" alt="" loading="lazy" decoding="async" width="52" height="52" onerror="this.remove()"><?php endif; ?></i><div><b><?= e($r['subject_name']) ?></b><small><?= e($r['country']) ?></small></div></div>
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
  /* rotating word in the headline */
  var rot = document.getElementById('rot');
  if (rot && !still) {
    var w = rot.children, i = 0;
    rot.style.minWidth = Math.max.apply(null, [].map.call(w, function (s) { return s.offsetWidth; })) + 'px';
    setInterval(function () {
      var cur = w[i]; cur.classList.remove('on'); cur.classList.add('out');
      setTimeout(function () { cur.classList.remove('out'); }, 600);
      i = (i + 1) % w.length; w[i].classList.add('on');
    }, 2400);
  }
  /* search box suggests places, letter by letter */
  var q = document.getElementById('hq'), names = [];
  try { names = JSON.parse(q.getAttribute('data-try') || '[]'); } catch (e) {}
  if (q && names.length && !still) {
    var n = 0, c = 0, del = false;
    (function type() {
      if (document.activeElement === q || q.value) { q.placeholder = 'Where do you want to go?'; setTimeout(type, 1500); return; }
      var word = names[n];
      c += del ? -1 : 1;
      q.placeholder = 'Try "' + word.slice(0, c) + (c < word.length || del ? '' : '"');
      if (!del && c === word.length) { del = true; setTimeout(type, 1600); return; }
      if (del && c === 0) { del = false; n = (n + 1) % names.length; setTimeout(type, 350); return; }
      setTimeout(type, del ? 35 : 85);
    })();
  }
  /* hero tiles swap between two photos */
  var tiles = [].slice.call(document.querySelectorAll('.collage .t[data-alt]'));
  if (tiles.length && !still) {
    tiles.forEach(function (t, k) {
      var a = { url: t.getAttribute('href'), name: t.querySelector('span').textContent }, b = JSON.parse(t.getAttribute('data-alt'));
      setTimeout(function () {
        setInterval(function () {
          var sw = t.classList.toggle('sw'), x = sw ? b : a;
          t.setAttribute('href', x.url); t.querySelector('span').textContent = x.name;
        }, 6000);
      }, 2500 + k * 900);
    });
  }
  /* numbers count up when they come into view */
  var nums = [].slice.call(document.querySelectorAll('.stats b[data-n]'));
  if (nums.length && !still && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (en) {
      en.forEach(function (x) {
        if (!x.isIntersecting) return; io.unobserve(x.target);
        var el = x.target, to = +el.getAttribute('data-n'), t0 = performance.now(), d = 1400;
        (function step(t) { var p = Math.min(1, (t - t0) / d), v = Math.round(to * (1 - Math.pow(1 - p, 3))); el.textContent = v.toLocaleString('en'); if (p < 1) requestAnimationFrame(step); })(t0);
      });
    });
    nums.forEach(function (el) { el.textContent = '0'; io.observe(el); });
  }
})();
</script>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
