<?php
// The customizer's panel, on the /customizer page only (footer.php calls it
// on every page). Only a container and the data assets/customizer.js builds
// it from: presets, fonts, the saved theme, and for admins the CSRF token for
// POST /theme/save. Its CSS and JS are this plugin's assets, served by Kirby
// from /media/plugins/, so they need no build step.
use Base\ThemeCustomizer;

if ($page->intendedTemplate()->name() !== 'customizer') {
  return;
}
$plugin = ThemeCustomizer::plugin();
$i18n   = ThemeCustomizer::i18n();
$admin  = kirby()->user()?->isAdmin() === true;
$fonts  = fn (array $list) => array_values(array_map(fn ($font) => [
  'slug'     => $font['slug'] ?? null,
  'family'   => $font['family'],
  'category' => $font['category'] ?? 'sans-serif',
  'files'    => array_map(fn ($file) => ['url' => $file['url'], 'style' => $file['style'], 'weight' => $file['weight'], 'format' => $file['format'] ?? 'woff2'], $font['files']),
], $list));

$data = [
  'presets'     => ThemeCustomizer::presets(),
  'defaults'    => ['light' => ThemeCustomizer::defaults('light'), 'dark' => ThemeCustomizer::defaults('dark')],
  'saved'       => ThemeCustomizer::state(),
  'radius'      => ThemeCustomizer::RADIUS,
  'scales'      => ThemeCustomizer::SCALES,
  'stacks'      => ThemeCustomizer::STACKS,
  'fonts'       => ['curated' => $fonts(ThemeCustomizer::curatedFonts()), 'uploaded' => $fonts(ThemeCustomizer::uploadedFonts())],
  'admin'       => $admin,
  'csrf'        => $admin ? csrf() : null,
  'saveUrl'     => url('theme/save'),
  'contrastUrl' => $plugin->asset('contrast.js')->url(),
  'header'      => ThemeCustomizer::HEADER,
  'languages'   => kirby()->multilang() ? kirby()->languages()->codes() : [],
  'i18n'        => $i18n,
];
?>
<?= css($plugin->asset('customizer.css')->url()) ?>
<aside id="customizer" class="tc print:hidden" aria-label="<?= esc($i18n['title'], 'attr') ?>"></aside>
<script type="application/json" id="customizer-data"><?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<?= js($plugin->asset('customizer.js')->url(), ['type' => 'module']) ?>
