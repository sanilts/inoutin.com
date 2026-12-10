<?php
/** @var float $value 0..5; @var int|null $size px */
$v = max(0, min(5, (float) $value));
$sz = (int) ($size ?? 16);
$id = 'g' . bin2hex(random_bytes(3));
?><span class="stars" role="img" aria-label="<?= e(number_format($v, 1)) ?> out of 5 stars"><?php for ($i = 1; $i <= 5; $i++):
  $fill = max(0, min(1, $v - ($i - 1))); ?><svg viewBox="0 0 24 24" width="<?= $sz ?>" height="<?= $sz ?>" aria-hidden="true"><?php if ($fill > 0 && $fill < 1): ?><defs><linearGradient id="<?= $id . $i ?>"><stop offset="<?= $fill ?>" stop-color="currentColor"/><stop offset="<?= $fill ?>" stop-color="#E3E4EC"/></linearGradient></defs><?php endif; ?><path fill="<?= $fill >= 1 ? 'currentColor' : ($fill <= 0 ? '#E3E4EC' : 'url(#' . $id . $i . ')') ?>" d="M12 2.6l2.8 6.1 6.6.7-5 4.5 1.4 6.5L12 17.1l-5.8 3.3 1.4-6.5-5-4.5 6.6-.7z"/></svg><?php endfor; ?></span>
