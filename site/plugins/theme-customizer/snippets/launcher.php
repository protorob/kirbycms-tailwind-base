<?php
// Floating link to the customizer, bottom left on every page except the
// customizer itself: for every visitor when Site → Design → "Customizer for
// visitors" is on, otherwise for logged-in admins only. While a visitor
// previews a theme (<html data-theme-preview>, set by snippets/head.php) it
// says so and offers Reset, which drops the preview and reloads. Its styles
// and script are inline, so the base's CSS and JS know nothing about it.
use Base\ThemeCustomizer;

if ($page->intendedTemplate()->name() === 'customizer' || !ThemeCustomizer::allowed()) {
  return;
}
$i18n = ThemeCustomizer::i18n();
?>
<style>
  .theme-launcher{position:fixed;left:1rem;bottom:1rem;z-index:30;display:flex;align-items:center;gap:.25rem;padding:.25rem;border-radius:999px;background:var(--color-neutral);color:var(--color-neutral-content);box-shadow:0 .5rem 1.5rem rgb(0 0 0/.2);font-size:.875rem}
  .theme-launcher a,.theme-launcher button{display:inline-flex;align-items:center;gap:.5rem;min-height:2.25rem;padding:0 .875rem;border-radius:999px;cursor:pointer}
  .theme-launcher a:hover,.theme-launcher button:hover{background:color-mix(in oklab,currentColor 12%,transparent)}
  .theme-launcher-active,.theme-launcher-reset,[data-theme-preview] .theme-launcher-idle{display:none}
  [data-theme-preview] .theme-launcher-active,[data-theme-preview] .theme-launcher-reset{display:inline-flex}
  .theme-launcher-reset{border-left:1px solid color-mix(in oklab,currentColor 25%,transparent);border-radius:0 999px 999px 0}
  @media print{.theme-launcher{display:none}}
</style>
<div class="theme-launcher">
  <a href="<?= esc(ThemeCustomizer::url(), 'attr') ?>">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 0 18c1 0 1.5-.7 1.5-1.5 0-.4-.2-.8-.4-1.1-.3-.3-.4-.6-.4-1 0-.8.7-1.5 1.5-1.5H16a5 5 0 0 0 5-5C21 6.6 17 3 12 3Z"/><circle cx="7.5" cy="10.5" r="1"/><circle cx="10.5" cy="7" r="1"/><circle cx="15" cy="7.5" r="1"/></svg>
    <span class="theme-launcher-idle"><?= esc($i18n['launcher']) ?></span>
    <span class="theme-launcher-active"><?= esc($i18n['launcherActive']) ?></span>
  </a>
  <button type="button" class="theme-launcher-reset" onclick="try{localStorage.removeItem('site-theme-preview')}catch(e){}location.reload()"><?= esc($i18n['reset']) ?></button>
</div>
