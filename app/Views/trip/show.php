<?php
/** @var array $plan @var array $trip @var bool $canEdit @var bool $owner @var bool $member @var bool $ai @var array $stayPartners */
require APP_PATH . '/Views/partials/site-header.php';
$colors = ['#F0306E', '#0E9F8E', '#F59E0B', '#6D4AFF', '#0284C7', '#16A34A', '#E05A1B'];
$dur = static fn(int $m) => $m < 60 ? $m . ' min' : intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . ($m % 60) . ' min' : '');
$place = $plan['place'];
$stay = $plan['stay'];
$saved = $trip['saved_at'] !== null && $owner;
$map = ['c' => [$place['lat'], $place['lon']], 'name' => $place['name'], 'colors' => $colors, 'days' => array_map(static fn($d) => array_values(array_map(
    static fn($i) => ['k' => $i['key'], 'n' => $i['name'], 'lat' => $i['lat'], 'lon' => $i['lon']], array_filter($d['items'], static fn($i) => $i['kind'] === 'place'))), $plan['days'])];
?>
<style>
body{background:var(--bg-soft);overflow-x:clip}
.trip [hidden]{display:none!important}
.trip{width:min(1180px,100% - 32px);margin:22px auto 0}
.thero{position:relative;overflow:hidden;margin:-22px calc(50% - 50vw) 0;min-height:clamp(380px,56vh,540px);background:var(--ink);color:#fff;display:flex;align-items:flex-end;isolation:isolate}
.thero img{position:absolute;inset:0;z-index:-2;width:100%;height:100%;object-fit:cover;object-position:center 45%;opacity:0;transition:opacity 1.4s ease}
.thero img.on{opacity:1;animation:tkb 12s ease-out both}
@keyframes tkb{from{transform:scale(1.02)}to{transform:scale(1.1)}}
.thero.noimg{background:var(--hibiscus-btn)}
.thero::after{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(180deg,rgba(14,16,36,.05) 25%,rgba(14,16,36,.8)),linear-gradient(90deg,rgba(14,16,36,.45),rgba(14,16,36,0) 60%)}
.thero .in{width:min(1180px,100% - 32px);margin:0 auto;padding:0 0 34px;display:flex;align-items:flex-end;justify-content:space-between;gap:20px 32px;flex-wrap:wrap}
.thero .txt{flex:1 1 520px;min-width:0}
.thero .kick{display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:800;letter-spacing:.07em;text-transform:uppercase;background:rgba(255,255,255,.16);backdrop-filter:blur(8px);padding:7px 12px;border-radius:99px}
.thero h1{margin:12px 0 14px;font-size:clamp(36px,5.4vw,64px);letter-spacing:-.04em;line-height:1.02;text-shadow:0 4px 30px rgba(14,16,36,.35)}
.thero .chips{display:flex;flex-wrap:wrap;gap:8px}
.thero .chips span{background:rgba(255,255,255,.18);backdrop-filter:blur(8px);padding:7px 13px;border-radius:99px;font-weight:700;font-size:14px}
.thero .facts{flex:none;display:grid;grid-template-columns:repeat(3,auto);gap:0;background:rgba(255,255,255,.95);color:var(--ink);border-radius:22px;padding:6px;box-shadow:0 24px 50px -24px rgba(14,16,36,.7)}
.thero .facts div{display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:104px;padding:12px 16px;text-align:center}
.thero .facts div + div{border-left:1px solid var(--line)}
.thero .facts b{font-size:28px;letter-spacing:-.03em;line-height:1}
.thero .facts small{margin-top:5px;font-size:12.5px;font-weight:700;color:var(--muted)}
.thero .credit{position:absolute;right:12px;top:12px;font-size:11.5px;color:rgba(255,255,255,.85);background:rgba(14,16,36,.35);padding:3px 8px;border-radius:8px}
.tbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:16px 0 0}
.tbar button,.tbar a{display:inline-flex;align-items:center;gap:8px;min-height:46px;padding:0 16px;border-radius:14px;border:2px solid var(--line);background:#fff;font:inherit;font-weight:800;font-size:15px;color:var(--ink);text-decoration:none;cursor:pointer}
.tbar button:hover,.tbar a:hover{border-color:var(--hibiscus);color:var(--hibiscus-dark)}
.tbar .keep{background:var(--hibiscus-btn);border-color:var(--hibiscus);color:#fff}
.tbar .keep:hover{background:var(--hibiscus-dark);color:#fff}
.tbar .keep[aria-pressed="true"]{background:#fff;color:var(--hibiscus-dark);border-color:var(--hibiscus)}
.tbar svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.tbar .keep[aria-pressed="true"] svg{fill:currentColor}
.tbar .spacer{flex:1}
.toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%) translateY(20px);background:var(--ink);color:#fff;padding:12px 18px;border-radius:14px;font-weight:700;opacity:0;transition:all .25s;z-index:50;pointer-events:none}
.toast.on{opacity:1;transform:translateX(-50%)}
.daynav{position:sticky;top:68px;z-index:6;display:flex;gap:8px;overflow-x:auto;padding:12px 0;margin-top:8px;background:var(--bg-soft);scrollbar-width:none}
.daynav a{flex:none;display:inline-flex;align-items:center;gap:8px;min-height:42px;padding:0 14px;border-radius:99px;background:#fff;border:1.5px solid var(--line);font-weight:800;font-size:14px;color:var(--ink);text-decoration:none}
.daynav a i{width:10px;height:10px;border-radius:50%}
.daynav a.on{border-color:var(--ink);background:var(--ink);color:#fff}
.tgrid{display:grid;grid-template-columns:minmax(0,1fr) 400px;gap:28px;align-items:start}
.side{position:sticky;top:124px;display:flex;flex-direction:column;gap:16px}
.ai{background:#fff;border-radius:22px;padding:18px 20px;border:1px solid var(--line);font-size:16.5px;line-height:1.6;margin-bottom:6px}
.ai b{display:flex;align-items:center;gap:8px;font-size:13px;text-transform:uppercase;letter-spacing:.06em;color:var(--hibiscus-dark);margin-bottom:4px}
.ai p{margin:0}
.ai.load p{color:var(--muted)}
.day{background:#fff;border-radius:24px;padding:20px 20px 14px;margin-bottom:18px;border:1px solid var(--line)}
.dhd{display:flex;align-items:center;gap:12px;margin-bottom:8px}
.dhd .num{flex:none;width:44px;height:44px;border-radius:14px;display:grid;place-items:center;color:#fff;font-weight:800;font-size:18px}
.dhd h2{margin:0;font-size:22px;letter-spacing:-.02em;line-height:1.15}
.dhd small{display:block;color:var(--muted);font-weight:700;font-size:13.5px}
.dhd .dx{margin-left:auto;border:0;background:#F4F4F8;border-radius:10px;min-height:40px;padding:0 12px;font:inherit;font-weight:700;color:var(--muted);cursor:pointer}
.tl{list-style:none;margin:0;padding:0}
.leg{display:flex;align-items:center;gap:8px;margin-left:21px;padding:8px 0 8px 22px;border-left:2px dashed #E2E3EA;font-size:13.5px;color:var(--muted);font-weight:700}
.leg svg{width:16px;height:16px;stroke:var(--muted);fill:none;stroke-width:2}
.leg em{font-style:normal;font-weight:600}
.stop{display:grid;grid-template-columns:46px 120px minmax(0,1fr);gap:14px;align-items:start;padding:6px 0}
.stop .at{font-weight:800;font-size:14px;padding-top:6px;text-align:right;color:var(--ink)}
.stop .ph{position:relative;display:block;border-radius:16px;overflow:hidden;aspect-ratio:4/3;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/40% no-repeat}
.stop .ph img{width:100%;height:100%;object-fit:cover}
.stop .ph .pin{position:absolute;top:6px;left:6px;width:26px;height:26px;border-radius:50%;color:#fff;font-weight:800;font-size:13px;display:grid;place-items:center;border:2px solid #fff}
.stop .bd{min-width:0;display:flex;flex-direction:column;gap:4px}
.stop .nm{font-weight:800;font-size:18px;line-height:1.25;color:var(--ink);text-decoration:none}
.stop .nm:hover{color:var(--hibiscus-dark)}
.stop .sb{font-size:13.5px;color:var(--muted)}
.stop .meta{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.stop .meta span{font-size:12px;font-weight:800;padding:3px 9px;border-radius:8px;background:var(--hibiscus-soft);color:var(--hibiscus-dark)}
.stop .meta span.h{background:#E3F6EF;color:#0B6B4F}
.stop .meta span.t{background:#F4F4F8;color:var(--ink)}
.stop.hl .ph{outline:3px solid var(--hibiscus);outline-offset:2px}
.edit{display:none;gap:6px;flex-wrap:wrap;margin-top:6px}
.editing .edit{display:flex}
.edit button,.edit select{min-height:40px;padding:0 12px;border-radius:10px;border:1.5px solid var(--line);background:#fff;font:inherit;font-size:13.5px;font-weight:700;color:var(--ink);cursor:pointer}
.edit button:hover{border-color:var(--hibiscus)}
.edit .rm{color:#9B1C1C}
.brk{display:flex;align-items:center;gap:10px;margin:4px 0 4px 60px;padding:10px 14px;border-radius:14px;background:#FFF8E6;font-weight:700;font-size:14px;color:#7A5200}
.brk svg{width:18px;height:18px;stroke:#B07800;fill:none;stroke-width:2}
.dft{display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:space-between;margin-top:10px;padding-top:12px;border-top:1px solid var(--line);font-size:14px;color:var(--muted);font-weight:700}
.dft a{color:var(--hibiscus-dark);font-weight:800;text-decoration:none}
.empty{padding:18px;border-radius:16px;background:#F7F7FA;color:var(--muted);font-weight:600}
.tidea{display:grid;grid-template-columns:110px minmax(0,1fr);gap:14px;margin-top:12px;padding:12px;border-radius:18px;background:linear-gradient(0deg,#F3FBF8,#F3FBF8);border:1px solid #CDEDE2;text-decoration:none;color:var(--ink)}
.tidea:hover{border-color:#0E9F8E;color:var(--ink)}
.tidea .tph{border-radius:12px;overflow:hidden;aspect-ratio:4/3;background:#DDF2EA url(/assets/img/symbol.svg) center/40% no-repeat}
.tidea .tph img{width:100%;height:100%;object-fit:cover}
.tidea .k{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#0B6B4F}
.tidea b{display:block;font-size:15.5px;line-height:1.3;margin:2px 0 4px}
.tidea .r{font-size:13px;font-weight:700;color:var(--muted);display:flex;flex-wrap:wrap;gap:4px 10px}
.tidea .r .p{color:var(--ink)}
.tidea .go{font-weight:800;color:#0B6B4F;font-size:13.5px}
.mapbox{background:#fff;border-radius:24px;border:1px solid var(--line);padding:12px}
.mapbox svg{width:100%;height:auto;display:block;border-radius:16px;background:#F2F7F5}
.mapbox .lg{display:flex;flex-wrap:wrap;gap:6px 12px;margin:10px 4px 2px;font-size:13px;font-weight:700}
.mapbox .lg button{display:inline-flex;align-items:center;gap:6px;border:0;background:none;font:inherit;cursor:pointer;color:var(--ink);padding:4px 2px;min-height:32px}
.mapbox .lg button[aria-pressed="false"]{opacity:.4}
.mapbox .lg i{width:12px;height:12px;border-radius:50%}
.mapbox .note{margin:6px 4px 0;font-size:12px;color:var(--muted)}
.sbox{background:#fff;border-radius:24px;border:1px solid var(--line);padding:18px}
.sbox h3{margin:0 0 4px;font-size:18px}
.sbox p{margin:0 0 12px;color:var(--muted);font-size:14px}
.sbox .links{display:flex;flex-direction:column;gap:8px}
.sbox .links a{display:flex;align-items:center;justify-content:space-between;min-height:48px;padding:0 16px;border-radius:14px;border:2px solid var(--line);font-weight:800;text-decoration:none;color:var(--ink)}
.sbox .links a:first-child{background:var(--hibiscus-btn);border-color:var(--hibiscus);color:#fff}
.sbox small{display:block;margin-top:10px;color:var(--muted);font-size:12.5px;line-height:1.45}
.more{margin-top:10px}
.more h2{font-size:24px;letter-spacing:-.02em;margin:26px 0 12px}
.spare{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px}
.sp{background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden;display:flex;flex-direction:column}
.sp .ph{aspect-ratio:3/2;background:var(--hibiscus-soft) url(/assets/img/symbol.svg) center/36% no-repeat}
.sp .ph img{width:100%;height:100%;object-fit:cover}
.sp .b{padding:10px 12px 12px;display:flex;flex-direction:column;gap:4px;flex:1}
.sp a.n{font-weight:800;color:var(--ink);text-decoration:none;line-height:1.25}
.sp small{color:var(--muted)}
.sp select{margin-top:auto;min-height:40px;border-radius:10px;border:1.5px solid var(--line);font:inherit;font-size:13.5px;font-weight:700;background:#fff;display:none}
.editing .sp select{display:block}
.notes{margin:14px 0 0;padding:0;list-style:none;color:var(--muted);font-size:14px}
.disc{margin:22px 0 0;font-size:13px;color:var(--muted);line-height:1.55}
.addday{display:none;width:100%;min-height:54px;border-radius:18px;border:2px dashed #D9DAE3;background:#fff;font:inherit;font-weight:800;color:var(--muted);cursor:pointer;margin-bottom:18px}
.editing .addday{display:block}
.addday:hover{border-color:var(--hibiscus);color:var(--hibiscus-dark)}
@media print{
  .site-head,.site-foot,footer,.tbar,.daynav,.edit,.addday,.toast,#cc,.extras,.sbox,#ideas,#tours,.ai .load,.mapbox .lg button{display:none!important}
  body,main.trip{background:#fff}
  .trip{width:100%;margin:0}
  .thero{min-height:0;margin:0;background:#fff!important;color:var(--ink)}
  .thero img,.thero::after{display:none}
  .thero .in{width:100%;padding:0 0 10px}
  .thero .kick{background:none;padding:0}
  .thero .facts{box-shadow:none;border:1px solid var(--line)}
  .thero .chips span{background:#F4F4F8;color:var(--ink)}
  .tgrid{display:block}
  .side{position:static}
  .mapbox{break-inside:avoid;max-width:520px;margin:0 0 16px}
  .day{break-inside:avoid-page;border:1px solid #ddd}
  .stop{break-inside:avoid}
  .tidea{border:1px solid #ddd}
  a{color:var(--ink)}
}
@media (max-width:980px){.tgrid{grid-template-columns:1fr}.side{position:static}.mapbox{order:-1}}
@media (max-width:560px){
  .thero{min-height:0;padding-top:170px;margin-top:-22px}.thero .in{padding-bottom:20px}
  .thero .facts{width:100%;grid-template-columns:repeat(3,minmax(0,1fr))}.thero .facts div{min-width:0;padding:10px 6px}.thero .facts b{font-size:22px}
  .stop{grid-template-columns:84px minmax(0,1fr);gap:10px}
  .stop .at{grid-column:1/-1;text-align:left;padding:0}
  .stop .nm{font-size:16px}
  .brk{margin-left:0}
  .day{padding:16px 14px 12px}
  .tidea{grid-template-columns:86px minmax(0,1fr)}
  .tbar .spacer{display:none}
}
</style>

<main class="trip" data-token="<?= e($trip['token']) ?>" data-edit="<?= $canEdit ? '1' : '0' ?>">
  <?php $heroPhotos = $heroPhotos ?? ($place['photo'] ? [['src' => $place['photo'], 'name' => $place['name']]] : []); ?>
  <section class="thero<?= $heroPhotos ? '' : ' noimg' ?>"<?= count($heroPhotos) > 1 ? ' data-fade' : '' ?>>
    <?php foreach ($heroPhotos as $hi => $hp): ?><img class="<?= $hi === 0 ? 'on' : '' ?>" <?= wide_img($hp['src']) ?> alt="" decoding="async"<?= $hi ? ' loading="lazy"' : ' fetchpriority="high"' ?> onerror="this.remove()"><?php endforeach; ?>
    <?php
      $nPlaces = 0; $road = 0;
      foreach ($plan['days'] as $dd) { $road += (int) ($dd['drive_min'] ?? 0); foreach ($dd['items'] as $ii) { if (($ii['kind'] ?? '') === 'place') $nPlaces++; } }
    ?>
    <div class="in">
      <div class="txt">
      <div class="kick">Trip plan<?= $place['country'] ? ' · ' . e($place['country']) : '' ?></div>
      <h1><?= e($plan['title']) ?></h1>
      <div class="chips">
        <?php if ($plan['start']): $s = new DateTimeImmutable($plan['start']); ?><span><?= e($s->format('j M') . ' to ' . $s->modify('+' . ($plan['days_count'] - 1) . ' day')->format('j M Y')) ?></span><?php endif; ?>
        <span><?= e($plan['who']) ?></span>
        <span><?= e(ucfirst($plan['pace'])) ?> pace</span>
        <?php foreach ($plan['vibe'] as $v): ?><span><?= e(ucfirst($v)) ?></span><?php endforeach; ?>
      </div>
      </div>
      <div class="facts" aria-label="Trip at a glance">
        <div><b><?= (int) $plan['days_count'] ?></b><small><?= (int) $plan['days_count'] === 1 ? 'day' : 'days' ?></small></div>
        <div><b><?= $nPlaces ?></b><small><?= $nPlaces === 1 ? 'place' : 'places' ?></small></div>
        <div><b><?= $road >= 60 ? e(round($road / 60, $road >= 600 ? 0 : 1) . ' h') : ($road > 0 ? e($road . 'm') : '&ndash;') ?></b><small>on the road</small></div>
      </div>
    </div>
  </section>

  <div class="tbar">
    <button type="button" class="keep" id="keep" aria-pressed="<?= $saved ? 'true' : 'false' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0112 5.5 5.5 5.5 0 0121.5 12C19 16.5 12 21 12 21z"/></svg><span><?= $saved ? 'Kept in My trips' : 'Keep in My trips' ?></span></button>
    <button type="button" id="share"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>Share</button>
    <?php if ($canEdit): ?><button type="button" id="editbtn" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16z"/></svg><span>Change the plan</span></button><?php endif; ?>
    <?php if ($plan['start']): ?><a href="/trip/<?= e($trip['token']) ?>/calendar.ics"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>Add to calendar</a><?php endif; ?>
    <button type="button" id="print"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/></svg>Print</button>
    <span class="spacer"></span>
    <?php if ($place['url']): ?><a href="<?= e($place['url']) ?>">About <?= e($place['name']) ?></a><?php endif; ?>
    <a href="/plan">New trip</a>
    <?php if ($saved): ?><button type="button" id="del">Remove</button><?php endif; ?>
  </div>

  <nav class="daynav" aria-label="Days">
    <?php foreach ($plan['days'] as $i => $d): ?><a href="#day-<?= (int) $d['n'] ?>" data-day="<?= $i ?>"><i style="background:<?= $colors[$i % count($colors)] ?>"></i>Day <?= (int) $d['n'] ?></a><?php endforeach; ?>
    <?php if ($plan['tours']): ?><a href="#tours">Tours</a><?php endif; ?>
    <a href="#stay">Stay</a>
  </nav>

  <div class="tgrid">
    <div>
      <?php if ($ai): ?><div class="ai load" id="ai" hidden><b><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3l2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2z"/></svg>Your trip at a glance</b><p>Writing a short overview...</p></div><?php endif; ?>

      <div id="days">
      <?php foreach ($plan['days'] as $i => $d): $col = $colors[$i % count($colors)]; $pinN = 0; ?>
        <section class="day" id="day-<?= (int) $d['n'] ?>" data-day="<?= $i ?>">
          <div class="dhd">
            <span class="num" style="background:<?= $col ?>"><?= (int) $d['n'] ?></span>
            <div><h2><?= e($d['title']) ?></h2><small>Day <?= (int) $d['n'] ?><?= $d['date'] ? ' · ' . e($d['date']) : '' ?><?= $d['end'] ? ' · ' . e($d['start']) . ' to about ' . e($d['end']) : '' ?></small></div>
            <?php if ($canEdit): ?><button type="button" class="dx edit-only" data-act="dropday" hidden>Remove day</button><?php endif; ?>
          </div>
          <?php if (!$d['items']): ?>
            <p class="empty">A free day. <?= $canEdit ? 'Use "Change the plan" to add places from the ideas below.' : 'Rest, wander or book a tour.' ?></p>
          <?php endif; ?>
          <ol class="tl">
          <?php foreach ($d['items'] as $it): ?>
            <?php if ($it['kind'] === 'break'): ?>
              <li class="brk"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10h13v3a6 6 0 01-6 6h-1a6 6 0 01-6-6z"/><path d="M17 11h2a2 2 0 010 4h-2.5"/></svg><?= e($it['at']) ?> · Lunch break, about an hour</li>
            <?php continue; endif; $pinN++; ?>
            <?php if ($it['leg']): ?>
              <li class="leg"><?php if ($it['leg']['mode'] === 'walk'): ?><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="13" cy="4" r="2"/><path d="M10 21l2-6 3 3v3M7 12l3-4 4 1 3 4"/></svg><?= (int) $it['leg']['min'] ?> min walk<?php else: ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 17h14v-5l-2-5H7l-2 5z"/><circle cx="8" cy="17" r="2"/><circle cx="16" cy="17" r="2"/></svg><?= e($dur((int) $it['leg']['min'])) ?> by road<?= $it['leg']['km'] !== null ? ' · ' . e(\App\Services\Locale::distance((float) $it['leg']['km'], 1)) : '' ?> <em><?= $it['leg']['source'] === 'live' ? '(traffic for that time)' : '(estimate)' ?></em><?php endif; ?></li>
            <?php endif; ?>
            <li class="stop" data-key="<?= e($it['key']) ?>">
              <div class="at"><?= e($it['at']) ?></div>
              <a class="ph" href="<?= e($it['url']) ?>" tabindex="-1" aria-hidden="true"><?php if ($it['photo']): ?><img src="<?= e($it['photo']) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?><span class="pin" style="background:<?= $col ?>"><?= $pinN ?></span></a>
              <div class="bd">
                <a class="nm" href="<?= e($it['url']) ?>"><?= e($it['name']) ?></a>
                <div class="sb"><?= e($it['sub']) ?><?= $it['area'] ? ' · ' . e($it['area']) : '' ?></div>
                <div class="meta">
                  <span class="t">About <?= e($dur((int) $it['stay'])) ?> here</span>
                  <?php if ($it['heritage']): ?><span class="h">World Heritage</span><?php endif; ?>
                  <?php if ($it['rating']): ?><span class="t">&#9733; <?= e((string) $it['rating']['avg']) ?> (<?= (int) $it['rating']['count'] ?>)</span><?php endif; ?>
                  <?php foreach ($it['why'] as $w): ?><span><?= e(ucfirst($w)) ?></span><?php endforeach; ?>
                </div>
                <?php if ($canEdit): ?><div class="edit">
                  <button type="button" data-act="up" aria-label="Move earlier">&uarr; Earlier</button>
                  <button type="button" data-act="down" aria-label="Move later">&darr; Later</button>
                  <select data-act="move" aria-label="Move to another day"><option value="">Move to day...</option><?php foreach ($plan['days'] as $j => $dd): if ($j !== $i): ?><option value="<?= $j ?>">Day <?= (int) $dd['n'] ?></option><?php endif; endforeach; ?></select>
                  <button type="button" class="rm" data-act="remove">Remove</button>
                </div><?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
          </ol>
          <?php if ($d['tour']): $t = $d['tour']; ?>
            <a class="tidea" href="<?= e($t['go']) ?>&amp;src=trip<?= $place['id'] ? '&amp;d=' . (int) $place['id'] : '' ?>" target="_blank" rel="sponsored noopener">
              <span class="tph"><?php if ($t['photo']): ?><img src="<?= e($t['photo']) ?>" alt="" loading="lazy" decoding="async" onerror="this.remove()"><?php endif; ?></span>
              <span><span class="k">Tour idea<?= !empty($t['for']) ? ' for ' . e($t['for']) : '' ?></span><b><?= e($t['title']) ?></b>
                <span class="r"><?php if ($t['rating']): ?><span>&#9733; <?= e(number_format((float) $t['rating'], 1)) ?> (<?= number_format((int) $t['reviews']) ?>)</span><?php endif; ?><?php if ($t['duration']): ?><span><?= e($t['duration']) ?></span><?php endif; ?><?php if ($t['free_cancel']): ?><span>Free cancellation</span><?php endif; ?><?php if ($t['price']): ?><span class="p">from <?= e($t['price']) ?></span><?php endif; ?></span>
                <span class="go">See on Viator &#8599;</span></span>
            </a>
          <?php endif; ?>
          <?php if ($d['items']): ?><div class="dft"><span><?= $d['drive_min'] > 0 ? 'About ' . e($dur((int) $d['drive_min'])) . ' on the road' : 'Mostly on foot' ?></span><?php if ($d['maps']): ?><a href="<?= e($d['maps']) ?>" target="_blank" rel="noopener">Open this day in Google Maps &#8599;</a><?php endif; ?></div><?php endif; ?>
        </section>
      <?php endforeach; ?>
      </div>
      <?php if ($canEdit): ?><button type="button" class="addday" id="addday">+ Add a day</button><?php endif; ?>

      <?php if ($plan['notes']): ?><ul class="notes"><?php foreach ($plan['notes'] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?></ul><?php endif; ?>

      <?php if ($plan['spare']): ?>
      <section class="more" id="ideas">
        <h2>More ideas near <?= e($place['name']) ?></h2>
        <div class="spare">
          <?php foreach ($plan['spare'] as $sp): ?>
            <div class="sp" data-key="<?= e($sp['key']) ?>">
              <div class="ph"><?php if ($sp['photo']): ?><img src="<?= e($sp['photo']) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></div>
              <div class="b"><a class="n" href="<?= e($sp['url']) ?>"><?= e($sp['name']) ?></a><small><?= e($sp['sub']) ?></small>
                <?php if ($canEdit): ?><select data-act="add" aria-label="Add <?= e($sp['name']) ?> to a day"><option value="">Add to day...</option><?php foreach ($plan['days'] as $j => $dd): ?><option value="<?= $j ?>">Day <?= (int) $dd['n'] ?></option><?php endforeach; ?></select><?php endif; ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>

      <?php if ($plan['tours']): ?>
      <section class="more" id="tours">
        <h2>Tours and experiences in <?= e($place['name']) ?></h2>
        <div class="spare">
          <?php foreach (array_slice($plan['tours'], 0, 8) as $t): ?>
            <a class="sp" style="text-decoration:none;color:inherit" href="<?= e($t['go']) ?>&amp;src=trip<?= $place['id'] ? '&amp;d=' . (int) $place['id'] : '' ?>" target="_blank" rel="sponsored noopener">
              <div class="ph"><?php if ($t['photo']): ?><img src="<?= e($t['photo']) ?>" alt="" loading="lazy" decoding="async" onerror="this.remove()"><?php endif; ?></div>
              <div class="b"><span class="n" style="font-weight:800;line-height:1.25"><?= e($t['title']) ?></span>
                <small><?= $t['rating'] ? '&#9733; ' . e(number_format((float) $t['rating'], 1)) . ' (' . number_format((int) $t['reviews']) . ')' : '' ?><?= $t['duration'] ? ($t['rating'] ? ' · ' : '') . e($t['duration']) : '' ?></small>
                <?php if ($t['price']): ?><small style="color:var(--ink);font-weight:800">from <?= e($t['price']) ?></small><?php endif; ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>

      <p class="disc">Travel times come from Google for the day and hour shown<?= $plan['start'] ? '' : ' (a typical day two weeks from now, as no dates were chosen)' ?>; times at each place are a guide. Check opening hours before you go.
        <?php if ($plan['tours'] || array_filter($plan['days'], static fn($d) => $d['tour'])): ?>Tours, ratings and from-prices come from Viator and were checked within the last day; the final price is on Viator.<?php endif; ?>
        inoutin may earn a commission if you book through these links, at no extra cost to you. Partners cannot pay to change our plans or rankings. <a href="/terms#money">How inoutin makes money</a></p>
    </div>

    <aside class="side">
      <div class="mapbox" id="mapbox">
        <svg id="map" viewBox="0 0 400 320" role="img" aria-label="Map of the places in this plan"></svg>
        <div class="lg" id="legend"></div>
        <p class="note">A simple sketch of where things are. Use "Open this day in Google Maps" for directions.</p>
      </div>
      <?php if ($stayPartners): ?>
      <div class="sbox" id="stay">
        <h3>Where to stay in <?= e($place['name']) ?></h3>
        <p><?= e((new DateTimeImmutable($stay['in']))->format('D j M')) ?> to <?= e((new DateTimeImmutable($stay['out']))->format('D j M')) ?>, <?= (int) $stay['nights'] ?> night<?= $stay['nights'] === 1 ? '' : 's' ?>, <?= (int) $stay['adults'] ?> adult<?= $stay['adults'] === 1 ? '' : 's' ?></p>
        <div class="links">
          <?php $qs = http_build_query(array_filter(['d' => $stay['d'], 'place' => $stay['d'] ? null : $stay['place'], 'lat' => $stay['d'] ? null : $stay['lat'], 'lng' => $stay['d'] ? null : $stay['lng'], 'in' => $stay['in'], 'out' => $stay['out'], 'ad' => $stay['adults'], 'src' => 'trip'], static fn($v) => $v !== null));
          foreach ($stayPartners as $sp): ?><a href="/go/<?= e($sp['slug']) ?>?<?= e($qs) ?>" target="_blank" rel="sponsored noopener">See prices on <?= e($sp['name']) ?> <span aria-hidden="true">&#8599;</span></a><?php endforeach; ?>
        </div>
        <small>Opens the booking site in a new tab. inoutin may earn a commission, at no extra cost to you.</small>
      </div>
      <?php endif; ?>
      <?php $exName = $place['name']; $exCompact = true; $exSrc = 'trip';
            $exQuery = $place['id'] ? 'd=' . (int) $place['id'] : http_build_query(['place' => $place['name'], 'country' => (string) $place['country'], 'lat' => $place['lat'], 'lng' => $place['lon']]);
            require APP_PATH . '/Views/partials/extras.php'; ?>
    </aside>
  </div>
</main>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
<script type="application/json" id="trip-map"><?= json_encode($map, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script>window.TRIP = <?= json_encode(['member' => $member, 'saved' => $saved, 'ai' => $ai], JSON_HEX_TAG) ?>;</script>
<script src="<?= e(asset('assets/js/trip.js')) ?>" defer></script>
<script>
(function () {
  var h = document.querySelector('.thero[data-fade]');
  if (!h || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
  var i = 0;
  setInterval(function () {
    var im = h.querySelectorAll('img'); if (im.length < 2) return;
    im[i % im.length].classList.remove('on'); i = (i + 1) % im.length; im[i].classList.add('on');
  }, 6000);
})();
</script>
