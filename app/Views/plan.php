<style>
body{background:#FFF7F9}
.app{max-width:720px;margin:0 auto;min-height:100vh;min-height:100svh;display:flex;flex-direction:column;background:#fff;box-shadow:0 0 0 1px var(--line)}
.bar{position:sticky;top:0;z-index:5;display:flex;align-items:center;gap:14px;padding:14px 18px;background:rgba(255,255,255,.92);backdrop-filter:blur(8px);border-bottom:1px solid var(--line)}
.bar img{height:28px;width:auto}
.progress{flex:1;height:6px;border-radius:99px;background:var(--hibiscus-soft);overflow:hidden}
.progress i{display:block;height:100%;width:0;background:var(--hibiscus);border-radius:99px;transition:width .5s cubic-bezier(.65,0,.35,1)}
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
.me .bub{background:var(--hibiscus);color:#fff;font-weight:700;border-bottom-right-radius:6px}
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
.chip.primary{background:var(--hibiscus);border-color:var(--hibiscus);color:#fff}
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
.staybox{margin-top:10px;padding:14px 16px;border-radius:18px;background:#fff;border:1px solid var(--line)}
.staybox b{display:block;margin-bottom:8px}
.staybox .links{display:flex;flex-wrap:wrap;gap:8px}
.staybox a{display:inline-flex;align-items:center;min-height:44px;padding:0 14px;border-radius:12px;border:2px solid var(--line);font-weight:800;text-decoration:none;color:var(--ink)}
.staybox a:first-child{background:var(--hibiscus);border-color:var(--hibiscus);color:#fff}
.staybox small{display:block;margin-top:8px;color:var(--muted);font-size:12.5px;line-height:1.45}
</style>

<div class="app">
  <header class="bar">
    <a href="/" aria-label="inoutin home"><img src="<?= e(asset('assets/img/logo.svg')) ?>" alt="inoutin" width="120" height="32"></a>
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
