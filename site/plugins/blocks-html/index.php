<?php

use Kirby\Cms\App as Kirby;
use Kirby\Content\Field;

// $field->toBlocksHtml(): renders a blocks field like ->toBlocks()->toHtml(),
// then resolves the Panel's internal-link permalinks (/@/page/<uuid>,
// /@/file/<uuid>) in every href/src to real URLs.
//
// Kirby's core block snippets output writer HTML as-is, so those permalinks
// would otherwise reach the frontend and rely on Kirby's `@/page/...` route,
// which only resolves UUIDs already in the UUID cache — a page link 404s on
// a fresh cache (e.g. right after a deploy). permalinksToUrls() looks the
// UUID up properly (index fallback), and running it once over the whole
// output covers every core block (text, heading, list, quote, captions)
// without overriding each block snippet. See README's "Default page content".
//
// $field->toBlockGroups(): the same rendering, split for templates that can
// place a full width Section block outside their page container: a list of
// ['fullWidth' => bool, 'html' => string], where consecutive ordinary blocks
// (box sections included) share one group. See README's "Section block".
$resolvePermalinks = function (Field $field, string $html): string {
	if (str_contains($html, '/@/') === false) {
		return $html;
	}

	return (new Field($field->parent(), $field->key(), $html))
		->permalinksToUrls()
		->value();
};

Kirby::plugin('base/blocks-html', [
	'fieldMethods' => [
		'toBlocksHtml' => function (Field $field) use ($resolvePermalinks): string {
			return $resolvePermalinks($field, $field->toBlocks()->toHtml());
		},

		'toBlockGroups' => function (Field $field) use ($resolvePermalinks): array {
			$groups = [];

			foreach ($field->toBlocks() as $block) {
				$fullWidth = $block->type() === 'section' && $block->layout()->or('full')->value() === 'full';

				$html = $fullWidth
					? snippet('blocks/section', ['block' => $block, 'fullWidth' => true], true)
					: $block->toHtml();

				if (trim($html) === '') {
					continue;
				}

				$html = $resolvePermalinks($field, $html);
				$last = array_key_last($groups);

				if ($fullWidth === false && $last !== null && $groups[$last]['fullWidth'] === false) {
					$groups[$last]['html'] .= $html;
				} else {
					$groups[] = ['fullWidth' => $fullWidth, 'html' => $html];
				}
			}

			return $groups;
		},
	],
]);
