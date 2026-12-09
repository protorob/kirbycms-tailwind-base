<?php
// $model is passed explicitly by the caller: $site for the homepage's
// site-wide hero, or $page for a per-page hero (see default.php).
$model ??= $site;

$eyebrow         = $model->eyebrow();
$heroTitle       = $model->heroTitle();
$heroDescription = $model->heroDescription();
$heroButtons     = $model->heroButtons()->toStructure();

if (
  $eyebrow->isEmpty() &&
  $heroTitle->isEmpty() &&
  $heroDescription->isEmpty() &&
  $heroButtons->isEmpty()
) {
  return;
}

$fullWidth       = $model->heroFullWidth()->toBool();

// Full class strings per alignment (Tailwind's scan needs to see them whole).
// Left and right use the same container as the header, so a full width hero
// lines up with the logo and the menu; center is a narrower centered column.
// An empty or unknown value (a hero saved before the field existed) is center.
$alignments = [
  'center' => ['box' => 'max-w-5xl mx-auto px-4 sm:px-12 text-center', 'title' => '', 'text' => 'mx-auto', 'buttons' => 'justify-center'],
  'left'   => ['box' => 'max-w-site mx-auto px-4 lg:px-8 text-left', 'title' => 'max-w-5xl', 'text' => '', 'buttons' => 'justify-start'],
  'right'  => ['box' => 'max-w-site mx-auto px-4 lg:px-8 text-right', 'title' => 'max-w-5xl ml-auto', 'text' => 'ml-auto', 'buttons' => 'justify-end'],
];
$align = $alignments[$model->heroAlign()->or('center')->value()] ?? $alignments['center'];

$backgroundType  = $model->heroBackgroundType()->or('image')->value();
$backgroundImage = $model->heroBackgroundImage()->toFile();
$hasOverlay      = $backgroundType === 'image' && $model->heroImageOverlay()->toBool();

// Colors are theme roles or custom hex values (theme-color field), turned into
// CSS by toThemeColor(): var(--color-neutral), #1d4ed8, or null.
// Dynamic values are escaped once for the 'attr' context, since they all
// land inside an HTML style="..." attribute — the browser HTML-decodes
// the attribute before handing it to the CSS parser.
$heroStyle       = '';
$backgroundColor = $model->heroBackgroundColor()->toThemeColor();
$textColor       = $model->heroTextColor()->toThemeColor();
if ($backgroundType === 'color' && $backgroundColor) {
  $heroStyle = 'background-color: ' . esc($backgroundColor, 'attr') . ';';
} elseif ($backgroundType === 'image' && $backgroundImage) {
  $heroStyle = "background-image: url('" . esc($backgroundImage->url(), 'attr') . "'); background-size: cover; background-position: center;";
}

$textStyle = $textColor ? 'color: ' . esc($textColor, 'attr') . ';' : '';
?>
<section class="<?= $fullWidth ? '' : 'max-w-site mx-auto px-4 lg:px-8 pt-3' ?>">
  <div class="relative overflow-hidden <?= $fullWidth ? '' : 'rounded-box' ?>" style="<?= $heroStyle ?>">
    <?php if ($hasOverlay && $model->heroOverlayColor()->isNotEmpty()): ?>
      <div class="absolute inset-0" style="background-color: <?= esc($model->heroOverlayColor(), 'attr') ?>;"></div>
    <?php endif ?>

    <div class="relative py-10 sm:py-20 <?= $align['box'] ?>" style="<?= $textStyle ?>">
      <?php if ($eyebrow->isNotEmpty()): ?>
        <p class="type-label opacity-70"><?= $eyebrow->esc() ?></p>
      <?php endif ?>

      <?php if ($heroTitle->isNotEmpty()): ?>
        <h1 class="mt-4 type-display <?= $align['title'] ?>"><?= $heroTitle->esc() ?></h1>
      <?php endif ?>

      <?php if ($heroDescription->isNotEmpty()): ?>
        <p class="mt-6 text-lg sm:text-xl opacity-80 max-w-2xl <?= $align['text'] ?> text-pretty [&_a]:underline"><?= $heroDescription->kti() ?></p>
      <?php endif ?>

      <?php if ($heroButtons->isNotEmpty()): ?>
        <div class="mt-8 flex flex-wrap items-center gap-4 <?= $align['buttons'] ?>">
          <?php snippet('buttons', ['buttons' => $heroButtons]) ?>
        </div>
      <?php endif ?>
    </div>
  </div>
</section>
