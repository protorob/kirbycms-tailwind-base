<?php

namespace Base;

use Kirby\Cms\File;
use Kirby\Cms\Page;
use Kirby\Cms\Site;
use Kirby\Data\Data;
use Kirby\Data\Json;

/**
 * Theme customizer: palette, fonts, corner radius and heading style, saved in
 * Site → Design and printed after main.css by snippets/head.php, plus the
 * /customizer showcase page. Removable: composer theme:bake writes the saved
 * theme into src/main.css, and with --remove deletes this plugin. See the
 * README's "Theme customizer" and this folder's README.md.
 */
class ThemeCustomizer
{
	public const RADIUS = [
		'sharp' => ['selector' => '0rem', 'field' => '0rem', 'box' => '0rem'],
		'soft'  => ['selector' => '0.25rem', 'field' => '0.25rem', 'box' => '0.25rem'],
		'round' => ['selector' => '1rem', 'field' => '0.5rem', 'box' => '1rem'],
	];

	// --heading-weight, --heading-tracking (display sizes; smaller headings use
	// half of it) and --heading-scale (multiplies every heading size).
	public const SCALES = [
		'default'   => ['weight' => '600', 'tracking' => '-0.05em', 'scale' => '1'],
		'classic'   => ['weight' => '700', 'tracking' => '-0.02em', 'scale' => '0.9'],
		'editorial' => ['weight' => '400', 'tracking' => '-0.015em', 'scale' => '1.1'],
		'compact'   => ['weight' => '600', 'tracking' => '-0.03em', 'scale' => '0.82'],
	];

	public const STACKS = [
		'sans-serif' => 'ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji"',
		'serif'      => 'ui-serif, Georgia, Cambria, "Times New Roman", serif',
	];

	public const FONT_EXTENSIONS = ['woff2', 'woff', 'ttf', 'otf'];

	// Header options (Site → Header, core theme plugin): allowed values, the
	// first one is the default.
	public const HEADER = [
		'width'  => ['content', 'wide'],
		'layout' => ['right', 'center'],
		'style'  => ['light', 'dark'],
		'lang'   => ['labels', 'flags', 'both'],
		'flagEn' => ['gb', 'us'],
		'flagPt' => ['pt', 'br'],
	];

	public static function plugin(): \Kirby\Plugin\Plugin
	{
		return kirby()->plugin('base/theme-customizer');
	}

	public static function presets(): array
	{
		static $presets;
		return $presets ??= Json::read(__DIR__ . '/palettes.json');
	}

	public static function preset(string $mode, string $id): ?array
	{
		foreach (self::presets()[$mode] ?? [] as $preset) {
			if ($preset['id'] === $id) {
				return $preset;
			}
		}
		return null;
	}

	/** A CSS color as #rrggbb, or null when it isn't a hex color. */
	public static function hex(?string $value): ?string
	{
		$value = strtolower(trim((string)$value));
		if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $m)) {
			return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
		}
		return Theme::isHex($value) ? $value : null;
	}

	/**
	 * The palette in src/main.css (as built), as #rrggbb: what the site looks
	 * like with nothing saved. A role main.css doesn't give as hex falls back
	 * to the Monochrome preset.
	 */
	public static function defaults(string $mode): array
	{
		$preset = self::preset($mode, $mode === 'dark' ? 'monochrome-dark' : 'monochrome')['colors'] ?? [];
		$css    = Theme::palette($mode, false);
		$out    = [];
		foreach (Theme::ROLES as $role) {
			$out[$role] = self::hex($css[$role] ?? null) ?? $preset[$role] ?? '#888888';
		}
		return $out;
	}

	/** The self-hosted fonts in assets/fonts/ (see fonts.json there), served from the plugin. */
	public static function curatedFonts(): array
	{
		static $fonts;
		if ($fonts !== null) {
			return $fonts;
		}
		$fonts = [];
		$root  = __DIR__ . '/assets/fonts';
		foreach (is_file($root . '/fonts.json') ? Json::read($root . '/fonts.json') : [] as $font) {
			$files = [];
			foreach (['normal', 'italic'] as $style) {
				$path = 'fonts/' . $font['slug'] . '/' . $font['slug'] . '-' . $style . '.woff2';
				if ($asset = self::plugin()->asset($path)) {
					$files[] = ['url' => $asset->url(), 'root' => $root . '/' . substr($path, 6), 'style' => $style, 'weight' => implode(' ', $font['weight']), 'format' => 'woff2'];
				}
			}
			$fonts[$font['slug']] = $font + ['files' => $files];
		}
		return $fonts;
	}

	/** Font files uploaded to the Site (file blueprint files/font), grouped by family. */
	public static function uploadedFonts(): array
	{
		$families = [];
		foreach (site()->files()->filter(fn (File $file) => in_array(strtolower($file->extension()), self::FONT_EXTENSIONS, true)) as $file) {
			$name   = $file->name();
			$family = trim($file->content()->get('family')->value() ?? '') ?: self::familyFromFilename($name);
			$style  = $file->content()->get('fontStyle')->value() ?: (preg_match('/italic|oblique/i', $name) ? 'italic' : 'normal');
			$weight = trim($file->content()->get('fontWeight')->value() ?? '') ?: self::weightFromFilename($name);
			$families[$family]['family']   = $family;
			$families[$family]['category'] = $file->content()->get('category')->value() ?: ($families[$family]['category'] ?? 'sans-serif');
			$families[$family]['files'][]  = ['url' => $file->url(), 'root' => $file->root(), 'style' => $style, 'weight' => $weight, 'format' => self::format($file->extension())];
		}
		ksort($families);
		return $families;
	}

	protected static function familyFromFilename(string $name): string
	{
		$name = preg_replace('/[-_ ]?(variablefont|variable|vf|thin|extralight|ultralight|light|regular|book|normal|medium|semibold|demibold|bold|extrabold|ultrabold|black|heavy|italic|oblique|wght|\[.*?\])+$/i', '', $name);
		$name = preg_replace('/[-_]+/', ' ', $name);
		return ucwords(trim($name)) ?: 'Custom font';
	}

	protected static function weightFromFilename(string $name): string
	{
		if (preg_match('/variable|vf|\[wght/i', $name)) {
			return '100 900';
		}
		$map = ['extralight|ultralight' => 200, 'thin|hairline' => 100, 'semibold|demibold' => 600, 'extrabold|ultrabold' => 800,
			'black|heavy' => 900, 'medium' => 500, 'bold' => 700, 'light' => 300];
		foreach ($map as $pattern => $weight) {
			if (preg_match('/' . $pattern . '/i', $name)) {
				return (string)$weight;
			}
		}
		return '400';
	}

	public static function format(string $extension): string
	{
		return ['woff2' => 'woff2', 'woff' => 'woff', 'ttf' => 'truetype', 'otf' => 'opentype'][strtolower($extension)] ?? 'woff2';
	}

	/** Site → Design as one array, the same shape the customizer sends to /theme/save. */
	public static function state(?Site $site = null): array
	{
		$site ??= site();
		$palette = function (string $field) use ($site): array {
			$colors = [];
			foreach ($site->content()->get($field)->yaml() as $key => $value) {
				$role = str_replace('_', '-', strtolower((string)$key));
				if (in_array($role, Theme::ROLES, true) && Theme::isHex($value)) {
					$colors[$role] = strtolower($value);
				}
			}
			return $colors;
		};
		$font = function (string $prefix, string $default) use ($site): array {
			$source = $site->content()->get($prefix . 'Source')->or($default)->value();
			$value  = match ($source) {
				'curated' => $site->content()->get($prefix . 'Font')->value(),
				'bunny'   => $site->content()->get($prefix . 'Bunny')->value(),
				'upload'  => $site->content()->get($prefix . 'Upload')->value(),
				default   => '',
			};
			return ['source' => $source, 'value' => (string)$value];
		};

		return [
			'customizer' => $site->themeCustomizer()->toBool(),
			'darkMode'   => $site->themeDarkMode()->toBool(),
			'light'      => $palette('themeLight'),
			'dark'       => $palette('themeDark'),
			'heading'    => $font('themeHeading', 'body'),
			'body'       => $font('themeBody', 'system'),
			'radius'     => $site->themeRadius()->or('soft')->value(),
			'scale'      => $site->themeScale()->or('default')->value(),
			'header'     => self::headerState($site),
		];
	}

	/** Site → Header's layout options (they belong to the core theme plugin). */
	public static function headerState(Site $site): array
	{
		$pick = fn (string $field, string $key) => in_array($value = $site->content()->get($field)->value(), self::HEADER[$key], true) ? $value : self::HEADER[$key][0];
		return [
			'sticky' => $site->headerSticky()->toBool(),
			'width'  => $pick('headerWidth', 'width'),
			'layout' => $pick('headerLayout', 'layout'),
			'style'  => $pick('headerStyle', 'style'),
			'lang'   => $pick('languageSwitcher', 'lang'),
			'flagEn' => $pick('flagEnglish', 'flagEn'),
			'flagPt' => $pick('flagPortuguese', 'flagPt'),
		];
	}

	/** Interface text in the current language (i18n/<code>.php), falling back to English. */
	public static function i18n(): array
	{
		static $i18n = [];
		$code = kirby()->language()?->code() ?? 'en';
		if (!isset($i18n[$code])) {
			$i18n[$code] = require __DIR__ . '/i18n/en.php';
			if ($code !== 'en' && is_file($file = __DIR__ . '/i18n/' . $code . '.php')) {
				$i18n[$code] = array_merge($i18n[$code], require $file);
			}
		}
		return $i18n[$code];
	}

	/** Whether this request may see the customizer page and its launcher. */
	public static function allowed(): bool
	{
		return site()->themeCustomizer()->toBool() || kirby()->user()?->isAdmin() === true;
	}

	/** The customizer page's URL in the current language. */
	public static function url(): string
	{
		$language = kirby()->language();
		return $language ? rtrim($language->url(), '/') . '/customizer' : url('customizer');
	}

	/**
	 * CSS and stylesheet links for a theme state. Saved values only: whatever
	 * is missing keeps main.css's value, so an empty Design tab prints nothing.
	 *
	 * @return array{css: string, links: string[]}
	 */
	public static function css(array $state): array
	{
		$parts = self::parts($state);
		$css   = implode('', $parts['faces']);
		if ($parts['root']) {
			$css .= ':root{' . implode(';', array_map(fn ($k, $v) => $k . ':' . $v, array_keys($parts['root']), $parts['root'])) . '}';
		}
		if ($parts['dark']) {
			$css .= 'html[data-theme="dark"]{' . implode(';', array_map(fn ($k, $v) => $k . ':' . $v, array_keys($parts['dark']), $parts['dark'])) . '}';
		}
		return ['css' => $css, 'links' => $parts['links']];
	}

	/**
	 * A theme state split up: light and other :root variables, dark colors,
	 * @font-face rules, stylesheet links and the font files used. Shared by
	 * css() and the bake command.
	 */
	public static function parts(array $state): array
	{
		$root  = [];
		$dark  = [];
		$faces = [];
		$links = [];
		$fonts = [];

		foreach ($state['light'] ?? [] as $role => $hex) {
			$root['--color-' . $role] = $hex;
		}
		if (isset(self::RADIUS[$state['radius'] ?? '']) && $state['radius'] !== 'soft') {
			foreach (self::RADIUS[$state['radius']] as $name => $value) {
				$root['--radius-' . $name] = $value;
			}
		}
		if (isset(self::SCALES[$state['scale'] ?? '']) && $state['scale'] !== 'default') {
			foreach (self::SCALES[$state['scale']] as $name => $value) {
				$root['--heading-' . $name] = $value;
			}
		}
		foreach (['body' => '--font-sans', 'heading' => '--font-heading'] as $key => $variable) {
			// A system body font is main.css's default already.
			$font = ($key === 'body' && ($state['body']['source'] ?? 'system') === 'system') ? null : self::font($state[$key] ?? []);
			if ($font === null) {
				continue;
			}
			$root[$variable] = $font['stack'];
			$faces = [...$faces, ...$font['faces']];
			$links = [...$links, ...$font['links']];
			if (!empty($font['font'])) {
				$fonts[$key] = $font['font'];
			}
		}
		foreach ($state['dark'] ?? [] as $role => $hex) {
			$dark['--color-' . $role] = $hex;
		}

		return [
			'root'  => $root,
			'dark'  => $dark,
			'faces' => array_values(array_unique($faces)),
			'links' => array_values(array_unique($links)),
			'fonts' => $fonts,
		];
	}

	/** @return array{stack: string, faces: string[], links: string[], font: array}|null */
	public static function font(array $font): ?array
	{
		$value = trim($font['value'] ?? '');
		switch ($font['source'] ?? '') {
			case 'system':
				return ['stack' => self::STACKS['sans-serif'], 'faces' => [], 'links' => [], 'font' => []];
			case 'curated':
				$curated = self::curatedFonts()[$value] ?? null;
				if (!$curated) {
					return null;
				}
				return [
					'stack' => self::quote($curated['family']) . ', ' . self::STACKS[$curated['category']],
					'faces' => array_map(fn ($file) => self::face($curated['family'], $file), $curated['files']),
					'links' => [],
					'font'  => ['source' => 'curated', 'family' => $curated['family'], 'slug' => $curated['slug'], 'files' => $curated['files'], 'category' => $curated['category']],
				];
			case 'bunny':
				if (!self::isFamilyName($value)) {
					return null;
				}
				return [
					'stack' => self::quote($value) . ', ' . self::STACKS['sans-serif'],
					'faces' => [],
					'links' => [self::bunnyUrl($value)],
					'font'  => ['source' => 'bunny', 'family' => $value, 'slug' => self::slug($value), 'category' => 'sans-serif'],
				];
			case 'upload':
				$uploaded = self::uploadedFonts()[$value] ?? null;
				if (!$uploaded) {
					return null;
				}
				return [
					'stack' => self::quote($uploaded['family']) . ', ' . (self::STACKS[$uploaded['category']] ?? self::STACKS['sans-serif']),
					'faces' => array_map(fn ($file) => self::face($uploaded['family'], $file), $uploaded['files']),
					'links' => [],
					'font'  => ['source' => 'upload', 'family' => $uploaded['family'], 'slug' => self::slug($uploaded['family']), 'files' => $uploaded['files'], 'category' => $uploaded['category']],
				];
		}
		return null;
	}

	public static function bunnyUrl(string $family): string
	{
		return 'https://fonts.bunny.net/css?family=' . self::slug($family) . ':300,400,500,600,700,800,400i,700i&display=swap';
	}

	public static function slug(string $family): string
	{
		return trim(strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $family)), '-');
	}

	public static function isFamilyName(string $value): bool
	{
		return preg_match('/^[A-Za-z0-9][A-Za-z0-9 ]{0,60}$/', $value) === 1;
	}

	public static function quote(string $family): string
	{
		return '"' . str_replace(['"', '\\', '<'], '', $family) . '"';
	}

	public static function face(string $family, array $file): string
	{
		$weight = preg_match('/^\d{3}( \d{3})?$/', $file['weight']) ? $file['weight'] : '400';
		$style  = $file['style'] === 'italic' ? 'italic' : 'normal';
		$range  = isset($file['range']) ? ';unicode-range:' . $file['range'] : '';
		return '@font-face{font-family:' . self::quote($family) . ';font-style:' . $style . ';font-weight:' . $weight
			. ';font-display:swap;src:url("' . str_replace(['"', '<'], '', $file['url']) . '") format("' . ($file['format'] ?? 'woff2') . '")' . $range . '}';
	}

	/**
	 * Validates a state posted by the customizer and turns it into Site field
	 * values. Throws on anything that isn't a known option or a #rrggbb color.
	 */
	public static function fieldsFromState(array $state): array
	{
		$palette = function (mixed $colors): array {
			$out = [];
			foreach (is_array($colors) ? $colors : [] as $role => $hex) {
				if (!in_array($role, Theme::ROLES, true) || !Theme::isHex($hex)) {
					throw new \InvalidArgumentException('Invalid color for ' . $role);
				}
				$out[str_replace('-', '_', $role)] = strtolower($hex);
			}
			return $out;
		};
		$font = function (string $key, array $sources) use ($state): array {
			$source = $state[$key]['source'] ?? $sources[0];
			$value  = trim((string)($state[$key]['value'] ?? ''));
			if (!in_array($source, $sources, true)) {
				throw new \InvalidArgumentException('Invalid font source');
			}
			$valid = match ($source) {
				'curated' => isset(self::curatedFonts()[$value]),
				'bunny'   => self::isFamilyName($value),
				'upload'  => isset(self::uploadedFonts()[$value]),
				default   => true,
			};
			if (!$valid) {
				throw new \InvalidArgumentException('Invalid font');
			}
			$prefix = 'theme' . ucfirst($key);
			return [
				$prefix . 'Source' => $source,
				$prefix . 'Font'   => $source === 'curated' ? $value : '',
				$prefix . 'Bunny'  => $source === 'bunny' ? $value : '',
				$prefix . 'Upload' => $source === 'upload' ? $value : '',
			];
		};
		if (!isset(self::RADIUS[$state['radius'] ?? '']) || !isset(self::SCALES[$state['scale'] ?? ''])) {
			throw new \InvalidArgumentException('Invalid radius or scale');
		}

		$header = is_array($state['header'] ?? null) ? $state['header'] : [];
		foreach (self::HEADER as $key => $options) {
			if (!in_array($header[$key] ?? $options[0], $options, true)) {
				throw new \InvalidArgumentException('Invalid header option');
			}
		}

		return [
			'headerSticky'   => ($header['sticky'] ?? false) === true ? 'true' : 'false',
			'headerWidth'    => $header['width'] ?? self::HEADER['width'][0],
			'headerLayout'   => $header['layout'] ?? self::HEADER['layout'][0],
			'headerStyle'    => $header['style'] ?? self::HEADER['style'][0],
			'languageSwitcher' => $header['lang'] ?? self::HEADER['lang'][0],
			'flagEnglish'    => $header['flagEn'] ?? self::HEADER['flagEn'][0],
			'flagPortuguese' => $header['flagPt'] ?? self::HEADER['flagPt'][0],
			'themeLight'    => $palette($state['light'] ?? []),
			'themeDark'     => $palette($state['dark'] ?? []),
			'themeRadius'   => $state['radius'],
			'themeScale'    => $state['scale'],
			'themeDarkMode' => ($state['darkMode'] ?? false) === true ? 'true' : 'false',
			...$font('heading', ['body', 'system', 'curated', 'bunny', 'upload']),
			...$font('body', ['system', 'curated', 'bunny', 'upload']),
		];
	}

	/**
	 * The /customizer page: a virtual page (no content folder) built from
	 * showcase/<language>.txt, using the site's own blocks and default
	 * template layout. Its Child pages block shows the first listed page that
	 * has listed subpages; without one, that section is left out.
	 */
	public static function page(): Page
	{
		$kirby  = kirby();
		$target = $kirby->site()->children()->listed()->filter(fn ($page) => $page->hasListedChildren())->first();
		$read   = function (string $code) use ($target): array {
			$file = __DIR__ . '/showcase/' . $code . '.txt';
			$data = array_change_key_case(Data::read(is_file($file) ? $file : __DIR__ . '/showcase/en.txt', 'txt'), CASE_LOWER);
			unset($data['uuid']);
			$data['text'] = self::showcaseBlocks($data['text'] ?? '[]', $target);
			return $data;
		};

		$props = ['slug' => 'customizer', 'template' => 'customizer', 'model' => 'default'];
		if ($kirby->multilang()) {
			$props['translations'] = $kirby->languages()->values(fn ($language) => [
				'code'    => $language->code(),
				'content' => $read($language->code()),
			]);
		} else {
			$props['content'] = $read('en');
		}
		return Page::factory($props);
	}

	protected static function showcaseBlocks(string $json, ?Page $target): string
	{
		$encode = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		$blocks = [];
		foreach (json_decode($json, true) ?? [] as $block) {
			if ($block['type'] === 'section' && is_string($block['content']['inner'] ?? null)) {
				$inner = json_decode($block['content']['inner'], true) ?? [];
				$hasChildPages = false;
				foreach ($inner as $i => $child) {
					if ($child['type'] === 'child-pages') {
						$hasChildPages = true;
						$inner[$i]['content']['page'] = $target ? [$target->uuid()->toString()] : [];
					}
				}
				if ($hasChildPages && !$target) {
					continue;
				}
				$block['content']['inner'] = $encode($inner);
			}
			$blocks[] = $block;
		}
		return $encode($blocks);
	}
}
