<?php

namespace Base;

/**
 * The theme's color roles, as used by content: the theme-color Panel field
 * stores a role name ("primary", "base-200", …) or a custom #rrggbb, and
 * $field->toThemeColor() turns it into CSS. The palette itself lives in
 * src/main.css (daisyUI's "monochrome" theme and the html[data-theme="dark"]
 * block). The optional theme-customizer plugin can override it at runtime.
 */
class Theme
{
	// daisyUI's color roles, the only colors the theme sets.
	public const ROLES = [
		'base-100', 'base-200', 'base-300', 'base-content',
		'primary', 'primary-content',
		'secondary', 'secondary-content',
		'accent', 'accent-content',
		'neutral', 'neutral-content',
	];

	public static function isHex(mixed $value): bool
	{
		return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1;
	}

	/** A stored theme-color value as CSS: a role's variable, a custom hex, or null. */
	public static function color(?string $value): ?string
	{
		$value = trim((string)$value);
		if (in_array($value, self::ROLES, true)) {
			return 'var(--color-' . $value . ')';
		}
		// Custom colors from the Panel's picker.
		if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) === 1) {
			return $value;
		}
		return null;
	}

	/**
	 * The site's palette for 'light' or 'dark', role => CSS color, read from
	 * the built assets/css/main.css (src/ isn't deployed). Plugins can change
	 * it with the 'theme.palette:after' hook (the customizer adds the palette
	 * saved in Site → Design); $hooks = false skips that. Used for the
	 * theme-color field's swatches.
	 */
	public static function palette(string $mode = 'light', bool $hooks = true): array
	{
		static $parsed;
		if ($parsed === null) {
			$parsed = ['light' => [], 'dark' => []];
			$file = kirby()->root('index') . '/assets/css/main.css';
			$css  = is_file($file) ? file_get_contents($file) : '';
			$selectors = [
				'light' => ':where(:root),[data-theme=monochrome]{',
				'dark'  => 'html[data-theme=dark]{',
			];
			foreach ($selectors as $key => $selector) {
				$start = strpos($css, $selector);
				if ($start === false) {
					continue;
				}
				$block = substr($css, $start, strpos($css, '}', $start) - $start);
				foreach (self::ROLES as $role) {
					if (preg_match('/--color-' . preg_quote($role, '/') . ':([^;}]+)/', $block, $match)) {
						$parsed[$key][$role] = trim($match[1]);
					}
				}
			}
		}
		$palette = $parsed[$mode] ?? [];
		return $hooks ? kirby()->apply('theme.palette:after', ['palette' => $palette, 'mode' => $mode], 'palette') : $palette;
	}

	/**
	 * Header options from Site → Header, as attributes for <html>: main.css
	 * styles each variant from them, and the theme customizer previews other
	 * values by changing them (snippets/head.php there, before first paint).
	 */
	public static function headerAttributes(): array
	{
		$site = site();
		$pick = fn (string $field, array $options) => in_array($value = $site->content()->get($field)->value(), $options, true) ? $value : $options[0];
		return [
			'data-header-sticky' => $site->headerSticky()->toBool() ? 'on' : 'off',
			'data-header-width'  => $pick('headerWidth', ['content', 'wide']),
			'data-header-layout' => $pick('headerLayout', ['right', 'center']),
			'data-header-style'  => $pick('headerStyle', ['light', 'dark']),
			'data-lang-display'  => $pick('languageSwitcher', ['labels', 'flags', 'both']),
			'data-dark-switch'   => $site->themeDarkMode()->toBool() ? 'on' : 'off',
		];
	}

	/**
	 * The flag SVG (assets/flags/, flag-icons, MIT) for a language code, or
	 * null when there's none. English and Portuguese use the country picked
	 * in Site → Header.
	 */
	public static function flag(string $code): ?string
	{
		$country = match ($code) {
			'en'    => site()->flagEnglish()->or('gb')->value(),
			'pt'    => site()->flagPortuguese()->or('pt')->value(),
			default => $code,
		};
		$country = preg_replace('/[^a-z]/', '', strtolower((string)$country));
		return $country !== '' && is_file(kirby()->root('index') . '/assets/flags/' . $country . '.svg')
			? url('assets/flags/' . $country . '.svg')
			: null;
	}

	/**
	 * Whether the page may be previewing other header options, so markup that
	 * is normally left out (flags in labels mode, a switched-off light/dark
	 * button) is rendered, hidden. The theme customizer answers through the
	 * 'theme.preview:after' hook; without it, never.
	 */
	public static function previewing(): bool
	{
		static $previewing;
		return $previewing ??= kirby()->apply('theme.preview:after', ['preview' => false], 'preview') === true;
	}
}
