<style>
body{background:#FFF7F9}
.app{width:min(1240px,100% - 40px);margin:22px auto 0;min-height:calc(100vh - 120px);min-height:calc(100svh - 120px);display:flex;flex-direction:column;background:#fff;border:1px solid var(--line);border-radius:24px}
.app .chat,.app .dock{padding-inline:max(18px,calc((100% - 860px) / 2))}
@media (max-width:600px){.app{width:100%;margin:0;border-radius:0;border-left:0;border-right:0}}
.bar{position:sticky;top:var(--head-h,68px);z-index:5;border-radius:24px 24px 0 0;display:flex;align-items:center;gap:14px;padding:14px 18px;background:rgba(255,255,255,.92);backdrop-filter:blur(8px);border-bottom:1px solid var(--line)}
.bar img{height:28px;width:auto}
.progress{flex:1;height:6px;border-radius:99px;background:var(--hibiscus-soft);overflow:hidden}
.progress i{display:block;height:100%;width:0;background:var(--hibiscus-btn);border-radius:99px;transition:width .5s cubic-bezier(.65,0,.35,1)}
.restart{border:0;background:none;font:inherit;font-size:14px;font-weight:700;color:var(--muted);cursor:pointer;padding:8px 4px;min-height:44px}
.restart:hover{color:var(--hibiscus-dark)}

.chat{flex:1;padding:22px 18px 12px;display:flex;flex-direction:column;gap:12px}
.msg{display:flex;gap:10px;align-items:flex-end;max-width:88%}
.msg .av{flex:none;width:34px;height:34px;border-radius:50%;background:var(--hibiscus-soft);display:grid;place-items:center}
.msg .av svg{width:24px;height:20px}
.bub{padding:12px 16px;border-radius:20px;font-size:16.5px;line-height:1.45}
.bot .bub{background:#F4F4F8;border-bottom-left-radius:6px}
.bot .bub small{display:block;margin-top:4px;color:var(--muted);font-size:13.5px}
.me{align-self:flex-end}
.me .bub{background:var(--hibiscus-btn);color:#fff;font-weight:700;border-bottom-right-radius:6px}
.anim{animation:pop .38s cubic-bezier(.2,.8,.3,1.2) both}
@keyframes pop{from{opacity:0;transform:translateY(10px) scale(.96)}to{opacity:1;transform:none}}
.typing .bub{display:flex;gap:5px;padding:16px 18px}
.typing i{width:7px;height:7px;border-radius:50%;background:#B9BCCB;animation:blink 1s infinite}
.typing i:nth-child(2){animation-delay:.15s}.typing i:nth-child(3){animation-delay:.3s}
@keyframes blink{0%,60%,100%{opacity:.35;transform:none}30%{opacity:1;transform:translateY(-3px)}}

.dock{position:sticky;bottom:0;padding:14px 18px calc(16px + env(safe-area-inset-bottom));background:#fff;border-top:1px solid var(--line)}
.dock:empty{display:none}
.opts{display:flex;flex-wrap:wrap;gap:10px}
.chip{display:inline-flex;flex-direction:column;align-items:flex-start;gap:2px;min-height:48px;padding:11px 18px;border-radius:16px;border:2px solid var(--line);background:#fff;font:inherit;font-size:16px;font-weight:700;color:var(--ink);cursor:pointer;text-align:left;transition:border-color .15s,transform .15s,background .15s;animation:pop .35s both;animation-delay:calc(var(--i,0) * 55ms)}
.chip small{font-size:13px;font-weight:400;color:var(--muted)}
.chip:hover{border-color:var(--hibiscus);transform:translateY(-1px)}
.chip.primary{background:var(--hibiscus-btn);border-color:var(--hibiscus);color:#fff}
.chip.primary small{color:#FFE3EC}
.chip.primary:hover{background:var(--hibiscus-dark);border-color:var(--hibiscus-dark)}
.chip[aria-pressed="true"]{border-color:var(--hibiscus);background:var(--hibiscus-soft)}
.chip:disabled{opacity:.45;cursor:not-allowed;transform:none}
.tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px}
.tile{display:flex;flex-direction:column;align-items:center;gap:8px;padding:14px 8px;border-radius:18px;border:2px solid var(--line);background:#fff;font:inherit;font-size:14.5px;font-weight:700;color:var(--ink);cursor:pointer;transition:all .15s;animation:pop .35s both;animation-delay:calc(var(--i,0) * 40ms)}
.tile svg{width:30px;height:30px;stroke:var(--hibiscus);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.tile:hover{border-color:#F7A9C2}
.tile[aria-pressed="true"]{border-color:var(--hibiscus);background:var(--hibiscus-soft);transform:scale(1.03)}
.row{display:flex;gap:10px;align-items:center;justify-content:space-between;margin-top:12px;flex-wrap:wrap}
.hint{font-size:13px;color:var(--muted)}
.back{border:0;background:none;font:inherit;font-size:14px;font-weight:700;color:var(--muted);cursor:pointer;min-height:44px;padding:0 4px}
.back:hover{color:var(--ink)}
.field{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.field label{font-size:14px;font-weight:700;color:var(--muted)}
.input{flex:1;min-width:200px;min-height:50px;padding:12px 16px;border-radius:14px;border:2px solid var(--line);font:inherit;font-size:16px;color:var(--ink);background:#fff}
.input:focus{outline:none;border-color:var(--hibiscus)}
.stepper{display:inline-flex;align-items:center;border:2px solid var(--line);border-radius:14px;overflow:hidden}
.stepper button{width:46px;height:46px;border:0;background:#fff;font-size:22px;font-weight:700;color:var(--hibiscus);cursor:pointer}
.stepper output{min-width:92px;text-align:center;font-weight:700}
.results{display:flex;flex-direction:column;gap:6px;margin-top:10px}
.results button{display:flex;flex-direction:column;align-items:flex-start;padding:10px 14px;border-radius:12px;border:1px solid var(--line);background:#fff;font:inherit;text-align:left;cursor:pointer}
.results button:hover{border-color:var(--hibiscus);background:#FFF7F9}
.results b{font-size:15.5px}.results span{font-size:13px;color:var(--muted)}
.attr{margin-top:8px;font-size:12px;color:var(--muted)}
.brief{width:100%;border:2px solid var(--hibiscus-soft);border-radius:22px;padding:18px;background:#fff}
.brief h3{margin:0 0 10px;font-size:18px}
.brief ul{list-style:none;margin:0;padding:0;display:grid;gap:8px}
.brief li{display:flex;gap:10px;font-size:15.5px}
.brief li b{min-width:92px;color:var(--muted);font-weight:700;font-size:14px;padding-top:1px}
@media (max-width:480px){.chat{padding:16px 14px 10px}.dock{padding-inline:14px}.bub{font-size:16px}.tiles{grid-template-columns:repeat(3,1fr);gap:8px}.tile{padding:10px 4px;font-size:12.5px;gap:5px;border-radius:14px}.tile svg{width:24px;height:24px}}
.msg.wide{max-width:100%;width:100%}
.picks{display:grid;gap:12px;width:100%}
.pick{display:grid;grid-template-columns:132px 1fr;gap:14px;background:#fff;border:1px solid var(--line);border-radius:20px;padding:10px;overflow:hidden}
.anim .pick{animation:pop .45s cubic-bezier(.2,.8,.2,1) both;animation-delay:calc(var(--i) * 70ms)}
@keyframes pop{from{opacity:0;transform:translateY(10px) scale(.98)}to{opacity:1;transform:none}}
.pick .ph{position:relative;display:block;border-radius:14px;overflow:hidden;background:var(--hibiscus-soft) url("/assets/img/symbol.svg") center/46% no-repeat;min-height:104px}
.pick .ph img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.pick .n{position:absolute;top:8px;left:8px;background:#fff;border-radius:99px;font-weight:800;font-size:13px;padding:2px 9px}
.pick .pb{min-width:0;display:flex;flex-direction:column;gap:5px;padding:2px 4px 4px 0}
.pick .pn{font-weight:800;font-size:17px;line-height:1.25;color:var(--ink);text-decoration:none}
.pick .pn:hover{color:var(--hibiscus-dark)}
.pick .ps{font-size:13.5px;color:var(--muted)}
.pick .pt{font-weight:800;font-size:15px;color:var(--ink)}
.pick .pt small{font-weight:600;color:var(--muted);font-size:13px}
.pick .pt.est{color:var(--muted);font-weight:700}
.pick .pw{display:flex;flex-wrap:wrap;gap:6px}
.pick .pw span{font-size:12px;font-weight:700;color:var(--hibiscus-dark);background:var(--hibiscus-soft);padding:2px 8px;border-radius:8px}
.pick .cmp{display:flex;flex-wrap:wrap;gap:6px;align-items:center;font-size:13px;margin-top:2px}
.pick .cmp b{color:var(--muted);font-weight:700}
.pick .cmp span{border:1.5px solid var(--line);border-radius:10px;padding:3px 8px;font-weight:700}
.pick .cmp span em{font-style:normal;color:var(--muted);font-weight:600}
.pick .cmp span.best{border-color:#14A06F;background:#E3F6EF}
.pick .cmp span.best em{color:#0B5A43}
.pick .cmp span.chosen{outline:2px solid var(--hibiscus-soft)}
.pick .pp{font-weight:800;font-size:14px;color:var(--hibiscus-dark);text-decoration:none;margin-top:2px}
@media (max-width:520px){.pick{grid-template-columns:96px 1fr;gap:10px}.pick .ph{min-height:96px}.pick .pn{font-size:16px}}
.staybox{margin-top:10px;padding:14px 16px;border-radius:18px;background:#fff;border:1px solid var(--line)}
.staybox b{display:block;margin-bottom:8px}
.staybox .links{display:flex;flex-wrap:wrap;gap:8px}
.staybox a{display:inline-flex;align-items:center;min-height:44px;padding:0 14px;border-radius:12px;border:2px solid var(--line);font-weight:800;text-decoration:none;color:var(--ink)}
.staybox a:first-child{background:var(--hibiscus-btn);border-color:var(--hibiscus);color:#fff}
.staybox small{display:block;margin-top:8px;color:var(--muted);font-size:12.5px;line-height:1.45}
</style>

<?php require APP_PATH . '/Views/partials/site-header.php'; ?>
<div class="app">
  <header class="bar">
    <b style="font-size:15px;white-space:nowrap">Day out near me</b>
    <div class="progress" role="progressbar" aria-label="Progress" aria-valuemin="0" aria-valuemax="100"><i id="prog"></i></div>
    <button type="button" class="restart" id="restart">Start over</button>
  </header>
  <main class="chat" id="chat" aria-live="polite"></main>
  <section class="dock" id="dock" aria-label="Your answer"></section>
</div>
<noscript><p class="wrap" style="padding:20px">The trip planner needs JavaScript turned on.</p></noscript>
<?php if (!empty($stay)): ?><script type="application/json" id="plan-stay"><?= json_encode($stay, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php endif; ?><?php if (!empty($prefill)): ?><script type="application/json" id="plan-prefill"><?= json_encode($prefill, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php endif; ?><script src="<?= e(asset('assets/js/planner.js')) ?>" defer></script>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
