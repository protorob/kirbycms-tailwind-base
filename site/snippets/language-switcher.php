<?php
// Language dropdown: desktop header, and the top row of the mobile side panel
// (header.php, smaller via $size). Renders nothing unless multi-language mode
// is on with 2+ languages.
//
// Site → Header → "Language switcher" (<html data-lang-display>, main.css):
//   labels — the current language code in the pill, full names in the list
//   flags  — flags only (names stay for screen readers and as tooltips)
//   both   — flag + code in the pill, flag + full name in the list
// Flags (assets/flags/, flag-icons, MIT) come from Base\Theme::flag(); a
// language without one shows its label. In labels mode they're left out,
// unless the theme customizer may be previewing another mode.
//
// daisyUI dropdown, focus method — no JS: the menu is open while focus is
// inside .dropdown, and closes on outside click or Tab-away. The trigger is
// a focusable div rather than a <button> because Safari doesn't give
// buttons focus on click, which this method depends on.
use Base\Theme;

if ($kirby->languages()->count() < 2) {
  return;
}

$currentLanguage = $kirby->language();
$current = $currentLanguage->code();
$size ??= 'h-11 px-4';
$withFlags = $site->languageSwitcher()->or('labels')->value() !== 'labels' || Theme::previewing();

$flag = fn ($language) => $withFlags && ($url = Theme::flag($language->code()))
  ? '<img src="' . $url . '" alt="" width="20" height="15" loading="lazy" class="lang-flag h-[15px] w-5 shrink-0 rounded-[2px] object-cover ring-1 ring-black/10" data-flag-lang="' . $language->code() . '">'
  : '';
$currentFlag = $flag($currentLanguage);
?>
<div class="dropdown dropdown-end">
  <div tabindex="0" role="button" aria-haspopup="true" class="lang-switch btn <?= $size ?> type-label gap-2 border-0 bg-base-200 hover:bg-base-300 <?= $currentFlag ? 'has-flag' : '' ?>" title="<?= esc($currentLanguage->name(), 'attr') ?>">
    <?= $currentFlag ?>
    <span class="lang-text"><span aria-hidden="true"><?= $current ?></span><span class="sr-only"><?= esc($currentLanguage->name()) ?></span></span>
    <svg width="10" height="6" viewBox="0 0 10 6" fill="none" aria-hidden="true">
      <path d="M1 1l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
  </div>

  <?php /* dropdown-end: the switcher sits at the right edge of the header, so a left-anchored menu could overflow the viewport. */ ?>
  <ul tabindex="-1" class="lang-menu dropdown-content menu z-50 mt-2 w-48 rounded-box border border-base-300 bg-base-100 p-2 text-base shadow-xl">
    <?php foreach ($kirby->languages() as $language): ?>
      <?php $img = $flag($language) ?>
      <li>
        <a
          href="<?= $page->url($language->code()) ?>"
          hreflang="<?= $language->code() ?>"
          lang="<?= $language->code() ?>"
          title="<?= esc($language->name(), 'attr') ?>"
          class="<?= $img ? 'has-flag' : '' ?> <?= $language->code() === $current ? 'font-semibold' : '' ?>"
          <?= $language->code() === $current ? 'aria-current="true"' : '' ?>
        ><?= $img ?><span class="lang-text"><?= esc($language->name()) ?></span></a>
      </li>
    <?php endforeach ?>
  </ul>
</div>
