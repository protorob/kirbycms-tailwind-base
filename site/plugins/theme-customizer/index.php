<?php

use Base\ThemeCustomizer;
use Kirby\Cms\App as Kirby;
use Kirby\Cms\Response;
use Kirby\Toolkit\Collection;
use Kirby\Toolkit\Obj;

load(['Base\\ThemeCustomizer' => __DIR__ . '/ThemeCustomizer.php']);

/**
 * Theme customizer: try palettes, fonts, corners and heading styles on the
 * /customizer page, save them in Site → Design, and bake the result into
 * src/main.css when it's final (composer theme:bake). Everything lives in
 * this folder; the base only has one line in site.yml and the snippet calls
 * in header.php/footer.php, which print nothing once the folder is gone.
 * Needs the core theme plugin (site/plugins/theme/). See README.md here.
 */
Kirby::plugin('base/theme-customizer', [
	'blueprints' => [
		'tabs/theme-customizer' => __DIR__ . '/blueprints/design.yml',
		'files/font'            => __DIR__ . '/blueprints/font.yml',
	],

	'templates' => [
		'customizer' => __DIR__ . '/templates/customizer.php',
	],

	'snippets' => [
		'theme-customizer/head'     => __DIR__ . '/snippets/head.php',
		'theme-customizer/launcher' => __DIR__ . '/snippets/launcher.php',
		'theme-customizer/panel'    => __DIR__ . '/snippets/panel.php',
	],

	'siteMethods' => [
		// Options for Site → Design's font selects.
		'themeCuratedFonts'  => fn () => new Collection(array_map(fn ($font) => new Obj($font), ThemeCustomizer::curatedFonts())),
		'themeUploadedFonts' => fn () => new Collection(array_map(fn ($font) => new Obj($font), ThemeCustomizer::uploadedFonts())),
	],

	'hooks' => [
		// The theme-color field's swatches show the saved palette.
		'theme.palette:after' => function (array $palette, string $mode) {
			return [...$palette, ...ThemeCustomizer::state()[$mode === 'dark' ? 'dark' : 'light']];
		},
		// Where the customizer is available, render header markup that its
		// preview may switch on (flags, the light/dark button), hidden by CSS.
		'theme.preview:after' => fn (bool $preview) => $preview || ThemeCustomizer::allowed(),
	],

	'routes' => function (Kirby $kirby) {
		$page = function () {
			if (!ThemeCustomizer::allowed()) {
				return false;
			}
			$page = ThemeCustomizer::page();
			site()->visit($page, kirby()->language()?->code());
			return $page;
		};

		return [
			[
				// The showcase page, a virtual page in every language. 404
				// unless Site → Design → "Customizer for visitors" is on or
				// an admin is logged in.
				'pattern'  => 'customizer',
				'language' => '*',
				'action'   => $page,
			],
			[
				// The customizer's Save button. Admins only, with Kirby's CSRF token.
				'pattern' => 'theme/save',
				'method'  => 'POST',
				'action'  => function () {
					$kirby = kirby();
					if ($kirby->user()?->isAdmin() !== true) {
						return Response::json(['error' => 'Forbidden'], 403);
					}
					$data = $kirby->request()->data();
					if (csrf($data['csrf'] ?? '') !== true) {
						return Response::json(['error' => 'Invalid CSRF token'], 403);
					}
					try {
						$fields = ThemeCustomizer::fieldsFromState(is_array($data['state'] ?? null) ? $data['state'] : []);
					} catch (InvalidArgumentException $e) {
						return Response::json(['error' => $e->getMessage()], 400);
					}
					// Design fields are translate: false, so they live in the
					// default language's content file.
					$kirby->site()->update($fields, $kirby->defaultLanguage()?->code());
					return Response::json(['ok' => true]);
				},
			],
		];
	},
]);
