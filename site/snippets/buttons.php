<?php
// The buttons themselves, shared by hero.php and blocks/buttons.php. The caller
// provides the wrapper, which sets their alignment. $buttons is a structure
// from fields/buttons.yml.
use Kirby\Uuid\Uuid;

foreach ($buttons as $button):
  // A `page` link is stored as page://uuid; every other kind is already a
  // ready href (https://, mailto:, tel:, #anchor).
  $href = $button->url()->value();
  if (is_string($href) && Uuid::is($href, 'page')) {
    $href = Uuid::for($href)?->model()?->url();
  }
  if (!$href) {
    continue;
  }

  // Theme roles (primary, primary-content, …) or custom hex values, as CSS.
  $btnColor     = $button->color()->toThemeColor() ?? 'var(--color-primary)';
  $btnTextColor = $button->textColor()->toThemeColor() ?? 'var(--color-primary-content)';
?>
  <?php /* Panel-picked colors feed daisyUI's own button variables, so hover/active shades are derived from them automatically. h-auto/min-h-12/max-w-full/shrink: a long label wraps on phones instead of being cut off. */ ?>
  <a href="<?= esc($href, 'attr') ?>"
     style="--btn-color: <?= esc($btnColor, 'attr') ?>; --btn-fg: <?= esc($btnTextColor, 'attr') ?>;"
     class="btn h-auto min-h-12 max-w-full shrink py-3 px-6 text-center type-label [&>svg]:size-4 [&>svg]:fill-current">
    <?php if ($button->icon()->isNotEmpty()): ?>
      <?= svg('/assets/icons/' . $button->icon()) ?>
    <?php endif ?>
    <?= $button->label()->esc() ?>
  </a>
<?php endforeach ?>
