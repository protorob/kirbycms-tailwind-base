<?php
// Language dropdown: desktop header, and the top row of the mobile side panel
// (header.php, smaller via $size). Shows the current language code when closed,
// full language names when open. Renders nothing unless multi-language mode
// is on with 2+ languages.
//
// daisyUI dropdown, focus method — no JS: the menu is open while focus is
// inside .dropdown, and closes on outside click or Tab-away. The trigger is
// a focusable div rather than a <button> because Safari doesn't give
// buttons focus on click, which this method depends on.
if ($kirby->languages()->count() < 2) {
  return;
}

$current = $kirby->language()->code();
$size ??= 'h-11 px-4';
?>
<div class="dropdown dropdown-end">
  <div tabindex="0" role="button" aria-haspopup="true" class="btn <?= $size ?> type-label border-0 bg-base-200 hover:bg-base-300">
    <?= $current ?>
    <svg width="10" height="6" viewBox="0 0 10 6" fill="none" aria-hidden="true">
      <path d="M1 1l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
  </div>

  <?php /* dropdown-end: the switcher sits at the right edge of the header, so a left-anchored menu could overflow the viewport. */ ?>
  <ul tabindex="-1" class="dropdown-content menu z-50 mt-2 w-44 rounded-box border border-base-300 bg-base-100 p-2 text-base shadow-xl">
    <?php foreach ($kirby->languages() as $language): ?>
      <li>
        <a
          href="<?= $page->url($language->code()) ?>"
          hreflang="<?= $language->code() ?>"
          lang="<?= $language->code() ?>"
          <?= $language->code() === $current ? 'aria-current="true" class="font-semibold"' : '' ?>
        ><?= esc($language->name()) ?></a>
      </li>
    <?php endforeach ?>
  </ul>
</div>
