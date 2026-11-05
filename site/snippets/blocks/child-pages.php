<?php
/** @var \Kirby\Cms\Block $block */
$parent   = $block->page()->toPage();
$children = $parent?->children()->listed();

if (!$children || $children->isEmpty()) {
  return;
}

// Grid classes and image `sizes` per column count. Full class strings (not
// built from the number) so Tailwind's source scan finds them. 3 and 4
// columns only apply from lg: — at sm/md widths they'd be too cramped, so
// tablets get 2. `sizes` widths follow the max-w-site page container
// (1376px of content at 90rem and up, minus the gap-6 gutters).
$layouts = [
  '2' => ['grid' => 'sm:grid-cols-2',               'sizes' => '(min-width: 90rem) 676px, (min-width: 40rem) 50vw, 100vw'],
  '3' => ['grid' => 'sm:grid-cols-2 lg:grid-cols-3', 'sizes' => '(min-width: 90rem) 443px, (min-width: 64rem) 33vw, (min-width: 40rem) 50vw, 100vw'],
  '4' => ['grid' => 'sm:grid-cols-2 lg:grid-cols-4', 'sizes' => '(min-width: 90rem) 326px, (min-width: 64rem) 25vw, (min-width: 40rem) 50vw, 100vw'],
];
$layout = $layouts[$block->columns()->value()] ?? $layouts['2'];
?>
<?php /* Inside .content, whose rules only target direct children, so these nested links/headings keep their own styles. block-cards: same gap above it as the Cards block. */ ?>
<div class="block-cards grid gap-6 <?= $layout['grid'] ?>">
  <?php foreach ($children as $child): ?>
    <?php snippet('page-card', ['child' => $child, 'sizes' => $layout['sizes']]) ?>
  <?php endforeach ?>
</div>
