<?php
// The automatic grid of a page's listed children, after its content (templates
// call it when `displayChildren` is on). $children is never empty here: the
// templates tell page-blocks.php about it via `hasMore`, for the spacing.
// `sizes` follows the max-w-site container: 1376px at 90rem and up, minus gap-6.
?>
<div class="max-w-site mx-auto px-4 lg:px-8 py-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
  <?php foreach ($children as $child): ?>
    <?php snippet('page-card', ['child' => $child, 'sizes' => '(min-width: 90rem) 443px, (min-width: 64rem) 33vw, (min-width: 40rem) 50vw, 100vw']) ?>
  <?php endforeach ?>
</div>
