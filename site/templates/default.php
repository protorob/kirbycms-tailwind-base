<?php snippet('header') ?>

<?php
$heroModel = $page->isHomePage() ? $site : ($page->heroToggle()->toBool() ? $page : null);
$children  = $page->displayChildren()->toBool(true) ? $page->children()->listed() : null;
$hasCards  = $children?->isNotEmpty() ?? false;
?>

<main class="flex-1 w-full">

  <?php if ($heroModel): ?>
    <?php snippet('hero', ['model' => $heroModel]) ?>
  <?php endif ?>

  <?php /* Below the hero when there is one, otherwise above the page title. */ ?>
  <?php if ($page->parent()): ?>
    <div class="max-w-site mx-auto px-4 lg:px-8 pt-6 <?= $heroModel ? 'pb-4' : '' ?>">
      <?php snippet('breadcrumbs') ?>
    </div>
  <?php endif ?>

  <?php snippet('page-blocks', [
    'showTitle' => !$heroModel,
    'heroGap'   => $heroModel && !$heroModel->heroFullWidth()->toBool(),
    'hasMore'   => $hasCards,
  ]) ?>

  <?php if ($hasCards): ?>
    <?php snippet('child-cards', ['children' => $children]) ?>
  <?php endif ?>

</main>

<?php snippet('footer') ?>
