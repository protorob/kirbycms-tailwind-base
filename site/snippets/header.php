<?php
$navItems = $site->children()->listed();
$logo = $site->logo()->toFile();
// Resized once for both placements: 400px covers the largest display size
// (about 197px wide) on 2x screens.
$logoImage = $logo?->resize(400);
?>
<!DOCTYPE html>
<?php /* data-header-* / data-lang-display / data-dark-switch: Site → Header's layout options, styled in main.css (Base\Theme::headerAttributes()). */ ?>
<html lang="<?= $kirby->language()?->code() ?? 'en' ?>" <?= attr(Base\Theme::headerAttributes()) ?>>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($page->customTitle()->or($page->title())) ?> — <?= esc($site->title()) ?></title>
  <?= $page->meta()->robots() ?>
  <?= $page->meta()->social() ?>
  <?php if ($kirby->multilang()): ?>
    <?php foreach ($kirby->languages() as $language): ?>
      <link rel="alternate" hreflang="<?= JohannSchopplich\Helpers\Util::languageToHreflang($language) ?>" href="<?= $page->url($language->code()) ?>">
    <?php endforeach ?>
    <link rel="alternate" hreflang="x-default" href="<?= $page->url($kirby->defaultLanguage()->code()) ?>">
  <?php endif ?>
  <?php /* ?v= is the build's modification time, so browsers fetch the new file after every build and deploy instead of reusing a cached copy (when the server sends no Cache-Control). */ ?>
  <?php $mainCss = asset('assets/css/main.css') ?>
  <link rel="stylesheet" href="<?= $mainCss->url() ?>?v=<?= $mainCss->exists() ? $mainCss->modified() : 0 ?>">
  <?php /* Light/dark mode before the first paint (site/plugins/theme). */ ?>
  <?php snippet('theme/head') ?>
  <?php /* Theme customizer (removable plugin): saved theme and preview, after main.css so they override it. Prints nothing once the plugin is removed. */ ?>
  <?php snippet('theme-customizer/head') ?>
  <?php snippet('notice-bar', ['part' => 'head']) ?>
</head>
<body class="min-h-screen flex flex-col bg-base-100 font-sans text-base-content antialiased">

<?php /* Site-wide notice bar (Site → Notice & popup), above the header. */ ?>
<?php snippet('notice-bar') ?>

<?php /* Where the header starts in the page: src/main.js compacts a sticky header once this has scrolled past by the header's height. */ ?>
<div id="site-header-start" aria-hidden="true"></div>
<?php /* relative z-40: keeps the desktop dropdowns above <main> (whose fade-in animation creates its own stacking context). Sticky, width and menu position come from <html data-header-*> (main.css, "Header layout"). */ ?>
<header id="site-header" class="relative z-40 border-b border-base-300 bg-base-100">
  <div class="site-header-bar max-w-site mx-auto px-4 lg:px-8 h-18 lg:h-[108px] flex items-center justify-between gap-3">

    <a href="<?= $site->url() ?>" class="flex shrink-0 items-center font-semibold tracking-tight text-xl">
      <?php if ($logo): ?>
        <?php /* 48px on phones, 56px on tablets, 80px in the 108px desktop bar. The negative margin offsets the transparent padding in the file, so the artwork lines up with the page content. */ ?>
        <img src="<?= $logoImage->url() ?>" width="<?= $logoImage->width() ?>" height="<?= $logoImage->height() ?>" alt="<?= esc($site->title()) ?>" class="site-logo -ml-1 h-12 w-auto max-w-none sm:h-14 lg:-ml-1.5 lg:h-20">
      <?php else: ?>
        <?= $site->title() ?>
      <?php endif ?>
    </a>

    <?php /* Desktop nav from lg (1024px): at 16px the full nav needs ~1000px, so tablets get the mobile menu. */ ?>
    <nav class="site-nav hidden lg:flex items-center">
      <?php foreach ($navItems as $item): ?>
        <?php $subItems = $item->navDropdown()->toBool(true) ? $item->children()->listed() : null ?>
        <?php if ($subItems?->isNotEmpty()): ?>
          <?php /* daisyUI dropdown, no JS: opens on hover (dropdown-hover) or when the parent link has keyboard focus (focus-within). The pt-2 wrapper bridges the gap to the panel so hover isn't lost on the way down. One level only. */ ?>
          <div class="dropdown dropdown-hover">
            <a href="<?= $item->url() ?>" class="nav-link <?= $item->isOpen() ? 'font-medium' : '' ?>"><?= $item->title() ?></a>
            <div class="dropdown-content z-50 pt-2">
              <?php /* max-h: a long list of subpages can be taller than a laptop screen. */ ?>
              <ul class="max-h-[calc(100svh-6rem)] w-80 overflow-y-auto rounded-box border border-base-300 bg-base-100 p-3 shadow-xl">
                <?php foreach ($subItems as $sub): ?>
                  <?php
                  // Same fields the Child pages block uses for its cards.
                  $thumb   = $sub->cardImage()->toFile();
                  $excerpt = $sub->pageExcerpt();
                  ?>
                  <li>
                    <a href="<?= $sub->url() ?>" class="flex items-start gap-3 rounded-field p-3 hover:bg-base-200 transition-colors">
                      <?php if ($thumb): ?>
                        <img src="<?= $thumb->crop(96, 96)->url() ?>" alt="" class="size-12 shrink-0 rounded-field object-cover">
                      <?php endif ?>
                      <span class="min-w-0">
                        <span class="block font-medium leading-snug"><?= $sub->title()->esc() ?></span>
                        <?php if ($excerpt->isNotEmpty()): ?>
                          <span class="mt-1 text-sm leading-snug text-base-content/70 line-clamp-2"><?= $excerpt->esc() ?></span>
                        <?php endif ?>
                      </span>
                    </a>
                  </li>
                <?php endforeach ?>
              </ul>
            </div>
          </div>
        <?php else: ?>
          <a href="<?= $item->url() ?>" class="nav-link <?= $item->isOpen() ? 'font-medium' : '' ?>"><?= $item->title() ?></a>
        <?php endif ?>
      <?php endforeach ?>
    </nav>

    <div class="site-actions hidden lg:flex items-center gap-3">
      <?php snippet('cta-button') ?>
      <?php snippet('language-switcher') ?>
      <?php snippet('theme/toggle') ?>
    </div>

    <div class="flex items-center gap-2 lg:hidden">
      <?php /* Below 360px the logo, CTA and menu button don't fit in one row; the side panel still has the CTA. */ ?>
      <div class="max-[359px]:hidden"><?php snippet('cta-button', ['size' => 'h-11 px-3']) ?></div>
      <button id="menu-toggle" class="btn btn-square size-11 border-0 bg-base-200 hover:bg-base-300" aria-label="<?= esc(t('nav.menu', 'Menu'), 'attr') ?>" aria-expanded="false" aria-controls="mobile-menu" aria-haspopup="dialog">
        <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true"><path d="M2 5h16M2 10h16M2 15h16"/></svg>
      </button>
    </div>
  </div>
</header>

<?php /* Mobile / tablet menu (below lg): a side panel sliding in from the right, on a native <dialog> opened with showModal() (Esc, focus handling and an inert page behind for free; opened by #menu-toggle in src/main.js, styled by .mobile-panel in main.css). */ ?>
<?php $panelCta = snippet('cta-button', ['size' => 'h-12 px-5'], true) ?>
<dialog id="mobile-menu" class="mobile-panel lg:hidden" aria-label="<?= esc(t('nav.menu', 'Menu'), 'attr') ?>">
  <div class="flex h-full flex-col">
    <div class="flex h-18 shrink-0 items-center justify-between gap-3 border-b border-base-300 px-6">
      <a href="<?= $site->url() ?>" class="flex shrink-0 items-center font-semibold tracking-tight text-xl">
        <?php if ($logo): ?>
          <img src="<?= $logoImage->url() ?>" width="<?= $logoImage->width() ?>" height="<?= $logoImage->height() ?>" alt="<?= esc($site->title()) ?>" class="-ml-1 h-12 w-auto max-w-none">
        <?php else: ?>
          <?= $site->title() ?>
        <?php endif ?>
      </a>
      <div class="flex items-center gap-2">
        <?php snippet('language-switcher', ['size' => 'h-10 px-4']) ?>
        <?php snippet('theme/toggle', ['size' => 'size-10']) ?>
        <button type="button" class="btn btn-square size-10 border-0 bg-base-200 hover:bg-base-300" data-close-menu aria-label="<?= esc(t('nav.close', 'Close'), 'attr') ?>">
          <svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15"/></svg>
        </button>
      </div>
    </div>

    <?php /* Only this part scrolls; the top row and the CTA stay put. */ ?>
    <nav class="flex-1 overflow-y-auto px-6 pb-6" aria-label="<?= esc(t('nav.menu', 'Menu'), 'attr') ?>">
      <?php /* Large rows with dividers. No hover on touch screens, so children are always listed under their parent. */ ?>
      <ul>
        <?php foreach ($navItems as $item): ?>
          <li class="border-b border-base-300 py-4">
            <a href="<?= $item->url() ?>" class="block text-lg <?= $item->isOpen() ? 'font-medium' : '' ?>"><?= $item->title() ?></a>
            <?php if ($item->navDropdown()->toBool(true) && $item->children()->listed()->isNotEmpty()): ?>
              <ul class="mt-2 flex flex-col">
                <?php foreach ($item->children()->listed() as $sub): ?>
                  <li><a href="<?= $sub->url() ?>" class="block py-1.5 pl-4 <?= $sub->isOpen() ? 'font-medium' : 'text-base-content/70' ?>"><?= $sub->title() ?></a></li>
                <?php endforeach ?>
              </ul>
            <?php endif ?>
          </li>
        <?php endforeach ?>
      </ul>
    </nav>

    <?php if (trim($panelCta) !== ''): ?>
      <div class="shrink-0 border-t border-base-300 p-6 [&>.btn]:w-full">
        <?= $panelCta ?>
      </div>
    <?php endif ?>
  </div>
</dialog>
