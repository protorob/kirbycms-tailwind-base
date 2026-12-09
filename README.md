# KirbyCMS + Tailwind  base project

A Kirby CMS base built on [Kirby Plainkit](https://github.com/getkirby/plainkit) + Tailwind CSS v4, managed with Composer. This repo has no client-specific content — it's meant to be cloned as the starting point for new sites. See [Starting a new project from this base](#starting-a-new-project-from-this-base) below.

## Licensing

This base and the tools referenced from it are free to use during local development, but require a paid license once a site goes live:

- **[Kirby CMS](https://getkirby.com)** — free to develop with locally; a license per domain is required for a live/production site.
- **[johannschopplich/kirby-helpers](https://github.com/johannschopplich/kirby-helpers)** — installed; handles `.env` loading, SEO meta tags, `sitemap.xml` and `robots.txt`. MIT-licensed, free in production too.
- **[kirby.tools/content-translator](https://kirby.tools/content-translator)** — optional install offered by `setup-languages.sh` (see [Multi-language support](#multi-language-support)); free to test locally, "pay only when you are ready to go live."

Budget for these licenses before launching a client site built on this base.

## Requirements

- PHP 8.2+ with extensions: `mbstring`, `xml`, `gd`, `curl`, `zip`, `intl`
- [Composer](https://getcomposer.org)
- [Node.js](https://nodejs.org) 20.19+ or 22.12+ (includes npm) — required by Vite

## Installing PHP (Ubuntu / WSL2)

```bash
sudo apt update && sudo apt install -y software-properties-common
sudo add-apt-repository ppa:ondrej/php
sudo apt update
sudo apt install -y php8.3 php8.3-cli php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-intl
```

Make `php` point to 8.3 if needed:

```bash
sudo update-alternatives --set php /usr/bin/php8.3
```

## Installing Composer

```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

## Setup

```bash
git clone <repo-url>
cd <project-folder>
composer install
npm install
cp .env.example .env   # optional — only needed for API keys, see "Environment variables (.env)"
```

## Run locally

In two separate terminals:

```bash
# Terminal 1 — PHP dev server
composer start

# Terminal 2 — CSS/JS watch mode
npm run dev
```

Then open `http://localhost:8000` in your browser.

The Kirby Panel is available at `http://localhost:8000/panel` — you will be prompted to create an admin account on first visit.

Port 8000 already taken (e.g. by another site)? Set `PORT` to use a different one: `PORT=8001 composer start`, then open `http://localhost:8001`. This relies on shell variable expansion, so on Windows run it from WSL.

## Starting a new project from this base

To spin up a new client site from this template:

```bash
git clone <this-repo-url> new-project-name
cd new-project-name

# Detach from this repo's history and start fresh
rm -rf .git
git init
```

Then, before the first commit:

1. **`composer.json`** — update `name` (e.g. `clientname/site`) and `description`.
2. **`package.json`** — no changes needed unless you rename scripts.
3. **`site/blueprints/site.yml`** and the Panel's Site Settings — set the real site title once you log into the Panel.
4. **Languages** — this repo ships in seven languages. Remove the ones the project doesn't need (see "Multi-language support" below, or the site's own *Going multilingual* page).
5. **Demo content** — the homepage hero/body copy (with its screenshots), the `content/1_going-multilingual/` guide, the `content/2_custom-blocks/` pages and the `content/3_features/` pages describe this starter itself, in every language. Replace the homepage copy (Site Settings → Header for the hero, the Home page for the body) and delete those pages once you no longer need them. The notice bar and popup are switched on as a demo of themselves: turn both off in Site Settings → Notice & popup (or replace their text).
6. **`README.md`** — replace this file's title/intro with the new project's name and description; delete this section and `CLAUDE.md`'s "Starting a new project from this base" pointer if you don't want them carried over (optional — harmless to leave).
7. Run `composer install && npm install` and start building pages, blueprints, and templates on top of `site/templates/default.php`.

Everything else — the Tailwind setup, header/footer snippets, `.gitignore`, and `deploy-example.sh` pattern — carries over as-is.

When this base itself improves (a new convention, a fixed gotcha, a better default snippet), consider whether the change belongs here so future clones benefit too.

## Site panel defaults

Every site built from this base needs the same chrome — a header CTA, company info, social links, and privacy/cookie policy links — so it's wired in by default instead of being rebuilt per project. It all lives in `site/blueprints/site.yml`, under Panel → Site Settings:

- **Content tab** — the site's pages and, below them, a **Files** section listing the files uploaded to the site itself (logo, homepage hero, popup and sharing images), so unused ones can be deleted from the Panel. Kirby doesn't warn when a file is still in use, so check first; each page's own files are in that page's Files section.
- **Header tab** — the header layout (see [Header layout](#header-layout)), the light/dark switch (see [Theme customizer](#theme-customizer)) and an icon/label/URL call-to-action button. Rendered by `site/snippets/cta-button.php`, called from `site/snippets/header.php` at the end of the desktop nav, next to the menu button on phones and tablets (hidden there below 360px), and pinned to the bottom of the side panel. Renders nothing if the label or URL is empty.
- **Notice & popup tab** — a site-wide notice bar and popup (on in this repo as a demo of themselves; switch them off in a new project), see [Notice bar and popup](#notice-bar-and-popup).
- **Design tab** — from the removable theme-customizer plugin: palettes, fonts, corners and heading style, see [Theme customizer](#theme-customizer). The light/dark switch is in the Header tab.
- **Company information tab** — a site logo upload (shown in the header in place of the text title, once set), company name/address/phone/email, and a repeatable social links structure (icon + label + URL).
  - **Legal pages** is a repeatable structure (one `page` picker per row), not a fixed pair of fields — add as many legal pages as a project needs (privacy policy, cookie policy, terms of service, imprint, GDPR, etc.), in whatever order they should appear in the footer. Each row just picks a page; the link text is that page's own title.
  - `content/legal/privacy/` and `content/legal/cookie-policy/` are placeholder pages, grouped under an unlisted `content/legal/` parent page (so none of them appear in the main nav). Add more legal pages as further children of `legal/`. Replace their text with the real policies per project, and add them as rows in this tab's Legal pages structure so the footer links appear.
- `site/snippets/footer.php` and `header.php` render all of the above and degrade cleanly when a field is empty (e.g. no logo yet → falls back to the text title; no social links yet → nothing renders in that row).
- Icons (CTA and social links) use [`tobimori/kirby-icon-field`](https://github.com/tobimori/kirby-icon-field) (installed via Composer, `type: icon` in the blueprint), reading SVGs from `assets/icons/` (tracked in git, unlike `assets/css`/`assets/js`). A starter set of common platforms ships in that folder (Facebook, Instagram, X, LinkedIn, YouTube, TikTok, WhatsApp, Pinterest) — drop in more `.svg` files there as needed and they show up in the field's picker automatically.
  - The plugin's cache is on (`'tobimori.icon-field' => ['cache' => true]` in `site/config/config.php`), because without it every icon field re-reads and sanitizes all its SVGs, which makes Panel saves on pages with Cards blocks take several seconds. It's keyed by the field's config (folder/sprite/include/exclude) rather than the folder's contents, so **after adding an `.svg`, delete `site/cache/<host>/tobimori/`** or it won't show up in the picker.
  - The Cards block has its own set: the Lucide line icons in `assets/icons/features/` (license alongside them). Add more SVGs there as a project needs them.

### Notice bar and popup

*Site → Notice & popup* switches on, separately, two site-wide announcements that visitors can close:

- **Notice bar** (`site/snippets/notice-bar.php`) — a thin bar above the header on every page, with one or two sentences (bold, italic, links). Background and text colors are theme colors (see [Theme customizer](#theme-customizer)); left empty, it uses daisyUI's `neutral`/`neutral-content`. Links take the text color, underlined. Closing it slides it up. With *Visitors can close it* off it has no close button and stays on every page while it's on.
- **Popup** (`site/snippets/site-popup.php`, rendered by `footer.php`) — a native `<dialog>` with an optional image (cropped to 3:2, with its own translatable alt text field, since the base has no file blueprints), title, text (paragraphs and bullet lists) and an optional button, whose link can be a page (resolved to its URL in the current language), URL, email, phone or anchor. `src/main.js` opens it with `showModal()` 1.5 s after load, or once its image has loaded (up to 6 s), and never on top of another open dialog such as the mobile menu. With *Open automatically* off (`popupAutoOpen`) it never opens by itself, only from a link. It fades and rises in and out (`.site-popup` in `src/main.css`, plain CSS since daisyUI's `modal` is excluded); Esc, the backdrop, the close button and the button link all close it.

**Opening the popup from a link:** any link to `#site-popup` opens it, whatever *Open automatically* says and even if the visitor already closed it. In a writer field (the notice bar's text, a Text block, …) add a link of type *Anchor* with `site-popup`; in a template, use `<a href="#site-popup">` or add `data-open-popup` to any element (e.g. a `<button>`). A link to `/some-page#site-popup` only opens it when it points to the current page. If the link is inside the mobile menu, the menu closes first. When the popup is switched off such links do nothing. The demo in this repo works this way: the notice bar is on, with an *Open the popup* link, and the popup is set to open only from links.

For each, *Show again after* sets how many days (0–365) it stays hidden for a visitor who closed it; 0 means until they close the browser (the demo bar uses 0). For the popup, it only applies when it opens automatically. The text and title are per language; the toggles, days and colors are not (`translate: false`).

Dismissals are not a cookie: `src/main.js` saves `{ v: version, until: expiry }` per item under one `site-dismissed` key in Local Storage (Session Storage for 0 days), and deletes expired or outdated entries on the next visit. The version is a hash of the content, so editing the text (or, for the popup, the image, title or button) shows it again to everyone. The bar is hidden before the first paint by a tiny inline script that `header.php` prints in `<head>` (`snippet('notice-bar', ['part' => 'head'])`), which reads the same key, so there's no flash or layout shift; rename the key in both places if a project needs its own. The placeholder Cookie Policy has a reminder paragraph: when the bar or popup is used, describe this entry in the real policy.

### URL fields use Kirby's `link` field

`ctaUrl` and `social.url` are `type: link` (not `type: url`), restricted to `options: [url, email, tel, anchor]`. Buttons (`fields/buttons.yml`, used by the hero and the Buttons block) also allow `page`, see below. Kirby's plain `url` field only validates `http(s)://`/`ftp://` values, so it rejected `mailto:`/`tel:` links outright — the `link` field gives editors a type-aware picker (URL / Email / Tel / Anchor) and validates each type correctly. The stored value already comes back scheme-prefixed (`mailto:...`, `tel:...`, `https://...`, `#...`), so templates use it directly as `href` with no extra resolution step — just `esc($field, 'attr')` since it lands in an HTML attribute.

The `page`/`file` options are excluded from `ctaUrl` and `social.url`: those store an unresolved `page://uuid`/`file://uuid` reference rather than a ready-to-use href, which `cta-button.php`/`footer.php` don't resolve. `site/snippets/buttons.php` does resolve `page://` links, to the page's URL in the current language, so copy that if internal-page CTAs are needed elsewhere.

## Navigation and breadcrumbs

- **Desktop nav** (from `lg`, 1024px) — `header.php` lists `$site->children()->listed()`. A page with listed children gets a CSS-only daisyUI `dropdown dropdown-hover` (opens on hover or keyboard focus, no JS), where each row shows the child's Card image and Page excerpt. One level deep only, and capped with `max-h` plus scrolling for long lists. `#site-header` is `relative z-40` so the dropdowns stay above `<main>`, whose fade-in animation creates its own stacking context.

### Header layout

*Site → Header → Header layout* (also in the [theme customizer](#theme-customizer), with a live preview; Save writes these fields):

- **Sticky header** — off by default. On, `#site-header` is `position: sticky` and, from `lg`, compacts from 108 to 72px (logo 80 → 48px) once the page has scrolled past it: `src/main.js` adds `.is-scrolled`, measured from `#site-header-start` (below the notice bar), and the header's bottom margin grows by what the bar loses, so the page never jumps.
- **Header width** — *Content* (the `max-w-site` container, aligned with the page) or *Wide* (up to 1920px, with 3rem side padding from 1536px). Only differs on screens wider than the site container.
- **Menu position** — *Right* (logo left, menu and buttons right) or *Centered* (a `1fr auto 1fr` grid: menu centered on the page, buttons right). From `lg`; below it the menu button opens the side panel either way.
- **Header background** — *Light* (the page background) or *Dark* (the palette's Neutral, with Neutral content for text). Dark re-points the `--color-base-*` variables inside `#site-header`, so its buttons, borders and dropdowns follow without extra classes, and the CTA gets a faint outline in case Primary is close to Neutral. In dark mode Neutral is usually close to the page background, so the difference is subtle there. An image logo has to read on the dark color.
- **Language switcher** — *Labels*, *Flags* or *Flags + labels*, with a choice of flag for English (UK/US) and Portuguese (Portugal/Brazil). See [Multi-language support](#multi-language-support).

`Base\Theme::headerAttributes()` (core theme plugin) prints them on `<html>` as `data-header-sticky`, `data-header-width`, `data-header-layout`, `data-header-style`, `data-lang-display` and `data-dark-switch`, and `main.css` (*Header layout* and *Language switcher* rules) styles each variant from those attributes. That keeps the markup identical between variants, which is what lets the customizer preview them by changing one attribute.
- **Show subpages in main menu** — a per-page toggle (`navDropdown`, `sections/nav-dropdown.yml`, in the page's sidebar). Off makes a top-level page a plain menu link, on desktop and in the side panel. It's read with `toBool(true)`, so pages saved before the field existed keep their dropdown.
- **Side panel** (below `lg`) — the menu button opens a native `<dialog id="mobile-menu">` with `showModal()` (`src/main.js`, styled by `.mobile-panel` in `main.css`). Esc, the backdrop and the close button all close it, and page scrolling is locked behind it. It has the logo, language dropdown and close button on top, the scrolling page list (children always listed, indented, as there's no hover on touch screens) and the CTA pinned at the bottom.
- **Breadcrumbs** — `site/snippets/breadcrumbs.php` renders Home › Parent › Current on any nested page (it's skipped on top-level pages), below the hero when there is one, otherwise above the page title. It's an accessible `<nav aria-label>` with an ordered list, and it also outputs schema.org `BreadcrumbList` JSON-LD for search engines. Called from `default.php`.

## Hero sections

The hero banner's fields (eyebrow, title, description, buttons, background) live in one shared fragment, `site/blueprints/fields/hero.yml`, pulled into a blueprint via a `type: group` field with `extends: fields/hero`. Group fields splice their child fields into the parent form inline — no visual wrapper, no content nesting under the group's own name — so the same field names (`eyebrow`, `heroTitle`, `heroButtons`, etc.) are reused wherever the group appears. `site/snippets/hero.php` takes whichever model is passed in as `snippet('hero', ['model' => ...])` and reads all fields off that model, so the identical fragment works for both the site and any page.

- **Homepage** — `site/blueprints/site.yml`'s Header tab includes the group unconditionally (`hero: extends: fields/hero`). `default.php` renders it via `snippet('hero', ['model' => $site])` whenever `$page->isHomePage()`.
- **Any other page** — `site/blueprints/pages/default.yml` has a Hero tab with a `heroToggle` toggle field, then the same group with `when: heroToggle: true`. Kirby's `group` field type propagates a `when:` set on the group to every field inside it automatically, so the whole hero only shows once the toggle is on. `default.php` renders it via `snippet('hero', ['model' => $page])` when the toggle is on, and skips the plain `<h1>` page-title heading in that case (the hero's own title stands in for it, avoiding two `<h1>`s on one page). Any new page blueprint added later (services, portfolio, blog, etc.) should copy this Hero tab and toggle pattern.
- The background-image field queries `model.images` rather than a hardcoded `site.images`/`page.images` — `model` is a binding Kirby always provides pointing at whichever model a blueprint query runs against (`ModelWithContent::query()`), so the one fragment scopes correctly to the site's own files or a specific page's own files depending on where it's used.
- **Fields**: eyebrow, title, description, an overall hero text color, and a repeatable buttons structure (icon + label + link + per-button background color + text color). The buttons are shared with the Buttons block: the fields are `site/blueprints/fields/buttons.yml` (`extends: fields/buttons`) and the markup is `site/snippets/buttons.php`. Links can go to a page, URL, email, phone number or anchor.
- **Layout toggle**: "Full width" vs "Contained" (`heroFullWidth`) — contained shows the hero as a rounded, inset card; full width bleeds it edge-to-edge with square corners, flush against the header.
- **Text alignment**: Center (default), Left or Right (`heroAlign`). Left and right use the same container as the header, so a full width hero lines up with the logo and the menu; center is a narrower centered column. Eyebrow, title, description and buttons all follow it. A hero saved before the field existed renders centered.
- **Background**: a radio picks Image or Solid color; the relevant fields (image upload, "add color overlay" toggle + overlay color, or background color) appear conditionally via blueprint `when:` — each condition is a single exact-value match, since Kirby's `when` only supports "and" logic natively (no plugin needed here).
- Background, text and button colors are `theme-color` fields: they store a palette role (Primary, Surface, …) so they follow the theme, or a custom hex color. See [Theme customizer](#theme-customizer). The overlay color is a plain color field with transparency.
- Renders nothing if eyebrow/title/description/buttons are all empty — a page with the toggle on but no hero content shows nothing extra (and no `<h1>` at all, so fill in at least a title).
- Colors are applied via inline `style` attributes (not Tailwind classes) since they're arbitrary values chosen at runtime in the Panel, not known at Tailwind's build time. Each dynamic value is escaped once with `esc($value, 'attr')` (the attribute-embedding context) — escaping with `'css'` first and `'attr'` again double-encodes and corrupts the style string.

## Multi-language support

This base ships in seven languages: English (default, at `/`), Italian, Spanish, Portuguese, Dutch, German and French (at `/it`, `/es`, and so on). `'languages' => true` is on in `config.php`, and every page in `content/` has one `.{code}.txt` file per language, with a translated `Slug:` where the URL differs. No translation plugin is installed: the translations are plain content, editable in the Panel. On each page:

- **Switcher:** `site/snippets/language-switcher.php` is a daisyUI dropdown, in the desktop header and in the top row of the mobile side panel (smaller, via its `$size` param). Closed, it shows the current language code; open, it lists the full language names. *Site → Header → Language switcher* can show flags instead, or both: flags are the 4:3 SVGs in `assets/flags/` ([flag-icons](https://github.com/lipis/flag-icons), MIT, license alongside), named by country code and picked by `Base\Theme::flag()`; English and Portuguese use the flag set in Site → Header. A language without a flag file shows its label; in flags mode names stay for screen readers and as tooltips. Add a flag file per new language (e.g. `ja.svg`). It uses daisyUI's focus method, so no JS: it closes on an outside click or when focus leaves.
- **`<head>`:** `<html lang>` follows the current language, and every page gets `<link rel="alternate" hreflang>` tags for its other language versions plus `x-default`.

The screen reader labels for the menu, breadcrumbs, image placeholders, notice bar and popup are the `translations` in each `site/languages/{code}.php`. Block names and Panel field names (Section, Cards, *Display children*, …) stay in English in the translated copy, because that's what editors see in the Panel. Portuguese is European Portuguese (`pt_PT`).

**Hero and Section design settings are stored per language.** Their fields aren't `translate: false`, so changing a page's hero alignment or background in English doesn't change it in the other six.

**For a client project,** remove the languages it doesn't need: delete `site/languages/{code}.php` and every content file ending in `.{code}.txt`. To add one, copy a language file, change its values and translate the pages in the Panel; untranslated pages fall back to the default language. The demo pages are translated too, so their replacements need translating in every language you keep.

The site itself has a *Going multilingual* page (`content/1_going-multilingual/`) covering this, including optional DeepL and `.env`.

`./setup-languages.sh` is what turned this on, and **it only runs on a still-single-language copy**, so it stops immediately on this repo as it stands. It's kept for sites that have been taken back to one language. It will:

1. Ask which languages to install (a preset list of common ones, or custom `code:Name:locale` entries) and which is the default.
2. If more than one language was selected, ask whether to also set up [kirby.tools/content-translator](https://kirby.tools/content-translator) for one-click page translation in the Panel (see [Licensing](#licensing) — free locally, paid license required once the site goes live). If yes:
   - Runs `composer require johannschopplich/kirby-content-translator` (or prints the command if Composer isn't on `PATH` yet).
   - Asks which provider to use — DeepL, AI via Kirby Copilot (OpenAI), or skip and configure later.
   - Prints the provider config block for `site/config/config.php`, reading the API key with `env('DEEPL_API_KEY')` or `env('OPENAI_API_KEY')` rather than writing it into the file — `config.php` is committed to git, so the key itself goes in `.env` (see [Environment variables](#environment-variables-env)).
   - Adds the `content-translator` button to `site/blueprints/pages/default.yml`'s `buttons:` list (skipped with a manual instruction if that file already defines `buttons:`).
   - Reminds you to activate a license in the Panel's System view before going live.
3. Print the lines to add to `site/config/config.php`: `'languages' => true` plus the content-translator config from step 2, if set up. **This base already ships a `config.php`, so the script never writes to it — add those lines inside its `return [ ... ]` array yourself.** (It only creates the file from scratch if it's missing.)
4. Create one `site/languages/{code}.php` file per selected language, with English screen reader labels for the menu and breadcrumbs (`nav.menu`, `nav.close`, `breadcrumbs.label`) to translate.
5. Migrate every un-suffixed `.txt` file under `content/` into per-language copies (e.g. `home.en.txt`, `home.es.txt`) — discovered dynamically at run time (`find content -name '*.txt'`), not a fixed list, so it covers whatever pages exist at the time: the base's own defaults (`site.txt`, `home/home.txt`, `error/error.txt`, and the `legal/` pages' `default.txt` files) plus anything you've added on top. The non-default language copies start as duplicates of the default and need translating via the Panel (or via content-translator, if installed).

**Only run it on a still-single-language site** — it's meant for right after cloning, before or after adding content, but before turning on multi-language mode some other way. Before touching anything, it checks for three signs that the site is already multi-language — `site/config/config.php` already has `'languages' => true`, `site/languages/` already has language files, or `content/` already has a language-suffixed file like `home.en.txt` — and aborts with no changes if any of them are true, since re-running it against an already-migrated site would silently orphan the existing per-language content files (the discovery step only picks up un-suffixed files, so a second run finds nothing to migrate — but the safety check exists in case that assumption is ever violated, e.g. an un-suffixed file added back manually after migration).

## Environment variables (.env)

Secrets such as API keys go in a `.env` file in the project root, **never** in `site/config/config.php`, which is tracked in git. `.env` is gitignored; `.env.example` is the committed template listing the keys:

```
# DEEPL_API_KEY=
# OPENAI_API_KEY=
```

Loading is handled by `kirby-helpers`: `config.php` calls `Env::load()` at the top (config files are read before plugins boot, so this explicit step is needed) and then reads values with `env('DEEPL_API_KEY')`. If `.env` doesn't exist, the site still works and `env()` returns `null`.

- **On the server:** both deploy scripts skip `.env`, so a local key never overwrites the server's. With the SSH deploy, create `.env` on the server by hand once (next to `index.php`); with the FTP deploy, use `--with-env`.
- **Web access:** on Apache, Kirby's `.htaccess` blocks requests for dotfiles, so `/.env` isn't publicly readable. nginx needs an equivalent rule (`location ~ /\. { deny all; }`). The local dev server (`composer start`) **does** serve it, so don't expose it beyond your machine.

## Default page content

`site/blueprints/pages/default.yml`'s `text` field is a `blocks` field (Kirby's visual block editor — text, heading, image, gallery, video, quote, list, table, line, markdown, code, plus the custom Child pages, Cards, Section and Buttons blocks below), not a plain textarea/KirbyText field. `site/templates/default.php` renders it through `site/snippets/page-blocks.php`, which puts ordinary blocks inside `<div class="content">` and full width Sections outside the page container (see "Section block"). The `.content` rules in `src/main.css` style the core blocks and only target its direct children, so custom blocks keep their own styles with no opt-out class. Text blocks are capped at ~68 characters per line; images, galleries, videos and custom blocks use the full width. This replaces `@tailwindcss/typography`.

`toBlocksHtml()` is a field method from the small custom plugin `site/plugins/blocks-html/`. It's `->toBlocks()->toHtml()` plus one fix: when an editor links to another page or file in the block editor, Kirby stores the link as a permalink (`/@/page/<uuid>`), and its core block snippets output that as-is. Kirby's `@/page/...` route only resolves UUIDs already in its UUID cache, so those links 404 on a fresh cache (e.g. right after a deploy). The method runs Kirby's `permalinksToUrls()` over the output, which looks the UUID up properly and turns it into the real URL. It skips that step when there are no permalinks. **Use `toBlocksHtml()` instead of `toBlocks()->toHtml()` in any new template** — or `toBlockGroups()`, its sibling that splits the output for templates that can place full width Sections (`snippets/page-blocks.php` does this for you).

This is the field editors see on any page using the default blueprint — including the homepage's own body content below the hero (the hero itself is unrelated, driven by its own fields on `$site`, see "Hero sections" above).

The Content tab's sidebar also has two toggles, **Display children** (below) and **Show subpages in main menu** (see "Navigation and breadcrumbs"), and two fields used when the page shows up as a card:

- **Page excerpt** (`pageExcerpt`) — a short plain-text summary shown under the card title.
- **Card image** (`cardImage`) — the page's featured image, previewed at 6/4 in the Panel. Also the thumbnail in the desktop nav dropdown.

These come from the fragments in `site/blueprints/sections/` (`display-children.yml`, `nav-dropdown.yml`, `card-fields.yml`); any new page blueprint should include them.

### Automatic child cards

A page with listed subpages shows them as a 3-column grid of cards after its content (`snippets/child-cards.php`), unless its **Display children** toggle (`displayChildren`) is off. It's read with `toBool(true)`, so pages saved before the field existed show their cards. **If a page places its cards with a Child pages block, turn the toggle off, or they render twice.**

### Child pages block

A custom block: pick a page and it shows that page's listed subpages as a grid of cards.

- **In the Panel** the block appears as a compact bar summarizing its settings (e.g. "Child pages · Services · 3 columns"); clicking it opens its fields in the drawer. It deliberately doesn't use `preview: fields`, because inline the selected page is a link and clicking it would navigate away from the page being edited.
- **Columns:** 2, 3 or 4 (default 2). On phones the cards always stack in one column; 3 and 4 columns only kick in on wide screens (`lg:`, 1024px+), and tablets get 2.
- **Card title:** the subpage's title. **Card text:** its Page excerpt (nothing if empty).
- **Card image** (3:2), in this order: the subpage's Card image; otherwise its hero background image, but only if its hero is on and set to "Image" (otherwise those fields are hidden in the Panel, so a leftover image would be invisible to editors); otherwise a placeholder (`snippets/placeholder.php`). Served as cropped `srcset` sizes, lazy-loaded, with `alt=""` since the title is the link text.
- The whole card is one link, and the image zooms slightly on hover. The card itself is `snippets/page-card.php`, shared with the automatic grid.
- **Files:** `site/blueprints/blocks/child-pages.yml` (Panel form), `site/snippets/blocks/child-pages.php` (markup), and the `blocks.fieldsets` list in `site/config/config.php`. That list makes the block available in every blocks field, but it replaces Kirby's default list, so it repeats the core blocks too. Add any future custom block there as well, and to the Section block's `inner` list if it should be nestable.

### Cards block

A grid of hand-written cards: `site/blueprints/blocks/cards.yml` + `site/snippets/blocks/cards.php`.

- **Columns** are set separately for desktop (1–6), tablet (1–4) and mobile (1–2).
- **Each card** has an icon (from `assets/icons/features/`, via `snippets/feature-icon.php`) or an image (3:2, placeholder if none picked), plus a title and rich text.
- It has no background of its own: put it in a Section for that. Cards keep their own surface and text color, so they stay readable on any Section background.

### Section block

A container for other blocks with its own background: `site/blueprints/blocks/section.yml` + `site/snippets/blocks/section.php`. It can hold any block except another Section.

- **Layout:** *Full width* (the background reaches the screen edges, the content stays aligned with the page) or *Box* (a rounded surface at page width).
- **Alignment:** *Left*, *Center* (the opening heading becomes display sized and an h3 right after it a lead line) or *Heading beside content* (from `lg`, an opening h2 on the left third and everything else on the right two thirds).
- **Background:** a solid color, an image or a muted looping video (with a poster, which replaces the video under `prefers-reduced-motion`), with an optional color overlay for images and videos. **Text color** is optional too.
- **How full width works:** a block inside a `max-w-site` container can't escape it, so `default.php` renders blocks through `snippets/page-blocks.php`. It uses `$page->text()->toBlockGroups()` (`site/plugins/blocks-html/`), which splits the page into runs of ordinary blocks, each in the container, with full width Sections between them. Anywhere else (a plain `toBlocksHtml()`) a Section renders as a box. Any new template that wants full width Sections should call `snippet('page-blocks', ...)` too.
- Design settings live inside the block, so on a multi-language site they're set per language.

### Buttons block

One or more call-to-action buttons anywhere in the content: `site/blueprints/blocks/buttons.yml` + `site/snippets/blocks/buttons.php`. It uses the same fields and markup as the hero's buttons (`fields/buttons.yml`, `snippets/buttons.php`). Buttons are left aligned on the page and centered inside a Section set to Center (`.block-buttons` in `main.css`). Colors feed daisyUI's `--btn-color`/`--btn-fg`, so hover shades are derived from them.

## SEO: meta tags, sitemap and robots.txt

Handled by `kirby-helpers`, configured in `site/config/config.php` under `'johannschopplich.helpers'`. (This replaces the earlier suggestion of `tobimori/kirby-seo`, which is more than a starter needs and paid at go-live.)

**Meta tags.** `header.php` outputs the canonical link, meta robots, meta description and Open Graph / Twitter Card tags via `$page->meta()`. Values come from each page's **SEO** tab:

| Field | Used for | If empty |
| --- | --- | --- |
| SEO title (`customTitle`) | `<title>` ("SEO title — Site title"), `og:title` | page title |
| Meta description (`description`) | search and social description (max 160 chars) | Site → SEO |
| Social sharing image (`thumbnail`) | `og:image` | Site → SEO |
| Search engines (`robots`) | `noindex` hides the page from results and from the sitemap | indexed |

- The field names are fixed by the plugin, so any new page blueprint should copy the SEO tab from `default.yml`.
- The error page is always `noindex`.

**`/sitemap.xml`** lists every published page (with language versions once multilingual), excluding the error page and anything set to `noindex`. To exclude a whole page type, add its template to `sitemap.exclude.templates` in `config.php`.

**`/robots.txt`** allows all crawlers and points to the sitemap.

## Theme customizer

A palette, fonts, corner radius and heading style that can be tried and set without touching code, while a project's design is being decided — then baked into `src/main.css` and removed, so the finished site carries none of it. It's two plugins:

- **`site/plugins/theme/` — stays.** The `theme-color` Panel field and `$field->toThemeColor()`, the light/dark switch and the heading variables. Content colors (hero, Section, Buttons, notice bar) store a palette role (`primary`, `base-200`, `neutral-content`, …) or a custom hex, and `toThemeColor()` turns them into `var(--color-primary)` or the hex, so they follow whatever palette `main.css` has. The field's swatches are read from the built `assets/css/main.css`. Overlay colors stay plain color fields, since they need transparency.
- **`site/plugins/theme-customizer/` — removable.** Everything else, in one folder: the `/customizer` page, the panel (plain JS/CSS served from the plugin's `assets/`, no build step), the 12 self-hosted fonts, the palette presets, Site → Design, the Save route and the Customize button. The base only has one line for it in `site.yml` (`design: tabs/theme-customizer`) and the `theme-customizer/*` snippet calls in `header.php`/`footer.php`, which print nothing when the plugin is gone.

### Using the customizer

`/customizer` is a virtual page served by the plugin (no `content/` folder, `noindex`, not in the sitemap): the site's own default layout with a hero and every block type and color role, in all languages (`showcase/<lang>.txt`; its Child pages block shows the first listed page with subpages). It opens from a **Customize** button at the bottom left of every page, shown to logged-in admins, or to everyone when *Site → Design → Customizer for visitors* is on; otherwise it's a 404. The panel offers:

- **Palettes** — 12 light and 6 dark presets (`palettes.json`); a light one also picks its dark partner. Every preset passes WCAG AA (4.5:1) on each text/background pair; after editing `palettes.json`, run `npm run check:palettes`.
- **Colors** — each of daisyUI's 12 roles, with live contrast ratios (text on background, surface and border tone, muted text at 70%, each `*-content` on its color) and an *Auto* button that picks the most readable text color. The math is `assets/contrast.js`.
- **Fonts** — body and headings (headings follow the body unless set): the system stack; 12 variable fonts (Fontsource woff2, latin, OFL, `assets/fonts/fonts.json`); any family on [Bunny Fonts](https://fonts.bunny.net) (checked when loaded); or font files uploaded in *Site → Design → Font files* (woff2/woff/ttf/otf, file blueprint `files/font`: family, weight or variable range, style, serif/sans fallback; empty fields are guessed from the filename).
- **Header** — sticky, width, menu position, light or dark background, language switcher (labels/flags/both, and the English and Portuguese flags) and the **light/dark switch**: the [header layout](#header-layout) options of Site → Header, previewed live. They belong to the core, so they stay when the customizer is removed (bake doesn't touch them).
- **Corners** (sharp/soft/round → `--radius-*`) and **heading style** (default/classic/editorial/compact → `--heading-weight`, `--heading-tracking`, `--heading-scale`).
- **Light/Dark** to preview either palette.

Changes apply instantly through `<style id="theme-preview">` (header options through the `<html>` attributes), and the preview is kept in Local Storage (`site-theme-preview`, re-applied before the first paint on every page), so it follows the visitor around the site until they press **Reset**, in the panel or on the Customize button. Visitors never change the site for anyone else. Admins get **Save**, which posts to `/theme/save` (admin only, CSRF-checked) and writes Site → Design for everyone; a palette failing a contrast check asks first. The saved theme is printed after `main.css` as a small `<style id="theme">` (only what differs), plus a Bunny `<link>` if needed. **Export CSS** shows the same theme as code.

### Baking it in and removing it

When the design is final:

```bash
composer theme:bake                # Site → Design → src/main.css, then clears Site → Design
npm run build
composer theme:bake -- --remove    # bake (if anything's left) and delete the customizer
npm run build
```

`theme:bake` writes the palette and corners into the `monochrome` theme block, the dark palette into `html[data-theme="dark"]`, the heading style into `:root`, and the fonts into `@theme` (`--font-sans`, `--font-heading`) with their `@font-face` rules between `/* Fonts, from composer theme:bake … */` markers. Font files go to `src/fonts/<family>/` (tracked) and Vite emits them to `assets/fonts/` (gitignored, deployed with the build): curated and uploaded files are copied, **Bunny fonts are downloaded** (latin and latin-ext subsets), so the finished site makes no third-party font requests. `--dry-run` shows what would change. `--remove` then deletes `site/plugins/theme-customizer/`, its line in `site.yml`, the snippet calls, and the `theme:bake`/`check:palettes` scripts. Afterwards, delete the Customizer page from the Features demo pages (if they're still there) and the `site-theme-preview` paragraph from the Cookie Policy. The core plugin and the content colors keep working unchanged.

To bring the customizer back into a project, copy the folder from this repo and re-add the `site.yml` line and the three snippet calls; it starts from whatever `main.css` has.

**Light/dark switch.** With *Site → Header → Light/dark switch* on, a sun/moon button (`theme/toggle.php`) sits in the header bar and the side panel. It follows the visitor's system setting until they choose; the choice is saved as `theme-mode` in Local Storage, and an inline `<head>` script sets `<html data-theme="dark">` before the first paint, so there's no flash. The dark palette is the `html[data-theme="dark"]` block in `main.css`. Off, the site is light only.

**Privacy.** `theme-mode` and `site-theme-preview` are Local Storage entries, not cookies; the placeholder Cookie Policy reminds editors to describe them. Bunny Fonts, while the customizer is in use, is a third-party request (EU-based, no tracking); baking makes it self-hosted. Only upload fonts whose license allows web use.

## Frontend build

The frontend uses [Tailwind CSS v4](https://tailwindcss.com) via the `@tailwindcss/vite` plugin. Source files live in `src/` and compile to `assets/` (gitignored, rebuilt on every deploy).

```bash
npm run dev     # watch mode, rebuilds on changes to src/, templates, snippets
npm run build   # production build → assets/css/, assets/js/ (and assets/fonts/ once a theme is baked)
```

- `src/main.css` — Tailwind and daisyUI entry point, the `monochrome` theme, `@theme`, type roles (`type-display`, `type-title`, …), `.content` block styles, Section and side panel styles
- `src/main.js` — entry point for JS behavior (the mobile side panel, notice bar and popup, light/dark switch)
- `site/snippets/header.php` / `site/snippets/footer.php` — shared page chrome, styled with Tailwind utility classes
- `site/templates/default.php` — default page template

**Cache busting:** `header.php` and `footer.php` append the file's modification time to `main.css` and `main.js` (`?v=…`), which changes with every `npm run build`. After a deploy, visitors get the new CSS and JS on their next page load, with no hard refresh, even when the server sends no caching headers.

### daisyUI

[daisyUI 5](https://daisyui.com) is a dev dependency, CSS only, loaded with `@plugin "daisyui"` in `main.css`.

- **Theming:** the built-in themes are off, and `main.css` defines one theme, `monochrome` (neutral grays, 0.25rem corners). To brand a client project, change its values there (or design it in the [customizer](#theme-customizer) and use *Export CSS*). Use its tokens in templates (`bg-base-100`, `text-base-content`, `border-base-300`, `btn-primary`), not Tailwind's `neutral-*`, so a new theme, a saved palette and dark mode apply everywhere.
- **Page width:** the container is `max-w-site mx-auto px-4 lg:px-8`, with `--container-site: 90rem` (1440px) in `@theme`. Change it there, not per template.
- **Class scanning:** `main.css` uses `source(none)` and scans only `site/**/*.php` and `src/**/*.js`, because daisyUI emits a whole component when its name appears as *any* word in a scanned file. For the same reason its `exclude:` list drops components whose names are ordinary words (`hero`, `footer`, `list`, `tab`, `toggle`, …). **To use an excluded component, remove it from `exclude:` first, or its classes silently do nothing.**

## Page transitions

Every navigation here is a normal full page load (Kirby renders server-side, there's no client-side router), so "page transitions" are done with CSS only — no JS, no new dependency:

- **Fallback fade-in** — `main { animation: page-fade-in .4s ease }` in `src/main.css` fades in only the `<main>` content on load. It's deliberately scoped to `<main>`, not `body`: animating the whole `<body>` would make the header/nav fade in and flash on every page change too. `#site-header` isn't part of this animation, so it renders immediately and never flashes.
- **Cross-document view transitions** — `@view-transition { navigation: auto; }` opts into the browser's native View Transitions API for same-origin navigations. Where supported, the browser cross-fades the whole old/new page automatically — a real fade-out-then-fade-in, not just the fade-in above. `#site-header` additionally gets `view-transition-name: site-header`, which tells the browser to treat it as a persistent element across the transition (matched by name between the outgoing and incoming page) instead of cross-fading it with everything else — since the header's markup is normally identical between pages, this reads as the header simply staying in place while only the content crossfades.
  - **Browser support**: Chromium browsers (Chrome/Edge) only, as of writing. Firefox and Safari don't recognize `@view-transition` yet and silently ignore it — those browsers just get the fallback fade-in above (nav still doesn't flash, but no fade-out).
- **Not done (yet)**: a JS page-transition library (e.g. [Swup](https://swup.js.org)) that intercepts internal link clicks, fetches the next page, and swaps only `<main>`'s content without a full reload — the header DOM node would never even reload. That would work identically in every browser (not just Chromium), but adds real complexity (handling back/forward navigation, re-running `main.js`'s mobile-menu logic after each swap, scroll restoration, updating `<title>`, etc.) that isn't justified yet. Revisit if cross-browser parity becomes a priority.

## Deploying to a live server

Two deploy scripts are included: `deploy-example.sh` pushes the site to a server with SSH access (e.g. a DreamHost VPS) via rsync and runs Composer there; `deploy-ftp-example.sh` is for hosts with FTP only (see [Deploying via FTP](#deploying-via-ftp-no-ssh)).

### First-time setup (local)

```bash
cp deploy-example.sh deploy.sh
chmod +x deploy.sh
```

Open `deploy.sh` and fill in your server details:

```bash
SSH_USER="your-user"
SSH_HOST="your-server.com"
REMOTE_PATH="/home/your-user/your-domain.com"
SSH_PORT=22
PHP_BIN="/usr/local/php83/bin/php"   # path to PHP on the server
COMPOSER_BIN="~/composer"            # path to Composer on the server
```

`deploy.sh` is gitignored — your credentials will never be committed.

### First-time setup (server)

`vendor/` and `kirby/` are never uploaded — Composer runs on the server after each deploy so dependencies are always built for the server's PHP version. You need Composer installed on the server once:

```bash
ssh your-user@your-server.com
curl -sS https://getcomposer.org/installer | php
mv composer.phar ~/composer
```

On **DreamHost** the default CLI `php` may differ from the web PHP version configured for the domain. Find the available binaries:

```bash
ls /usr/local/php*/bin/php
```

Then set `PHP_BIN` in `deploy.sh` to match the PHP version configured for the domain in the DreamHost panel (e.g. `/usr/local/php83/bin/php`).

Create `.env` with the real API keys in the site folder on the server (if the project uses any — see [Environment variables](#environment-variables-env)).

Also make sure Kirby's writable directories exist on the server (they are created automatically by the first deploy, but you can create them ahead of time):

```bash
mkdir -p ~/your-domain.com/site/cache ~/your-domain.com/site/sessions ~/your-domain.com/site/accounts
```

### Running a deploy

```bash
./deploy.sh
```

This will:
1. Run `npm run build` to compile CSS and JS
2. Upload all required files via rsync (only changed files are transferred)
3. Run `composer install` on the server to build `vendor/` and `kirby/`
4. Set correct write permissions on Kirby's data directories

### What is excluded from the upload

- `.git`, `.gitignore`, `README.md`, `CLAUDE.md`, `.claude/`, `node_modules/`, `src/`
- `vendor/`, `kirby/` — installed on the server via Composer
- every root-level `.sh` script (`/*.sh`) — `deploy.sh`/`deploy-ftp.sh` hold credentials and would otherwise be downloadable from the web root
- `.env`, `.env.example` — create `.env` on the server once instead
- `site/accounts`, `site/sessions`, `site/cache`

### Before the first deploy

- Make sure PHP 8.2+ is installed on the server with extensions: `mbstring`, `gd`, `curl`, `zip`, `intl`
- For Nginx servers, add a rewrite rule to route all requests through `index.php` (Apache/DreamHost is handled automatically via Kirby's `.htaccess`)
- Point the domain's web root at the project directory in the DreamHost panel
- Create `.env` on the server (by hand over SSH, or with `--with-env` via FTP)

### Deploying via FTP (no SSH)

For hosts with FTP access only, no SSH, rsync or Composer on the server. Requires `lftp` locally (`sudo apt install lftp` / `brew install lftp`).

```bash
cp deploy-ftp-example.sh deploy-ftp.sh
chmod +x deploy-ftp.sh
```

Fill in `FTP_USER`, `FTP_HOST`, `FTP_PORT`, `FTP_TLS`, `REMOTE_PATH` (the site root as seen from the FTP login, often not the absolute server path), and optionally `FTP_PASS` (leave empty to be prompted). `deploy-ftp.sh` is gitignored.

```bash
./deploy-ftp.sh                   # upload
./deploy-ftp.sh --dry-run         # preview what would be uploaded
./deploy-ftp.sh --with-env        # first deploy: also upload .env
./deploy-ftp.sh --with-accounts   # also upload site/accounts/
```

Unlike the SSH deploy, `vendor/`, `kirby/` and `site/plugins/` **are** uploaded, since Composer can't run on the server: the script runs `composer install --no-dev` locally first, so your local PHP must be compatible with the server's (see `php` in `composer.json`). Only files newer locally are uploaded (`--only-newer`), so content edited in the live Panel isn't overwritten by older local copies, and nothing is ever deleted on the server. Excluded: the same paths as the SSH deploy (except `vendor/`, `kirby/`, `site/plugins/`), plus `media/` (Kirby regenerates thumbnails on the server); `.env` unless `--with-env`, and `site/accounts/` unless `--with-accounts`.

## Project structure

```
content/        ← pages and uploaded files (includes legal/ placeholders, the 1_going-multilingual/ guide, the 2_custom-blocks/ and the 3_features/ pages)
src/            ← Tailwind CSS + JS source (compiles to assets/)
assets/icons/   ← social icon SVGs for the icon field, features/ for the Cards block (tracked in git)
assets/flags/   ← language switcher flags (flag-icons, MIT; tracked in git)
site/
  blueprints/
    blocks/     ← custom blocks (child-pages.yml, cards.yml, section.yml, buttons.yml)
    fields/     ← reusable field fragments (hero.yml, buttons.yml), pulled in via `extends:`
    sections/   ← sidebar fragments (display-children, nav-dropdown, card-fields)
    pages/      ← page blueprints (default.yml has the Content + Hero + SEO tabs)
    site.yml    ← Content (pages + site files)/Header/Notice & popup/Company info/Design/SEO tabs (site-wide hero, CTA, light/dark switch, notice bar, popup, socials, legal pages, theme customizer, SEO defaults)
  config/       ← config.php (plugins, SEO, block list; secrets come from .env)
  plugins/      ← custom plugins (blocks-html/, theme/ and the removable theme-customizer/, committed) and composer-managed ones (gitignored)
  templates/    ← PHP templates
  snippets/     ← reusable template partials (header, footer, hero, cta-button, breadcrumbs,
                  language-switcher, buttons, page-blocks, page-card, child-cards, placeholder,
                  feature-icon, notice-bar, site-popup, blocks/child-pages, blocks/cards,
                  blocks/section, blocks/buttons)
```

## Notes

- `vendor/` and `kirby/` are not committed — they are restored by `composer install`
- Never commit `site/accounts/`, `site/sessions/`, or `site/cache/`
- `deploy.sh`, `deploy-ftp.sh` and `.env` contain credentials and are gitignored — never commit them
