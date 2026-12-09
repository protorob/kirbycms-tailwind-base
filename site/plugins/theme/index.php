<?php

use Base\Theme;
use Kirby\Cms\App as Kirby;
use Kirby\Content\Field;

load(['Base\\Theme' => __DIR__ . '/Theme.php']);

/**
 * Theme core: the theme-color Panel field and $field->toThemeColor(), the
 * light/dark switch (Site → Header → "Light/dark switch"). Stays in every
 * project. The palette, fonts and heading style live in src/main.css; the
 * optional site/plugins/theme-customizer/ edits them. See README's "Theme".
 */
Kirby::plugin('base/theme', [
	'fields' => [
		// A color picker for content (hero, Section, buttons, notice bar) that
		// stores a theme role name ("primary", "base-200", …) so the color
		// follows the palette, or a #rrggbb custom color. Rendered with
		// $field->toThemeColor(). The Vue side is index.js.
		'theme-color' => [
			'props' => [
				'value' => fn ($value = null) => $value,
				// Placeholder text shown when nothing is picked.
				'placeholder' => fn ($placeholder = null) => $placeholder,
			],
			'computed' => [
				// The palette's colors as the site shows them now, for the swatches.
				'swatches' => function () {
					$palette = Theme::palette('light');
					return array_map(fn ($role) => ['role' => $role, 'hex' => $palette[$role] ?? '#cccccc'], Theme::ROLES);
				},
			],
			'validations' => [
				'themeColor' => function ($value) {
					if ($value !== null && $value !== '' && Theme::color($value) === null) {
						throw new InvalidArgumentException('Pick a theme color or a #rrggbb color');
					}
				},
			],
		],
	],

	'fieldMethods' => [
		/** CSS color for a theme-color field: var(--color-role), a hex, or null. */
		'toThemeColor' => fn (Field $field): ?string => Theme::color($field->value()),
	],

	'snippets' => [
		'theme/head'   => __DIR__ . '/snippets/head.php',
		'theme/toggle' => __DIR__ . '/snippets/toggle.php',
	],
]);
