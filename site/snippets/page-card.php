<?php
// One card for a page: image, title and excerpt, the whole card a single link
// (no nested links; `group` drives the image hover zoom). Used by child-cards.php
// and the Child pages block. $child is the page, $sizes the image `sizes` value.
//
// Image priority: the page's own cardImage, else its hero background image, else
// a placeholder. The hero image only counts while the hero is actually shown
// (toggle on + "Image" background type): otherwise its fields are hidden in the
// Panel, so a leftover image would be invisible to editors.
$image = $child->cardImage()->toFile();
if (!$image && $child->heroToggle()->toBool() && $child->heroBackgroundType()->or('image')->value() === 'image') {
  $image = $child->heroBackgroundImage()->toFile();
}
$excerpt = $child->pageExcerpt();
?>
<?php /* text-base-content keeps the card readable inside a Section with a picked text color. */ ?>
<a href="<?= $child->url() ?>" class="group card card-border border-base-300 bg-base-100 text-base-content overflow-hidden hover:border-base-content/40 transition-colors">
  <?php /* aspect-[3/2] = 6/4, matching the cardImage field's Panel preview ratio */ ?>
  <figure class="aspect-[3/2]">
    <?php if ($image): ?>
      <?php // alt="" on purpose: the card's title is the link text, so the image is decorative ?>
      <img
        src="<?= $image->crop(900, 600)->url() ?>"
        srcset="<?= $image->crop(600, 400)->url() ?> 600w, <?= $image->crop(900, 600)->url() ?> 900w, <?= $image->crop(1400, 933)->url() ?> 1400w"
        sizes="<?= $sizes ?>"
        alt=""
        loading="lazy"
        class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105"
      >
    <?php else: ?>
      <?php /* aria-hidden: "Image placeholder" shouldn't become part of the link's name. */ ?>
      <div class="size-full" aria-hidden="true"><?php snippet('placeholder', ['class' => 'size-full']) ?></div>
    <?php endif ?>
  </figure>
  <div class="card-body">
    <h2 class="card-title"><?= $child->title()->esc() ?></h2>
    <?php if ($excerpt->isNotEmpty()): ?>
      <p class="text-sm text-base-content/70"><?= $excerpt->esc() ?></p>
    <?php endif ?>
  </div>
</a>
