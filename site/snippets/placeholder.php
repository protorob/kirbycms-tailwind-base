<?php
// Stand-in for an image that hasn't been picked yet (Cards block, page cards). The caller
// sets size/aspect via $class (e.g. 'aspect-[4/3]').
$class ??= 'aspect-[4/3]';
$label ??= null;
?>
<div class="<?= $class ?> flex flex-col items-center justify-center gap-2 bg-base-300/60 text-base-content/35" role="img" aria-label="<?= esc($label ?? t('placeholder.image', 'Image placeholder'), 'attr') ?>">
  <svg class="size-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <rect x="3" y="4" width="18" height="16" rx="1.5"/>
    <circle cx="9" cy="10" r="1.75"/>
    <path d="m21 16-5.5-5.5L5 20"/>
  </svg>
  <?php if ($label): ?>
    <span class="type-meta px-4 text-center"><?= esc($label) ?></span>
  <?php endif ?>
</div>
