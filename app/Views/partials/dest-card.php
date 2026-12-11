<?php
/** @var array $d  destination row; @var string $countrySlug; @var bool $showRank */
$href = '/destinations/' . $countrySlug . '/' . $d['slug'];
$cat  = App\Repos\Places::CATEGORIES[$d['category']] ?? '';
?>
<a class="card" href="<?= e($href) ?>">
  <div class="ph<?= $d['image_file'] ? '' : ' noimg' ?>">
    <?php if ($d['image_file']): ?>
      <img src="/media/d/<?= (int) $d['id'] ?>" alt="<?= e($d['name']) ?>" loading="lazy" decoding="async" width="360" height="270" onerror="this.parentNode.classList.add('noimg');this.remove()">
    <?php endif; ?>
    <?php if (!empty($showRank) && (int) $d['rank_in_country'] > 0): ?><span class="rank">#<?= (int) $d['rank_in_country'] ?></span><?php endif; ?>
  </div>
  <div class="body">
    <h3><?= e($d['name']) ?></h3>
    <?php if (!empty($d['description'])): ?><p><?= e(ucfirst($d['description'])) ?></p><?php endif; ?>
    <?php if ($cat): ?><span class="tag"><?= e($cat) ?></span><?php endif; ?>
  </div>
</a>
