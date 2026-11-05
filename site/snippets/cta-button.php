<?php
// Header CTA (Site → Header): 44px tall, uppercase mono
// label (type-label). language-switcher.php and the mobile menu toggle use
// the same h-11 height so they line up.
$ctaLabel = $site->ctaLabel();
$ctaUrl = $site->ctaUrl();
$ctaIcon = $site->ctaIcon();
// Size classes, overridable per placement (the side panel uses a taller one).
$size ??= 'h-11 px-5';

if ($ctaLabel->isNotEmpty() && $ctaUrl->isNotEmpty()):
?>
  <a href="<?= esc($ctaUrl, 'attr') ?>" class="btn btn-primary <?= $size ?> type-label whitespace-nowrap [&>svg]:size-4 [&>svg]:fill-current">
    <?php if ($ctaIcon->isNotEmpty()): ?>
      <?= svg('/assets/icons/' . $ctaIcon) ?>
    <?php endif ?>
    <?= esc($ctaLabel) ?>
  </a>
<?php endif ?>
