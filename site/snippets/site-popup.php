<?php
// Site-wide popup (Site → Notice & popup), rendered by footer.php on every
// page. A native <dialog>, opened with showModal() by src/main.js shortly
// after load unless this visitor already closed this version of it (Esc,
// backdrop, close button and focus handling come with the element). Closing
// it, or following its button, saves the dismissal like the notice bar does
// (see notice-bar.php). The version is a hash of the content, so editing it
// shows the popup again. Styled by .site-popup in main.css.
// Any link to #site-popup (or element with data-open-popup) opens it on
// click, dismissed or not; with "Open automatically" off (popupAutoOpen),
// that's the only way it opens (data-auto-open="false").
if (!$site->popupToggle()->toBool()) {
    return;
}
$image = $site->popupImage()->toFile();
$title = $site->popupTitle();
$text  = $site->popupText();
$label = $site->popupButtonLabel();
// toUrl() resolves a picked page (page://uuid) to its URL in the current language.
$href  = $label->isNotEmpty() ? $site->popupButtonUrl()->toUrl() : null;
if (!$image && $title->isEmpty() && $text->isEmpty()) {
    return;
}
$autoOpen = $site->popupAutoOpen()->toBool(true);
// The auto flag is part of the version, so turning it on shows the popup to
// visitors who had closed it after opening it from a link.
$version  = substr(md5(implode('|', [$image?->id(), $title->value(), $text->value(), $label->value(), $href, $autoOpen ? 'auto' : 'link'])), 0, 10);
?>
<dialog id="site-popup" class="site-popup print:hidden" data-dismiss="popup" data-version="<?= esc($version, 'attr') ?>" data-days="<?= (int) $site->popupDays()->or(7)->value() ?>" data-auto-open="<?= $autoOpen ? 'true' : 'false' ?>"
  <?= $title->isNotEmpty() ? 'aria-labelledby="site-popup-title"' : 'aria-label="' . esc(t('popup.label', 'Announcement'), 'attr') . '"' ?>>
  <div class="relative">
    <?php if ($image): ?>
      <img
        src="<?= $image->crop(1200, 800)->url() ?>"
        srcset="<?= $image->srcset([['width' => 640, 'height' => 427, 'crop' => true], ['width' => 1200, 'height' => 800, 'crop' => true]]) ?>"
        sizes="(min-width: 40rem) 36rem, 100vw"
        width="1200" height="800"
        alt="<?= esc($site->popupImageAlt()->value() ?? '', 'attr') ?>"
        class="block aspect-[3/2] w-full object-cover"
        loading="lazy">
    <?php endif ?>

    <?php if ($title->isNotEmpty() || $text->isNotEmpty() || $href): ?>
      <div class="p-6 sm:p-8">
        <?php if ($title->isNotEmpty()): ?>
          <h2 id="site-popup-title" class="type-heading pr-10"><?= $title->esc() ?></h2>
        <?php endif ?>
        <?php if ($text->isNotEmpty()): ?>
          <div class="<?= $title->isNotEmpty() ? 'mt-3' : '' ?> leading-relaxed [&_a]:underline [&_a]:underline-offset-2 [&_ul]:list-disc [&_ul]:pl-5 [&_p+*]:mt-3 [&_ul+*]:mt-3"><?= $text->permalinksToUrls() ?></div>
        <?php endif ?>
        <?php if ($href): ?>
          <a href="<?= esc($href, 'attr') ?>" class="btn btn-primary mt-6 h-auto min-h-12 py-3 px-6 type-label" data-dismiss-close><?= $label->esc() ?></a>
        <?php endif ?>
      </div>
    <?php endif ?>

    <button type="button" class="btn btn-square absolute right-3 top-3 size-10 border-0 bg-base-100 hover:bg-base-200 shadow-sm" data-dismiss-close autofocus aria-label="<?= esc(t('popup.close', 'Close'), 'attr') ?>">
      <svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15"/></svg>
    </button>
  </div>
</dialog>
