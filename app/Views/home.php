<style>
.hero{min-height:100vh;min-height:100svh;display:flex;flex-direction:column;background:var(--bg)}
.hero main{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:48px 20px}
.mark{width:min(240px,56vw);height:auto;overflow:visible}
.mark path{stroke:var(--hibiscus);stroke-width:4.5;fill:none;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:420;stroke-dashoffset:420;animation:draw 2.2s cubic-bezier(.65,0,.35,1) .2s forwards}
@keyframes draw{to{stroke-dashoffset:0}}
.word{margin:18px 0 0;font-weight:800;font-size:clamp(44px,9vw,88px);letter-spacing:-.045em;line-height:1;color:var(--hibiscus);opacity:0;animation:rise .8s ease 1.3s forwards}
.lead{margin:22px auto 0;max-width:560px;font-size:clamp(18px,2.4vw,22px);color:var(--muted);opacity:0;animation:rise .8s ease 1.6s forwards}
.lead strong{color:var(--ink);font-weight:700}
.pill{display:inline-flex;align-items:center;gap:10px;margin-top:30px;padding:10px 18px;border-radius:999px;background:var(--hibiscus-soft);color:var(--hibiscus-dark);font-weight:700;font-size:15px;opacity:0;animation:rise .8s ease 1.9s forwards}
.pill i{width:8px;height:8px;border-radius:50%;background:var(--hibiscus);animation:pulse 1.6s ease-in-out infinite}
@keyframes rise{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
@keyframes pulse{50%{transform:scale(1.6);opacity:.5}}
.hero footer{padding:22px 20px 28px;text-align:center;font-size:14px;color:var(--muted)}
</style>
<div class="hero">
  <main>
    <svg class="mark" viewBox="0 0 80 64" role="img" aria-label="inoutin">
      <path d="M4 50 C10 45 16 45 22 49.5 C27 53 33 52.5 37 46.5 C42 40 58 34 58 22 A18 18 0 0 0 22 22 C22 34 38 40 43 46.5 C47 52.5 53 53 58 49.5 C64 45 70 45 76 50"/>
    </svg>
    <h1 class="word">inoutin</h1>
    <p class="lead"><strong>Plan trips that fit your time, budget and mood.</strong> From a quick day out to a long holiday, with real travel times and the best prices in one place.</p>
    <span class="pill"><i aria-hidden="true"></i>Coming soon</span>
  </main>
  <footer>&copy; <?= date('Y') ?> inoutin.com</footer>
</div>
