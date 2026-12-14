<?php
/** @var array $rc restaurant row; @var string $countrySlug; @var bool $showRank */
use App\Repos\Restaurants;

if (empty($GLOBALS['__rcCss'])): $GLOBALS['__rcCss'] = true; ?>
<style>
.rcard .ph.food{display:grid;place-items:center;background:var(--tint,#FFE7EF)}
.rcard .ph.food::after{display:none}
.rcard .ph.food svg{width:30%;height:auto;fill:none;stroke:var(--ink-tint,#B8124B);stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round;opacity:.85}
.rcard .ph.food em{position:absolute;bottom:12px;left:0;right:0;text-align:center;font-style:normal;font-weight:800;font-size:13px;color:var(--ink-tint,#B8124B);opacity:.9}
.rcard .kindb{position:absolute;top:10px;right:10px;background:rgba(255,255,255,.92);color:var(--ink);font-weight:700;font-size:12px;padding:3px 9px;border-radius:99px}
.rcard .tags{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
.rcard .tags .tag{margin-top:0}
.rcard .tag.ok{color:#0B6B47;background:#E2F6EC}
</style>
<?php endif;
$rcTints = [['#FFE7EF', '#B8124B'], ['#FFF1DB', '#9A5300'], ['#E3F4EA', '#1C6B43'], ['#E6EEFF', '#2B4FA8'], ['#F1E8FF', '#6430B0'], ['#E0F5F6', '#11686E']];
$rcTint = $rcTints[crc32((string) ($rc['cuisine'] ?: $rc['name'])) % count($rcTints)];
$rcCu = Restaurants::cuisineLabel($rc['cuisine'], 2);
$rcBooks = in_array($rc['reservation'] ?? '', ['yes', 'required', 'recommended', 'only'], true);
$rcDiets = Restaurants::dietLabels($rc['diet'] ?? null);
?>
<a class="card rcard" href="/restaurants/<?= e($countrySlug) ?>/<?= e($rc['slug']) ?>">
  <div class="ph<?= $rc['image_file'] ? '' : ' food' ?>" style="--tint:<?= $rcTint[0] ?>;--ink-tint:<?= $rcTint[1] ?>">
    <?php if ($rc['image_file']): ?>
      <img src="/media/r/<?= (int) $rc['id'] ?>" alt="<?= e($rc['name']) ?>" loading="lazy" decoding="async" width="360" height="270" onerror="this.parentNode.classList.add('food');this.remove()">
    <?php else: ?>
      <?php if ($rc['kind'] === 'cafe'): ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9h13v5a5 5 0 01-5 5H9a5 5 0 01-5-5z"/><path d="M17 10h1.5a2.5 2.5 0 010 5H17"/><path d="M8 3c0 1.5 1 1.5 1 3M12 3c0 1.5 1 1.5 1 3"/></svg>
      <?php else: ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3v8M5 3v5a2 2 0 004 0V3M7 11v10"/><path d="M17 21V3c-2 1-3.5 3.5-3.5 7 0 2 1 3 3.5 3"/></svg><?php endif; ?>
      <?php if ($rcCu): ?><em><?= e($rcCu) ?></em><?php endif; ?>
    <?php endif; ?>
    <?php if (!empty($showRank) && isset($rc['rank'])): ?><span class="rank">#<?= (int) $rc['rank'] ?></span><?php endif; ?>
    <?php if ($rc['kind'] === 'cafe'): ?><span class="kindb">Cafe</span><?php endif; ?>
  </div>
  <div class="body">
    <h3><?= e($rc['name']) ?></h3>
    <?php if (!empty($rc['town'])): ?><p class="town" style="margin:0 0 2px;font-weight:700;font-size:13px;color:var(--muted)"><?= e($rc['town']) ?></p><?php endif; ?>
    <?php if ($rc['image_file'] && $rcCu): ?><p><?= e($rcCu) ?></p><?php elseif (!empty($rc['description'])): ?><p><?= e(ucfirst((string) $rc['description'])) ?></p><?php elseif (!$rcCu && !empty($rc['address'])): ?><p><?= e($rc['address']) ?></p><?php endif; ?>
    <?php if ((int) ($rc['rating_count'] ?? 0) > 0): ?><span class="rating-line"><?php $value = (float) $rc['rating_avg']; require APP_PATH . '/Views/partials/stars.php'; ?> <small><?= (int) $rc['rating_count'] ?></small></span><?php endif; ?>
    <?php if ($rcBooks || $rcDiets): ?><span class="tags">
      <?php if ($rcBooks): ?><span class="tag ok">Takes bookings</span><?php endif; ?>
      <?php foreach (array_slice($rcDiets, 0, 2) as $rcDl): ?><span class="tag"><?= e($rcDl) ?></span><?php endforeach; ?>
    </span><?php endif; ?>
  </div>
</a>
