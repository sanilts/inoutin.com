<?php
/**
 * "Where to stay": one button per live hotel partner. Plain form, no third-party scripts or cookies on our pages.
 * @var string $stayName  place shown in the heading; @var string $stayParam 'd' or 'a'; @var int $stayId
 */
$stayPartners = \App\Repos\Partners::live('hotels');
if ($stayPartners):
  $in = gmdate('Y-m-d', strtotime('+14 days'));
  $out = gmdate('Y-m-d', strtotime('+16 days')); ?>
<style>
.stay{margin-top:48px;border:1px solid var(--line);border-radius:22px;padding:24px;background:linear-gradient(0deg,#fff,#fff)}
.stay h2{margin:0 0 4px;font-size:24px;letter-spacing:-.02em}
.stay .sub{margin:0 0 16px;color:var(--muted)}
.stay .row{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.stay label{display:block;font-size:13px;font-weight:700;margin-bottom:5px}
.stay .row>div{min-width:0}
.stay input,.stay select{width:100%;min-width:0;box-sizing:border-box;font:inherit;font-size:15px;padding:10px 12px;border:1.5px solid #D9DAE3;border-radius:12px;background:#fff;color:var(--ink)}
.stay .go{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
.stay .go button{display:inline-flex;align-items:center;gap:8px;min-height:48px;padding:0 18px;border-radius:14px;border:2px solid var(--line);background:#fff;font:inherit;font-weight:800;font-size:15px;color:var(--ink);cursor:pointer}
.stay .go button:hover{border-color:var(--hibiscus);color:var(--hibiscus-dark)}
.stay .go button:first-child{background:var(--hibiscus-btn);border-color:var(--hibiscus);color:#fff}
.stay .disc{margin:14px 0 0;font-size:13px;color:var(--muted);line-height:1.5}
@media (max-width:720px){.stay{padding:18px}.stay .row{grid-template-columns:1fr 1fr;gap:10px}.stay input,.stay select{font-size:16px;padding:10px}.stay .go button{flex:1 1 100%;justify-content:center}}
</style>
<section class="stay" id="stay" aria-labelledby="stay-h">
  <h2 id="stay-h">Where to stay near <?= e($stayName) ?></h2>
  <p class="sub">Pick your dates and compare prices on the sites you trust.</p>
  <form method="get" target="_blank" action="/go/<?= e($stayPartners[0]['slug']) ?>">
    <input type="hidden" name="<?= e($stayParam) ?>" value="<?= (int) $stayId ?>">
    <input type="hidden" name="src" value="<?= $stayParam === 'a' ? 'attraction' : 'destination' ?>">
    <div class="row">
      <div><label for="st-in">Check-in</label><input type="date" id="st-in" name="in" value="<?= e($in) ?>" min="<?= e(gmdate('Y-m-d')) ?>"></div>
      <div><label for="st-out">Check-out</label><input type="date" id="st-out" name="out" value="<?= e($out) ?>" min="<?= e(gmdate('Y-m-d', strtotime('+1 day'))) ?>"></div>
      <div><label for="st-ad">Adults</label><select id="st-ad" name="ad"><?php for ($i = 1; $i <= 10; $i++): ?><option<?= $i === 2 ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></div>
      <div><label for="st-r">Rooms</label><select id="st-r" name="r"><?php for ($i = 1; $i <= 5; $i++): ?><option><?= $i ?></option><?php endfor; ?></select></div>
    </div>
    <div class="go">
      <?php foreach ($stayPartners as $sp): ?>
        <button type="submit" formaction="/go/<?= e($sp['slug']) ?>" formtarget="_blank">See prices on <?= e($sp['name']) ?> <span aria-hidden="true">&#8599;</span></button>
      <?php endforeach; ?>
    </div>
  </form>
  <p class="disc">Opens the partner's website in a new tab. inoutin may earn a commission if you book, at no extra cost to you. Partners cannot pay to change our rankings or reviews. <a href="/terms#money">How inoutin makes money</a></p>
</section>
<script>
(function () { // keep check-out after check-in
  var a = document.getElementById('st-in'), b = document.getElementById('st-out');
  if (!a || !b) return;
  a.addEventListener('change', function () {
    var d = new Date(a.value + 'T12:00:00'); if (isNaN(d)) return;
    var min = new Date(d.getTime() + 864e5).toISOString().slice(0, 10);
    b.min = min; if (!b.value || b.value < min) b.value = new Date(d.getTime() + 2 * 864e5).toISOString().slice(0, 10);
  });
})();
</script>
<?php endif; ?>
