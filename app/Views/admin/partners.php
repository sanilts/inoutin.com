<?php $heading = 'Partners'; require APP_PATH . '/Views/console/_top.php';
use App\Repos\Partners;
$csrf = \App\Core\Session::csrfField();
$total = array_sum($clicks); ?>
<div class="cwrap">
  <div class="formwrap wide" style="margin-top:0">
        <p class="lead">Tours from Viator; tickets, transfers, car rental and eSIMs through Travelpayouts; and hotel booking sites shown in the "Where to stay" box on destination, attraction and planner pages. A partner appears once it is switched on and has its link and your affiliate ID. <?= $total ?> clicks in the last 30 days.</p>

    <form class="box" method="post" action="<?= cb() ?>/partners/check-travelpayouts"><?= $csrf ?>
      <h2>Hotels and flights through Travelpayouts</h2>
      <p class="note" style="margin:0 0 12px">Booking.com, Agoda, Expedia, Hotels.com and Trip.com (for the "Where to stay" box) and Aviasales (flights) can be tracked through Travelpayouts with no affiliate ID of their own.
        Join each brand in Travelpayouts (Programs, Programs catalog) for the inoutin project, wait for approval, then press this button: it asks Travelpayouts which ones you have joined, switches those on and keeps the rest off.
        Clicks are only counted when a person clicks; robots that follow links are no longer counted.</p>
      <button class="btn small" type="submit">Check which ones I have joined</button>
    </form>

    <div class="box">
      <h2>How links are built</h2>
      <p class="note" style="margin:0">The link pattern is the partner's search address with these placeholders, filled in for each traveller:
        <code>{id}</code> your affiliate ID, <code>{place}</code>, <code>{country}</code>, <code>{lat}</code>, <code>{lng}</code>, <code>{checkin}</code> and <code>{checkout}</code> (YYYY-MM-DD), <code>{nights}</code>, <code>{adults}</code>, <code>{rooms}</code>, <code>{label}</code> (tells you which page sent the booking).
        If you joined through a network such as Awin, Travelpayouts or CJ, put its tracking link in "Wrap with" and write <code>{url}</code> where the partner address goes.
        Use "Try the link" to check it opens the right search before switching a partner on.</p>
    </div>

    <?php if ($top): ?>
    <div class="box"><h2>Top places, last 30 days</h2>
      <table class="tbl"><tr><th>Place</th><th>Clicks</th></tr>
        <?php foreach ($top as $t): ?><tr><td><?= e($t['name'] ?? '') ?> <span class="note">(<?= e($t['subject_type']) ?>)</span></td><td><?= (int) $t['n'] ?></td></tr><?php endforeach; ?>
      </table></div>
    <?php endif; ?>

    <?php foreach ($rows as $p): if ($p['kind'] === 'tours'): $vOk = \App\Services\Viator::configured(); ?>
      <form class="box" id="p-<?= e($p['slug']) ?>" method="post" action="<?= cb() ?>/partners/<?= e($p['slug']) ?>" autocomplete="off"><?= $csrf ?>
        <h2 style="display:flex;align-items:center;gap:10px;flex-wrap:wrap"><?= e($p['name']) ?> <span class="note">tours</span>
          <span class="pill <?= $p['enabled'] && $vOk ? 'published' : ($p['enabled'] ? 'pending' : '') ?>"><?= $p['enabled'] && $vOk ? 'Live' : ($p['enabled'] ? 'On, waiting for the API key' : 'Off') ?></span>
          <span class="note" style="font-weight:600"><?= (int) ($clicks[(int) $p['id']] ?? 0) ?> clicks in 30 days</span></h2>
        <?php if ($p['help']): ?><p class="note" style="margin:-4px 0 14px"><?= e($p['help']) ?> <a href="<?= cb() ?>/settings#viator">Viator settings</a></p><?php endif; ?>
        <input type="hidden" name="name" value="<?= e($p['name']) ?>"><input type="hidden" name="sort" value="<?= (int) $p['sort'] ?>">
        <label class="check"><input type="checkbox" name="enabled" value="1"<?= $p['enabled'] ? ' checked' : '' ?>> <span>Show Viator tours to travellers</span></label>
        <button class="btn primary small" type="submit">Save</button>
      </form>
    <?php continue; endif; $ready = Partners::ready($p); $live = $ready && $p['enabled']; ?>
      <form class="box" id="p-<?= e($p['slug']) ?>" method="post" action="<?= cb() ?>/partners/<?= e($p['slug']) ?>" autocomplete="off"><?= $csrf ?>
        <h2 style="display:flex;align-items:center;gap:10px;flex-wrap:wrap"><?= e($p['name']) ?> <span class="note"><?= e(strtolower(Partners::KINDS[$p['kind']] ?? $p['kind'])) ?></span>
          <span class="pill <?= $live ? 'published' : ($p['enabled'] ? 'pending' : '') ?>"><?= $live ? 'Live' : ($p['enabled'] ? (($p['via'] ?? null) === 'travelpayouts' ? 'On, waiting for the Travelpayouts API token' : 'On, but missing link or ID') : 'Off') ?></span>
          <span class="note" style="font-weight:600"><?= (int) ($clicks[(int) $p['id']] ?? 0) ?> clicks in 30 days</span></h2>
        <?php if ($p['help']): ?><p class="note" style="margin:-4px 0 14px"><?= e($p['help']) ?></p><?php endif; ?>
        <label class="check"><input type="checkbox" name="enabled" value="1"<?= $p['enabled'] ? ' checked' : '' ?>> <span>Show this partner to travellers</span></label>
        <label class="check"><input type="checkbox" name="via" value="travelpayouts"<?= ($p['via'] ?? null) === 'travelpayouts' ? ' checked' : '' ?>> <span>Track through Travelpayouts <span class="note">(joined there: the link pattern is the brand's own address, no ID needed)</span></span></label>
        <div class="field"><label for="id-<?= e($p['slug']) ?>">Your affiliate ID</label>
          <input type="text" id="id-<?= e($p['slug']) ?>" name="affiliate_id" value="<?= e((string) $p['affiliate_id']) ?>" spellcheck="false"></div>
        <div class="field"><label for="t-<?= e($p['slug']) ?>">Link pattern</label>
          <textarea id="t-<?= e($p['slug']) ?>" name="link_template" spellcheck="false" style="min-height:80px;font-family:ui-monospace,monospace;font-size:13.5px"><?= e((string) $p['link_template']) ?></textarea></div>
        <div class="field"><label for="w-<?= e($p['slug']) ?>">Wrap with <span class="note">(only for affiliate networks)</span></label>
          <input type="text" id="w-<?= e($p['slug']) ?>" name="wrap_template" value="<?= e((string) $p['wrap_template']) ?>" spellcheck="false" placeholder="https://network.example/click?...&url={url}"></div>
        <div style="display:flex;gap:14px;flex-wrap:wrap">
          <div class="field" style="flex:1;min-width:180px"><label for="n-<?= e($p['slug']) ?>">Name shown on the button</label><input type="text" id="n-<?= e($p['slug']) ?>" name="name" value="<?= e($p['name']) ?>"></div>
          <div class="field" style="width:120px"><label for="s-<?= e($p['slug']) ?>">Order</label><input type="number" id="s-<?= e($p['slug']) ?>" name="sort" value="<?= (int) $p['sort'] ?>"></div>
        </div>
        <p style="margin:6px 0 0;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
          <button class="btn primary small" type="submit">Save</button>
          <?php if ($ready): ?><a class="btn ghost small" target="_blank" rel="noopener" href="/go/<?= e($p['slug']) ?>?test=1&amp;place=Munnar%2C%20India&amp;country=India&amp;lat=10.0889&amp;lng=77.0595&amp;src=admin">Try the link (Munnar, India)</a><?php endif; ?>
          <?php if (($p['via'] ?? null) === 'travelpayouts'): ?><button class="btn ghost small" type="submit" formaction="<?= cb() ?>/partners/<?= e($p['slug']) ?>/test">Check tracking with Travelpayouts</button><?php endif; ?>
        </p>
      </form>
    <?php endforeach; ?>

    <form class="box" method="post" action="<?= cb() ?>/partners/add"><?= $csrf ?>
      <h2>Add another partner</h2>
      <div class="field"><label for="newname">Name</label><input type="text" id="newname" name="name" placeholder="For example Hostelworld or MakeMyTrip" required></div>
      <button class="btn ghost small" type="submit">Add partner</button>
    </form>
  </div>
</div>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
