<?php
/** @var \Kirby\Cms\Block $block */
// Cards block (site/blueprints/blocks/cards.yml). Rendered inside .content,
// whose rules only touch its direct children, so the cards keep their own
// styles, and text-base-content keeps them readable on any Section background.
$cards = $block->cards()->toStructure();
if ($cards->isEmpty()) {
  return;
}

// Full class strings, not built from the number, so Tailwind's source scan
// finds them. Mobile below 768px, tablet from 768px, desktop from 1024px.
$columns = [
  'mobile'  => ['1' => 'grid-cols-1', '2' => 'grid-cols-2'],
  'tablet'  => ['1' => 'md:grid-cols-1', '2' => 'md:grid-cols-2', '3' => 'md:grid-cols-3', '4' => 'md:grid-cols-4'],
  'desktop' => ['1' => 'lg:grid-cols-1', '2' => 'lg:grid-cols-2', '3' => 'lg:grid-cols-3', '4' => 'lg:grid-cols-4', '5' => 'lg:grid-cols-5', '6' => 'lg:grid-cols-6'],
];
$mobile  = isset($columns['mobile'][$block->columnsMobile()->value()]) ? $block->columnsMobile()->value() : '1';
$tablet  = isset($columns['tablet'][$block->columnsTablet()->value()]) ? $block->columnsTablet()->value() : '2';
$desktop = isset($columns['desktop'][$block->columnsDesktop()->value()]) ? $block->columnsDesktop()->value() : '3';

// 1376px = the max-w-site page container (90rem) minus its lg:px-8 padding.
$sizes = sprintf(
  '(min-width: 90rem) %dpx, (min-width: 64rem) %dvw, (min-width: 48rem) %dvw, %dvw',
  round(1376 / (int)$desktop),
  round(100 / (int)$desktop),
  round(100 / (int)$tablet),
  round(100 / (int)$mobile)
);
?>
<?php /* The wrapper is the direct child of .content: a bare <ul> would get its text list rules (68ch cap, indent, item spacing). */ ?>
<div class="block-cards">
<ul class="grid gap-4 sm:gap-6 <?= $columns['mobile'][$mobile] ?> <?= $columns['tablet'][$tablet] ?> <?= $columns['desktop'][$desktop] ?>">
  <?php foreach ($cards as $card): ?>
    <?php $isPhoto = $card->media()->value() === 'photo'; ?>
    <?php $photo = $isPhoto ? $card->photo()->toFile() : null; ?>
    <li class="flex flex-col overflow-hidden rounded-box border border-base-300 bg-base-100 text-base-content">
      <?php if ($isPhoto): ?>
        <?php /* alt="" on purpose: the card's title sits right below, so the image is decorative. */ ?>
        <?php if ($photo): ?>
          <img
            src="<?= $photo->crop(900, 600)->url() ?>"
            srcset="<?= $photo->crop(600, 400)->url() ?> 600w, <?= $photo->crop(900, 600)->url() ?> 900w, <?= $photo->crop(1400, 933)->url() ?> 1400w"
            sizes="<?= $sizes ?>"
            alt=""
            loading="lazy"
            class="aspect-[3/2] w-full object-cover"
          >
        <?php else: ?>
          <?php snippet('placeholder', ['class' => 'aspect-[3/2] w-full']) ?>
        <?php endif ?>
      <?php endif ?>
      <div class="p-5 sm:p-6">
        <?php if (!$isPhoto && $card->icon()->isNotEmpty()): ?>
          <?php snippet('feature-icon', ['icon' => $card->icon()->value(), 'class' => 'mb-4 size-11 bg-base-200 [&>svg]:size-5']) ?>
        <?php endif ?>
        <h3 class="type-subhead"><?= $card->title()->esc() ?></h3>
        <?php if ($card->text()->isNotEmpty()): ?>
          <div class="mt-2 text-base text-base-content/70 [&_a]:underline [&_a]:underline-offset-2 [&_p+p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:pl-5 [&_ul+p]:mt-3"><?= $card->text() ?></div>
        <?php endif ?>
      </div>
    </li>
  <?php endforeach ?>
</ul>
</div>
