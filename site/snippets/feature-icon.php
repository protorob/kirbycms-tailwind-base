<?php
// One icon from assets/icons/features/ (Lucide line icons, picked with the
// icon field in the Cards block), inline so it takes the text color. $icon is
// the stored filename ("wifi.svg"), $class sizes the badge. Falls back to a
// dot when missing.
$class ??= 'size-10 [&>svg]:size-5';
$svg = $icon ? svg('assets/icons/features/' . basename($icon)) : false;
?>
<span class="flex shrink-0 items-center justify-center rounded-field [&>svg]:stroke-[1.5] <?= $class ?>" aria-hidden="true">
  <?php if ($svg): ?>
    <?= $svg ?>
  <?php else: ?>
    <span class="size-1.5 rounded-full bg-current"></span>
  <?php endif ?>
</span>
