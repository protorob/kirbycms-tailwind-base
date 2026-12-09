# Theme customizer (removable)

Try palettes, fonts, corners and heading styles on `/customizer`, save them in
Site → Design, and bake them into `src/main.css` once the design is final.
Needs the core `site/plugins/theme/` plugin, which stays.

```bash
composer theme:bake -- --dry-run   # what would change
composer theme:bake                # Site → Design → src/main.css (+ src/fonts/)
composer theme:bake -- --remove    # …and delete this plugin and its hooks
npm run build
npm run check:palettes             # after editing palettes.json
```

Hooks into the base (removed by `--remove`):

- `site/blueprints/site.yml`: `design: tabs/theme-customizer`
- `site/snippets/header.php`: `snippet('theme-customizer/head')`
- `site/snippets/footer.php`: `snippet('theme-customizer/launcher')`, `snippet('theme-customizer/panel')`
- `composer.json` `theme:bake`, `package.json` `check:palettes`

Fonts in `assets/fonts/` are open source (SIL OFL, licenses alongside),
from Fontsource. Full docs: the project README's "Theme customizer".
