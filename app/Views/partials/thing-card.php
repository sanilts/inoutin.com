<?php
/** @var array $t attraction row; @var string $countrySlug; @var bool $showRank; @var bool $showPlace */
$cat = App\Repos\Things::CATEGORIES[$t['category']] ?? '';
?>
<a class="card" href="/things-to-do/<?= e($countrySlug) ?>/<?= e($t['slug']) ?>">
  <div class="ph<?= $t['image_file'] ? '' : ' noimg' ?>">
    <?php if ($t['image_file']): ?>
      <img src="/media/a/<?= (int) $t['id'] ?>" alt="<?= e($t['name']) ?>" loading="lazy" decoding="async" width="360" height="270" onerror="this.parentNode.classList.add('noimg');this.remove()">
    <?php endif; ?>
    <?php if (!empty($showRank) && isset($t['rank'])): ?><span class="rank">#<?= (int) $t['rank'] ?></span><?php endif; ?>
    <?php if ((int) $t['heritage'] === 1): ?><span class="badge" title="UNESCO World Heritage Site">World Heritage</span><?php endif; ?>
  </div>
  <div class="body">
    <h3><?= e($t['name']) ?></h3>
    <?php if (!empty($showPlace) && !empty($t['dest_name'])): ?><p><?= e($t['dest_name']) ?></p>
    <?php elseif (!empty($t['description'])): ?><p><?= e(ucfirst($t['description'])) ?></p><?php endif; ?>
    <?php if ((int) ($t['rating_count'] ?? 0) > 0): ?><span class="rating-line"><?php $value = (float) $t['rating_avg']; require APP_PATH . '/Views/partials/stars.php'; ?> <small><?= (int) $t['rating_count'] ?></small></span><?php endif; ?>
    <?php if ($cat): ?><span class="tag"><?= e($cat) ?></span><?php endif; ?>
  </div>
</a>
