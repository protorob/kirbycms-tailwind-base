<?php
// Site-wide notice bar (Site → Notice & popup), above the header on every
// page. header.php calls it twice: with $part 'head' it prints a tiny inline
// script that hides the bar before the first paint if this visitor already
// closed this version of it (no flash, no layout shift); with 'bar' it prints
// the bar. Closing is handled by src/main.js, which saves
// { v: version, until: timestamp } under "site-dismissed" in Local Storage,
// or Session Storage when "Show again after" is 0. No cookie, but describe it
// in the Cookie Policy (see README's "Notice bar and popup").
// The version is a hash of the text, so editing it shows the bar again.
// With "Visitors can close it" off (noticeClosable) there is no close button,
// no inline script and no data-dismiss, so an earlier dismissal is ignored.
$text = $site->noticeText();
if (!$site->noticeToggle()->toBool() || $text->isEmpty()) {
    return;
}
$version  = substr(md5($text->value()), 0, 10);
$closable = $site->noticeClosable()->toBool(true);
// Theme roles or custom hex values (theme-color field), as inline styles.
// Default: the theme's neutral / neutral-content (classes below).
$background = $site->noticeBackground()->toThemeColor();
$textColor  = $site->noticeTextColor()->toThemeColor();
$style = implode(' ', array_filter([
    $background ? 'background-color: ' . $background . ';' : null,
    $textColor ? 'color: ' . $textColor . ';' : null,
]));
$part ??= 'bar';
?>
<?php if ($part === 'head'): ?>
<?php if ($closable): ?>
<script>try{var v=<?= json_encode($version) ?>,n=Date.now();[localStorage,sessionStorage].forEach(function(s){var d=JSON.parse(s.getItem('site-dismissed')||'{}').notice;if(d&&d.v===v&&(!d.until||d.until>n))document.documentElement.setAttribute('data-notice-closed','')})}catch(e){}</script>
<?php endif ?>
<?php else: ?>
<div id="site-notice" class="site-notice bg-neutral text-neutral-content print:hidden"<?= $style ? ' style="' . esc($style, 'attr') . '"' : '' ?><?php if ($closable): ?> data-dismiss="notice" data-version="<?= esc($version, 'attr') ?>" data-days="<?= (int) $site->noticeDays()->or(30)->value() ?>"<?php endif ?>>
  <div class="max-w-site mx-auto flex items-center gap-3 px-4 py-2 lg:px-8">
    <?php if ($closable): ?>
      <?php /* Same width as the close button, so the text is centered from sm. */ ?>
      <span class="hidden size-9 shrink-0 sm:block" aria-hidden="true"></span>
    <?php endif ?>
    <p class="flex-1 py-1 sm:text-center text-sm leading-snug [&_a]:font-medium [&_a]:text-current [&_a]:underline [&_a]:underline-offset-2"><?= $text->permalinksToUrls() ?></p>
    <?php if ($closable): ?>
    <button type="button" class="btn btn-square btn-ghost size-9 shrink-0 border-0 text-current hover:bg-current/10" data-dismiss-close aria-label="<?= esc(t('notice.close', 'Close notice'), 'attr') ?>">
      <svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15"/></svg>
    </button>
    <?php endif ?>
  </div>
</div>
<?php endif ?>
