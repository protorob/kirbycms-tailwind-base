<?php
/** @var \Kirby\Cms\Block $block */
// Buttons block (site/blueprints/blocks/buttons.yml). Rendered inside .content;
// .block-buttons in main.css spaces it and centers it inside a centered Section.
$buttons = $block->buttons()->toStructure();
if ($buttons->isEmpty()) {
  return;
}
?>
<div class="block-buttons flex flex-wrap items-center gap-4">
  <?php snippet('buttons', ['buttons' => $buttons]) ?>
</div>
