<?php

/**
 * composer theme:bake [-- --remove] [-- --dry-run]
 *
 * Writes the theme saved in Site → Design into src/main.css, so the site no
 * longer needs the customizer:
 * - colors and corners → the daisyUI "monochrome" theme block,
 * - the dark palette → the html[data-theme="dark"] block,
 * - fonts → src/fonts/ (curated and uploaded files copied, Bunny Fonts
 *   downloaded: latin and latin-ext, so they're self-hosted from now on),
 *   with their @font-face rules and --font-sans / --font-heading,
 * - heading style → the :root --heading-* variables,
 * then clears Site → Design (the light/dark switch, in Site → Header, stays).
 *
 * --remove also deletes this plugin and the lines that use it (site.yml's
 * Design tab, the snippet calls in header.php/footer.php, the composer and
 * npm scripts). --dry-run shows what would change and writes nothing.
 * Run `npm run build` afterwards.
 */

use Base\Theme;
use Base\ThemeCustomizer;
use Kirby\Cms\App;

$root = dirname(__DIR__, 3);
chdir($root);
require $root . '/kirby/bootstrap.php';

$args   = array_slice($argv, 1);
$remove = in_array('--remove', $args, true);
$dry    = in_array('--dry-run', $args, true);

$kirby = new App();
$say   = fn (string $line = '') => print($line . PHP_EOL);
$fail  = function (string $message) {
	fwrite(STDERR, '✗ ' . $message . PHP_EOL);
	exit(1);
};
$write = function (string $file, string $content) use ($dry, $root, $say) {
	$say(($dry ? '  would write ' : '  wrote ') . substr($file, strlen($root) + 1));
	if (!$dry) {
		if (!is_dir(dirname($file))) {
			mkdir(dirname($file), 0755, true);
		}
		file_put_contents($file, $content);
	}
};

if (!class_exists(ThemeCustomizer::class)) {
	$fail('The theme-customizer plugin is not loaded.');
}

$cssFile = $root . '/src/main.css';
$css     = file_get_contents($cssFile);
$state   = ThemeCustomizer::state();
$parts   = ThemeCustomizer::parts($state);
$changed = $parts['root'] || $parts['dark'];

$say($dry ? 'Theme bake (dry run, nothing is written)' : 'Theme bake');
$say();

/**
 * Replaces `name: value;` declarations inside the block that starts at
 * $opening (the first one after it), adding missing ones at its end.
 */
$setInBlock = function (string $css, string $opening, array $values) use ($fail): string {
	$start = strpos($css, $opening);
	if ($start === false) {
		$fail('src/main.css has no "' . trim($opening) . '" block.');
	}
	$end   = strpos($css, "\n}", $start);
	$block = substr($css, $start, $end - $start);
	foreach ($values as $name => $value) {
		$pattern = '/^(\s*)' . preg_quote($name, '/') . ':[^;]*;/m';
		if (preg_match($pattern, $block)) {
			$block = preg_replace($pattern, '${1}' . $name . ': ' . str_replace('$', '\$', $value) . ';', $block, 1);
		} else {
			$block .= "\n  " . $name . ': ' . $value . ';';
		}
	}
	return substr($css, 0, $start) . $block . substr($css, $end);
};

if ($changed) {
	$colors = [];
	$radius = [];
	$heading = [];
	$fonts = [];
	foreach ($parts['root'] as $name => $value) {
		match (true) {
			str_starts_with($name, '--color-')   => $colors[$name] = $value,
			str_starts_with($name, '--radius-')  => $radius[$name] = $value,
			str_starts_with($name, '--heading-') => $heading[$name] = $value,
			default                              => $fonts[$name] = $value,
		};
	}

	// Colors and corners: daisyUI's theme block.
	if ($colors || $radius) {
		$css = $setInBlock($css, '@plugin "daisyui/theme" {', $colors + $radius);
		$say('✓ Palette' . ($radius ? ' and corners' : '') . ' → the "monochrome" theme block');
	}
	// Dark palette.
	if ($parts['dark']) {
		$css = $setInBlock($css, 'html[data-theme="dark"] {', $parts['dark']);
		$say('✓ Dark palette → html[data-theme="dark"]');
	}
	// Heading style.
	if ($heading) {
		$css = $setInBlock($css, ":root {\n  --heading-weight", $heading);
		$say('✓ Heading style → :root --heading-*');
	}

	// Fonts: copy or download the files into src/fonts/<slug>/, then
	// @font-face rules (between markers, replaced on the next bake) and the
	// --font-* variables in @theme.
	if ($fonts) {
		$faces = [];
		foreach ($parts['fonts'] as $key => $font) {
			$dir   = $root . '/src/fonts/' . $font['slug'];
			$files = [];
			if ($font['source'] === 'bunny') {
				$say('  downloading ' . $font['family'] . ' from Bunny Fonts…');
				$context = stream_context_create(['http' => ['header' => "User-Agent: Mozilla/5.0\r\n", 'timeout' => 30]]);
				$sheet   = @file_get_contents(ThemeCustomizer::bunnyUrl($font['family']), false, $context);
				if (!$sheet || !str_contains($sheet, '@font-face')) {
					$fail('Couldn’t download "' . $font['family'] . '" from Bunny Fonts (offline, or not a Bunny family?).');
				}
				preg_match_all('#/\*\s*([a-z-]+)\s*\*/\s*@font-face\s*\{(.*?)\}#s', $sheet, $blocks, PREG_SET_ORDER);
				foreach ($blocks as [, $subset, $body]) {
					if (!in_array($subset, ['latin', 'latin-ext'], true)) {
						continue;
					}
					preg_match('/font-style:\s*(\w+)/', $body, $style);
					preg_match('/font-weight:\s*([\d ]+)/', $body, $weight);
					preg_match('/url\((https:[^)]+\.woff2)\)/', $body, $url);
					preg_match('/unicode-range:\s*([^;]+);/', $body, $range);
					if (!$url) {
						continue;
					}
					$name = basename($url[1]);
					if (!$dry) {
						$data = @file_get_contents($url[1], false, $context);
						if ($data === false) {
							$fail('Couldn’t download ' . $url[1]);
						}
						if (!is_dir($dir)) {
							mkdir($dir, 0755, true);
						}
						file_put_contents($dir . '/' . $name, $data);
					}
					$files[] = ['name' => $name, 'style' => $style[1] ?? 'normal', 'weight' => trim($weight[1] ?? '400'), 'format' => 'woff2', 'range' => trim($range[1] ?? '')];
				}
				$license = $font['family'] . " was downloaded from Bunny Fonts (https://fonts.bunny.net), which serves Google Fonts' open source families.\nCheck its license (usually the SIL Open Font License) on https://fonts.google.com before shipping.\n";
				$write($dir . '/LICENSE.txt', $license);
			} else {
				foreach ($font['files'] as $file) {
					$name = basename($file['root']);
					if (!$dry) {
						if (!is_dir($dir)) {
							mkdir($dir, 0755, true);
						}
						copy($file['root'], $dir . '/' . $name);
					}
					$files[] = ['name' => $name] + $file;
				}
				$license = dirname($font['files'][0]['root'] ?? '') . '/LICENSE';
				if ($font['source'] === 'curated' && is_file($license) && !$dry) {
					copy($license, $dir . '/LICENSE');
				}
			}
			$say('✓ ' . ucfirst($key) . ' font ' . $font['family'] . ' → src/fonts/' . $font['slug'] . '/ (' . count($files) . ' files)');
			foreach ($files as $file) {
				$faces[] = ThemeCustomizer::face($font['family'], ['url' => './fonts/' . $font['slug'] . '/' . $file['name']] + $file + (empty($file['range']) ? [] : ['range' => $file['range']]));
			}
		}

		$start = '/* Fonts, from composer theme:bake: files in src/fonts/. */';
		$end   = '/* End of fonts. */';
		$block = $start . "\n" . implode("\n", array_unique($faces)) . "\n" . $end;
		if (str_contains($css, $start) && str_contains($css, $end)) {
			$css = substr($css, 0, strpos($css, $start)) . $block . substr($css, strpos($css, $end) + strlen($end));
		} else {
			$anchor = '/* Heading style';
			$at     = strpos($css, $anchor);
			$css    = $at === false ? $css . "\n" . $block . "\n" : substr($css, 0, $at) . $block . "\n\n" . substr($css, $at);
		}
		$css = $setInBlock($css, "@theme {\n  /* Page container", $fonts);
		$say('✓ --font-sans / --font-heading → @theme');
	}

	$write($cssFile, $css);

	// Clear Site → Design (the switch in Site → Header stays).
	$clear = [];
	foreach (['themeLight', 'themeDark', 'themeRadius', 'themeScale'] as $field) {
		$clear[$field] = '';
	}
	foreach (['Heading', 'Body'] as $part) {
		foreach (['Source', 'Font', 'Bunny', 'Upload'] as $suffix) {
			$clear['theme' . $part . $suffix] = '';
		}
	}
	if (!$dry) {
		$kirby->impersonate('kirby', fn () => $kirby->site()->update($clear, $kirby->defaultLanguage()?->code()));
	}
	$say(($dry ? '  would clear' : '✓ Cleared') . ' Site → Design');
} else {
	$say('Nothing saved in Site → Design: src/main.css is already the theme.');
}

if ($remove) {
	$say();
	$say('Removing the theme customizer');
	$edit = function (string $path, callable $change) use ($root, $write, $say) {
		$file = $root . '/' . $path;
		if (!is_file($file)) {
			return;
		}
		$before = file_get_contents($file);
		$after  = $change($before);
		if ($after !== $before) {
			$write($file, $after);
		}
	};
	// site.yml: the Design tab line and its comment.
	$edit('site/blueprints/site.yml', fn ($s) => preg_replace('/^[ \t]*#[^\n]*theme-customizer[^\n]*\n(?:[ \t]*#[^\n]*\n)*[ \t]*design: tabs\/theme-customizer\n|^[ \t]*design: tabs\/theme-customizer\n/m', '', $s));
	// header.php / footer.php: the snippet calls and their comments.
	foreach (['site/snippets/header.php', 'site/snippets/footer.php'] as $path) {
		$edit($path, fn ($s) => preg_replace('/^[ \t]*<\?php \/\* Theme customizer[^\n]*\*\/ \?>\n|^[ \t]*<\?php snippet\(\'theme-customizer\/[a-z]+\'\) \?>\n/m', '', $s));
	}
	// composer.json / package.json scripts, keeping their 2-space indentation.
	$pretty = fn (array $json) => preg_replace_callback('/^ +/m', fn ($m) => str_repeat(' ', intdiv(strlen($m[0]), 2)), json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . "\n";
	$edit('composer.json', function ($s) use ($pretty) {
		$json = json_decode($s, true);
		unset($json['scripts']['theme:bake']);
		return $pretty($json);
	});
	$edit('package.json', function ($s) use ($pretty) {
		$json = json_decode($s, true);
		unset($json['scripts']['check:palettes']);
		return $pretty($json);
	});
	// The "Customizer for visitors" value left in Site → Design.
	if (!$dry) {
		$kirby->impersonate('kirby', fn () => $kirby->site()->update(['themeCustomizer' => ''], $kirby->defaultLanguage()?->code()));
	}
	// The plugin folder itself.
	$say(($dry ? '  would delete ' : '  deleted ') . 'site/plugins/theme-customizer/');
	if (!$dry) {
		$delete = function (string $dir) use (&$delete) {
			foreach (array_diff(scandir($dir), ['.', '..']) as $item) {
				is_dir("$dir/$item") && !is_link("$dir/$item") ? $delete("$dir/$item") : unlink("$dir/$item");
			}
			rmdir($dir);
		};
		$delete(__DIR__);
		// Its copies in the media folder.
		if (is_dir($media = $kirby->root('media') . '/plugins/base/theme-customizer')) {
			$delete($media);
		}
	}
}

$say();
$say('Next:');
$say('- npm run build');
if (!$remove && !$dry) {
	$say('- when the design is final: composer theme:bake -- --remove');
}
if ($remove) {
	$say('- Delete the customizer page from your docs/content if you linked it (e.g. content/3_features/5_customizer/),');
	$say('  and the "site-theme-preview" paragraph from your Cookie Policy.');
	$say('- Font files uploaded in Site → Design were copied to src/fonts/; delete them from Site → Files if unused.');
}
