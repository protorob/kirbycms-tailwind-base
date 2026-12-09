<?php
// In <head>, right after main.css (header.php). Prints:
// 1. the saved theme (Site → Design) as CSS custom properties, plus
//    @font-face rules / Bunny Fonts links for its fonts. Nothing when the tab
//    is empty (or after composer theme:bake, which moved it into main.css);
// 2. where the customizer is available, a script that applies a visitor's
//    preview (the "site-theme-preview" entry the customizer writes, described
//    in the placeholder Cookie Policy) before the first paint: colors, fonts
//    and the header options.
use Base\ThemeCustomizer;

$theme = ThemeCustomizer::css(ThemeCustomizer::state());
?>
<?php if ($theme['links']): ?>
  <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
<?php endif ?>
<?php foreach ($theme['links'] as $link): ?>
  <link rel="stylesheet" href="<?= esc($link, 'attr') ?>">
<?php endforeach ?>
<?php if ($theme['css'] !== ''): ?>
  <style id="theme"><?= $theme['css'] ?></style>
<?php endif ?>
<?php if (ThemeCustomizer::allowed()): ?>
  <?php /* Readable version: the preview is { v: 1, css, links, attrs, flags, state }. css → <style id="theme-preview">; links → Bunny Fonts stylesheets; attrs → the header options on <html> (only known names and values); flags → the English/Portuguese flag picked, swapped in once the page is parsed. */ ?>
  <script>(function(){try{var p=JSON.parse(localStorage.getItem('site-theme-preview')||'null');if(!p||p.v!==1||typeof p.css!=='string')return;var d=document.documentElement,ok={'data-header-sticky':['on','off'],'data-header-width':['content','wide'],'data-header-layout':['right','center'],'data-header-style':['light','dark'],'data-lang-display':['labels','flags','both'],'data-dark-switch':['on','off']};(p.links||[]).forEach(function(h){if(h.indexOf('https://fonts.bunny.net/')!==0)return;var l=document.createElement('link');l.rel='stylesheet';l.href=h;document.head.appendChild(l)});var s=document.createElement('style');s.id='theme-preview';s.textContent=p.css;document.head.appendChild(s);Object.keys(p.attrs||{}).forEach(function(k){if(ok[k]&&ok[k].indexOf(p.attrs[k])>-1)d.setAttribute(k,p.attrs[k])});var f=p.flags||{};document.addEventListener('DOMContentLoaded',function(){document.querySelectorAll('img[data-flag-lang]').forEach(function(i){var c=f[i.getAttribute('data-flag-lang')];if(c&&/^[a-z]{2}$/.test(c))i.src=i.src.replace(/[a-z]{2}\.svg$/,c+'.svg')})});d.setAttribute('data-theme-preview','')}catch(e){}})()</script>
<?php endif ?>
