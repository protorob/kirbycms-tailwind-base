<?php
$social = $site->social()->toStructure();
$legalPages = $site->legalPages()->toStructure();
?>

<footer class="border-t border-base-300 mt-auto">
  <div class="max-w-site mx-auto px-4 lg:px-8 py-12 flex flex-col gap-8">

    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-8">
      <div class="text-sm text-base-content/70 space-y-1">
        <?php if ($site->companyName()->isNotEmpty()): ?>
          <p class="font-medium text-base-content"><?= $site->companyName() ?></p>
        <?php endif ?>
        <?php if ($site->companyAddress()->isNotEmpty()): ?>
          <p><?= nl2br(esc($site->companyAddress())) ?></p>
        <?php endif ?>
        <?php if ($site->companyPhone()->isNotEmpty()): ?>
          <p><a href="tel:<?= $site->companyPhone() ?>" class="hover:text-base-content transition-colors"><?= $site->companyPhone() ?></a></p>
        <?php endif ?>
        <?php if ($site->email()->isNotEmpty()): ?>
          <p><a href="mailto:<?= $site->email() ?>" class="hover:text-base-content transition-colors"><?= $site->email() ?></a></p>
        <?php endif ?>
      </div>

      <?php if ($social->isNotEmpty()): ?>
        <div class="flex items-center gap-4">
          <?php foreach ($social as $link): ?>
            <a href="<?= esc($link->url(), 'attr') ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= esc($link->label()) ?>" class="text-base-content/70 hover:text-base-content transition-colors [&>svg]:h-5 [&>svg]:w-5 [&>svg]:fill-current">
              <?php if ($link->icon()->isNotEmpty()): ?>
                <?= svg('/assets/icons/' . $link->icon()) ?>
              <?php endif ?>
            </a>
          <?php endforeach ?>
        </div>
      <?php endif ?>
    </div>

    <div class="pt-8 border-t border-base-300 text-sm text-base-content/70 flex flex-col sm:flex-row items-center justify-between gap-2">
      <span>&copy; <?= date('Y') ?> <?= $site->title() ?></span>

      <?php if ($legalPages->isNotEmpty()): ?>
        <nav class="flex gap-4">
          <?php foreach ($legalPages as $legalPage): ?>
            <?php if ($target = $legalPage->page()->toPage()): ?>
              <a href="<?= $target->url() ?>" class="hover:text-base-content transition-colors"><?= $target->title() ?></a>
            <?php endif ?>
          <?php endforeach ?>
        </nav>
      <?php endif ?>
    </div>

  </div>
</footer>

<?php snippet('site-popup') ?>
<?php /* Theme customizer (removable plugin): the Customize button, and the panel on /customizer. Print nothing once the plugin is removed. */ ?>
<?php snippet('theme-customizer/launcher') ?>
<?php snippet('theme-customizer/panel') ?>
<?php $mainJs = asset('assets/js/main.js') /* ?v=: see the stylesheet in header.php */ ?>
<script type="module" src="<?= $mainJs->url() ?>?v=<?= $mainJs->exists() ? $mainJs->modified() : 0 ?>"></script>
</body>
</html>
