<?php
// In <head> (header.php). With the light/dark switch on (Site → Header), sets
// <html data-theme> from the visitor's choice ("theme-mode" in Local Storage,
// described in the placeholder Cookie Policy) or their system setting, before
// the first paint, so dark pages don't flash white. src/main.js handles the
// button. The dark palette is html[data-theme="dark"] in src/main.css.
if (!site()->themeDarkMode()->toBool()) {
  return;
}
?>
<script>(function(){var d=document.documentElement,m;d.setAttribute('data-dark-mode','');try{m=localStorage.getItem('theme-mode')}catch(e){}if(m!=='light'&&m!=='dark')m=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';d.setAttribute('data-theme',m)})()</script>
