<?php
// Light/dark switch (Site → Header → "Light/dark switch"). header.php shows it
// in the desktop bar and the mobile side panel. src/main.js flips
// <html data-theme> and remembers the choice; theme/head.php applies it on
// the next page before the first paint. $size: the button's size classes.
// While the theme customizer may be previewing (Theme::previewing()) it's
// rendered even when off; <html data-dark-switch="off"> hides it (main.css).
use Base\Theme;

if (!site()->themeDarkMode()->toBool() && !Theme::previewing()) {
  return;
}
$size ??= 'size-11';
?>
<button type="button" class="theme-toggle btn btn-square <?= $size ?> border-0 bg-base-200 hover:bg-base-300" data-theme-toggle aria-pressed="false" aria-label="<?= esc(t('theme.dark', 'Dark mode'), 'attr') ?>">
  <svg class="theme-toggle-moon size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 14.1A8.5 8.5 0 0 1 9.9 3.5a8.5 8.5 0 1 0 10.6 10.6Z"/></svg>
  <svg class="theme-toggle-sun size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
</button>
