<?php
// The content area of a page: the page title (when $showTitle) and its blocks,
// split by toBlockGroups() so runs of ordinary blocks sit in the page container
// and full width Section blocks between containers, where their background can
// reach the screen edges.
//
//   $showTitle  render the <h1> (off when a hero already provides it)
//   $heroGap    a contained hero sits above: its rounded corners need a gap
//               before a full width section
//   $hasMore    the template renders more after this in its own py-10 container
//               (the automatic child cards), so the last container drops its
//               bottom padding and no empty container is needed
$showTitle ??= false;
$heroGap   ??= false;
$hasMore   ??= false;

$groups = $page->text()->toBlockGroups();

// The title (and the page's vertical rhythm when it has no blocks at all) lives
// in a container, so it needs one even if a full width section comes first.
if (($groups[0]['fullWidth'] ?? true) && ($showTitle || ($groups === [] && !$hasMore))) {
  array_unshift($groups, ['fullWidth' => false, 'html' => '']);
}
?>
<?php if ($heroGap && ($groups[0]['fullWidth'] ?? false)): ?>
  <div class="h-3"></div>
<?php endif ?>

<?php foreach ($groups as $index => $group): ?>
  <?php if ($group['fullWidth']): ?>
    <?= $group['html'] ?>
  <?php else: ?>
    <div class="max-w-site mx-auto px-4 lg:px-8 pt-10 <?= isset($groups[$index + 1]) ? 'pb-18' : ($hasMore ? 'pb-0' : 'pb-10') ?>">
      <?php if ($index === 0 && $showTitle): ?>
        <h1 class="type-title"><?= $page->title() ?></h1>
      <?php endif ?>

      <?php if ($group['html'] !== ''): ?>
        <?php /* mt-8 only below the title or hero: after a full width section, the container's own padding is enough. */ ?>
        <div class="<?= $index === 0 ? 'mt-8' : '' ?> content">
          <?= $group['html'] ?>
        </div>
      <?php endif ?>
    </div>
  <?php endif ?>
<?php endforeach ?>
