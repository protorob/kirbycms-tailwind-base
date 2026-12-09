<?php
/** @var \Kirby\Cms\Block $block */
// Section block (site/blueprints/blocks/section.yml): nested blocks on their
// own background. $fullWidth is only passed by toBlockGroups() (see
// page-blocks.php), which renders full width sections outside the page
// container. Anywhere else (a plain toBlocksHtml()) a section
// renders as a box, since it can't break out of its parent.
$fullWidth ??= false;

$inner = $block->inner()->toBlocks()->toHtml();
if (trim($inner) === '') {
  return;
}

$type  = $block->backgroundType()->or('color')->value();
$video = $type === 'video' ? $block->backgroundVideo()->toFile() : null;
$image = match ($type) {
  'video' => $block->videoPoster()->toFile(),
  'image' => $block->backgroundImage()->toFile(),
  default => null,
};
$imageUrl = $image?->resize(1920)->url();

// Theme roles or custom hex values (theme-color field), as CSS. Dynamic values
// land inside a style="..." attribute, so they're escaped once for the 'attr'
// context (same as hero.php).
$backgroundColor = $block->backgroundColor()->toThemeColor();
$textColor       = $block->textColor()->toThemeColor();
$style = '';
if ($type === 'color' && $backgroundColor) {
  $style .= 'background-color: ' . esc($backgroundColor, 'attr') . ';';
} elseif ($imageUrl) {
  $style .= "background-image: url('" . esc($imageUrl, 'attr') . "'); background-size: cover; background-position: center;";
}
if ($textColor) {
  $style .= 'color: ' . esc($textColor, 'attr') . ';';
}

$hasOverlay = $type !== 'color' && $block->overlay()->toBool() && $block->overlayColor()->isNotEmpty();

$classes = ['relative', 'overflow-hidden'];
if ($textColor) {
  $classes[] = 'section-custom-color';
}
if ($block->textAlign()->value() === 'center') {
  $classes[] = 'section-centered';
}
if ($block->textAlign()->value() === 'split') {
  $classes[] = 'section-split';
}
if ($fullWidth) {
  $classes[] = 'py-16 sm:py-24';
} else {
  $classes[] = 'rounded-box p-6 sm:p-10';
  // A quiet surface when nothing is picked, so a box always reads as a box.
  if ($type === 'color' && !$backgroundColor) {
    $classes[] = 'bg-base-200';
  }
}
?>
<section class="<?= implode(' ', $classes) ?>" style="<?= $style ?>">
  <?php if ($video): ?>
    <video
      class="section-video absolute inset-0 size-full object-cover"
      autoplay muted loop playsinline preload="metadata"
      <?= $imageUrl ? 'poster="' . esc($imageUrl, 'attr') . '"' : '' ?>
      aria-hidden="true"
    >
      <source src="<?= esc($video->url(), 'attr') ?>" type="<?= esc($video->mime(), 'attr') ?>">
    </video>
  <?php endif ?>

  <?php if ($hasOverlay): ?>
    <div class="absolute inset-0" style="background-color: <?= esc($block->overlayColor(), 'attr') ?>;"></div>
  <?php endif ?>

  <div class="relative <?= $fullWidth ? 'max-w-site mx-auto px-4 lg:px-8' : '' ?>">
    <div class="content"><?= $inner ?></div>
  </div>
</section>
