// Theme customizer (site/plugins/theme-customizer). Builds the
// side panel from the JSON in #customizer-data, previews every change live
// by rewriting <style id="theme-preview">, and keeps the preview in Local
// Storage ("site-theme-preview") so it follows the visitor around the site:
// snippets/head.php re-applies it before the first paint on every page.
// Admins can Save it to Site → Design (POST /theme/save). Export gives the
// same theme as CSS for src/main.css. Its own styles (customizer.css) use
// fixed colors, so the panel stays readable whatever palette is previewed.
// A plain ES module served by Kirby from the plugin's assets (no build step).
// Kirby gives each plugin asset its own hashed folder, so contrast.js is
// imported by the URL snippets/panel.php passes, not by a relative path.

const STORAGE_KEY = 'site-theme-preview'
const dataEl = document.getElementById('customizer-data')
const panel = document.getElementById('customizer')

if (dataEl && panel) {
  const data = JSON.parse(dataEl.textContent)
  const { ROLES, isHex, checkPalette, bestContent, contrast, mix, AA } = await import(data.contrastUrl)
  const t = (key, vars = {}) => (data.i18n[key] ?? key).replace(/\{(\w+)\}/g, (_, name) => vars[name] ?? '')
  const root = document.documentElement

  // ---------------------------------------------------------------- state

  const clone = (value) => JSON.parse(JSON.stringify(value))
  const fromSaved = () => ({
    light: { ...data.defaults.light, ...data.saved.light },
    dark: { ...data.defaults.dark, ...data.saved.dark },
    heading: data.saved.heading,
    body: data.saved.body,
    radius: data.saved.radius in data.radius ? data.saved.radius : 'soft',
    scale: data.saved.scale in data.scales ? data.saved.scale : 'default',
    darkMode: data.saved.darkMode === true,
    header: { ...data.saved.header },
  })
  const readPreview = () => {
    try {
      const stored = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null')
      return stored?.v === 1 && stored.state ? stored.state : null
    } catch {
      return null
    }
  }
  const validState = (s) => s && ROLES.every((r) => isHex(s.light?.[r]) && isHex(s.dark?.[r])) && s.heading && s.body
  let state = validState(readPreview()) ? readPreview() : fromSaved()
  state.darkMode ??= data.saved.darkMode === true
  state.header = { ...data.saved.header, ...state.header }
  let mode = root.dataset.theme === 'dark' ? 'dark' : 'light'

  // ---------------------------------------------------------------- CSS

  const quote = (family) => `"${String(family).replace(/["\\<]/g, '')}"`
  const face = (family, file) => `@font-face{font-family:${quote(family)};font-style:${file.style === 'italic' ? 'italic' : 'normal'};font-weight:${/^\d{3}( \d{3})?$/.test(file.weight) ? file.weight : '400'};font-display:swap;src:url("${file.url}") format("${file.format || 'woff2'}")}`
  const bunnyUrl = (family) => `https://fonts.bunny.net/css?family=${family.trim().toLowerCase().replace(/\s+/g, '-')}:300,400,500,600,700,800,400i,700i&display=swap`
  const isFamilyName = (value) => /^[A-Za-z0-9][A-Za-z0-9 ]{0,60}$/.test(value || '')

  // The same rules as Theme::font() in PHP.
  const resolveFont = (font) => {
    const stacks = data.stacks
    switch (font?.source) {
      case 'system':
        return { stack: stacks['sans-serif'], faces: [], links: [] }
      case 'curated': {
        const f = data.fonts.curated.find((c) => c.slug === font.value)
        return f && { stack: `${quote(f.family)}, ${stacks[f.category]}`, faces: f.files.map((file) => face(f.family, file)), links: [] }
      }
      case 'upload': {
        const f = data.fonts.uploaded.find((u) => u.family === font.value)
        return f && { stack: `${quote(f.family)}, ${stacks[f.category] || stacks['sans-serif']}`, faces: f.files.map((file) => face(f.family, file)), links: [] }
      }
      case 'bunny':
        return isFamilyName(font.value) && { stack: `${quote(font.value)}, ${stacks['sans-serif']}`, faces: [], links: [bunnyUrl(font.value)] }
    }
    return null
  }

  // Unlike the saved theme (PHP prints only what differs from main.css), the
  // preview sets everything, so it fully replaces whatever is saved.
  const themeCss = (s, { forExport = false } = {}) => {
    const faces = []
    const links = []
    const vars = ROLES.map((role) => `--color-${role}:${s.light[role]}`)
    Object.entries(data.radius[s.radius]).forEach(([name, value]) => vars.push(`--radius-${name}:${value}`))
    Object.entries(data.scales[s.scale]).forEach(([name, value]) => vars.push(`--heading-${name}:${value}`))
    const body = resolveFont(s.body)
    vars.push(`--font-sans:${body ? body.stack : data.stacks['sans-serif']}`)
    const heading = s.heading.source === 'body' ? null : resolveFont(s.heading)
    vars.push(`--font-heading:${heading ? heading.stack : 'var(--font-sans)'}`)
    for (const f of [body, heading]) if (f) { faces.push(...f.faces); links.push(...f.links) }
    const dark = ROLES.map((role) => `--color-${role}:${s.dark[role]}`)
    if (forExport) return { faces: [...new Set(faces)], links: [...new Set(links)], vars, dark, body, heading }
    return {
      css: [...new Set(faces)].join('') + `:root{${vars.join(';')}}html[data-theme="dark"]{${dark.join(';')}}`,
      links: [...new Set(links)],
    }
  }

  const applied = new Set()
  const apply = () => {
    const { css, links } = themeCss(state)
    let style = document.getElementById('theme-preview')
    if (!style) {
      style = document.createElement('style')
      style.id = 'theme-preview'
      document.head.appendChild(style)
    }
    style.textContent = css
    links.forEach((href) => {
      if (applied.has(href) || document.querySelector(`link[href="${CSS.escape(href)}"]`)) return
      const link = document.createElement('link')
      link.rel = 'stylesheet'
      link.href = href
      document.head.appendChild(link)
      applied.add(href)
    })
    root.setAttribute('data-theme-preview', '')
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify({ v: 1, css, links, attrs: headerAttrs(state), flags: flagChoice(state), state }))
    } catch {}
  }

  // Header options as the <html> attributes main.css styles them by (the
  // same ones Base\Theme::headerAttributes() prints), and the flags picked
  // for English/Portuguese. snippets/head.php re-applies both on other pages.
  const headerAttrs = (s) => ({
    'data-header-sticky': s.header.sticky ? 'on' : 'off',
    'data-header-width': s.header.width,
    'data-header-layout': s.header.layout,
    'data-header-style': s.header.style,
    'data-lang-display': s.header.lang,
    'data-dark-switch': s.darkMode ? 'on' : 'off',
  })
  const flagChoice = (s) => ({ en: s.header.flagEn, pt: s.header.flagPt })
  const syncHeader = (s = state) => {
    Object.entries(headerAttrs(s)).forEach(([name, value]) => root.setAttribute(name, value))
    const flags = flagChoice(s)
    document.querySelectorAll('img[data-flag-lang]').forEach((img) => {
      const country = flags[img.dataset.flagLang]
      if (country) img.src = img.src.replace(/[a-z]{2}\.svg$/, `${country}.svg`)
    })
  }
  const clearPreview = () => {
    try { localStorage.removeItem(STORAGE_KEY) } catch {}
  }

  // ---------------------------------------------------------------- DOM helpers

  const h = (tag, attrs = {}, ...children) => {
    const el = document.createElement(tag)
    for (const [key, value] of Object.entries(attrs)) {
      if (value === false || value == null) continue
      if (key.startsWith('on')) el.addEventListener(key.slice(2), value)
      else if (key === 'class') el.className = value
      else if (key === 'style' && typeof value === 'object') Object.assign(el.style, value)
      else el.setAttribute(key, value === true ? '' : value)
    }
    el.append(...children.flat().filter((c) => c != null && c !== false))
    return el
  }
  const section = (title, ...children) => h('section', { class: 'tc-section' }, h('h3', { class: 'tc-heading' }, title), ...children)
  const segmented = (options, current, onPick, label) => h('div', { class: 'tc-segmented', role: 'group', 'aria-label': label },
    options.map(([value, text]) => h('button', {
      type: 'button', 'aria-pressed': String(value === current), onclick: () => onPick(value),
    }, text)))

  // ---------------------------------------------------------------- UI parts

  const palette = () => state[mode]
  const presetMatches = (preset) => ROLES.every((role) => palette()[role] === preset.colors[role])

  const pickPreset = (preset) => {
    state[mode] = { ...preset.colors }
    if (mode === 'light' && preset.dark) {
      const partner = data.presets.dark.find((p) => p.id === preset.dark)
      if (partner) state.dark = { ...partner.colors }
    }
    update()
  }

  const presetsView = () => h('div', { class: 'tc-presets' }, data.presets[mode].map((preset) => h('button', {
    type: 'button', class: 'tc-preset', 'aria-pressed': String(presetMatches(preset)), onclick: () => pickPreset(preset),
  },
  h('span', { class: 'tc-preset-strip', 'aria-hidden': 'true' },
    ['base-100', 'base-content', 'primary', 'secondary', 'accent', 'neutral'].map((role) => h('span', { style: { background: preset.colors[role] } }))),
  h('span', { class: 'tc-preset-name' }, preset.name))))

  const badge = (ratio) => h('span', { class: `tc-badge ${ratio >= AA ? 'is-pass' : 'is-fail'}`, title: t('contrastTitle') },
    `${ratio.toFixed(1)}:1 ${ratio >= AA ? 'AA' : '✗'}`)

  // While the native picker is being dragged ('input') only the preview and
  // this swatch update: re-rendering would remove the open picker. The panel
  // (badges, summary, presets) re-renders on 'change', when it closes.
  const colorInput = (role) => {
    const value = palette()[role]
    const set = (hex) => {
      if (!isHex(hex)) return false
      state[mode] = { ...palette(), [role]: hex.toLowerCase() }
      return true
    }
    const swatch = h('label', { class: 'tc-swatch', style: { background: value }, title: t(`role.${role}`) })
    const hexInput = h('input', {
      type: 'text', class: 'tc-hex', value, spellcheck: 'false', maxlength: '7', 'aria-label': `${t(`role.${role}`)} (hex)`,
      'data-role': role,
      onchange: (e) => (set(e.target.value) ? update({ keepFocus: true }) : (e.target.value = palette()[role])),
    })
    swatch.append(h('input', {
      type: 'color', value, 'aria-label': t(`role.${role}`),
      oninput: (e) => {
        if (!set(e.target.value)) return
        swatch.style.background = e.target.value
        hexInput.value = e.target.value
        apply()
      },
      onchange: () => update(),
    }))
    return h('div', { class: 'tc-color' }, swatch, hexInput)
  }

  const colorRow = (role, contentRole) => {
    const p = palette()
    const row = h('div', { class: 'tc-row' },
      h('div', { class: 'tc-row-label' }, t(`role.${role}`)),
      colorInput(role))
    if (contentRole) {
      const ratio = contrast(p[contentRole], p[role])
      row.append(h('div', { class: 'tc-row tc-row-sub' },
        h('div', { class: 'tc-row-label' }, t(`role.${contentRole}`), h('div', {}, badge(ratio))),
        colorInput(contentRole),
        h('button', {
          type: 'button', class: 'tc-link', title: t('autoTitle'),
          onclick: () => {
            state[mode] = { ...p, [contentRole]: bestContent(p[role], [p['base-content'], p['base-100']]) }
            update()
          },
        }, t('auto'))))
    }
    return row
  }

  const textRow = () => {
    const p = palette()
    return h('div', { class: 'tc-row' },
      h('div', { class: 'tc-row-label' }, t('role.base-content')),
      colorInput('base-content'),
      h('div', { class: 'tc-badges' },
        h('span', { class: 'tc-badge-label' }, t('onBackground')), badge(contrast(p['base-content'], p['base-100'])),
        h('span', { class: 'tc-badge-label' }, t('muted')), badge(contrast(mix(p['base-content'], p['base-100'], 0.7), p['base-100']))))
  }

  const summary = () => {
    const results = checkPalette(palette())
    const failing = results.filter((r) => !r.pass)
    return h('p', { class: `tc-summary ${failing.length ? 'is-fail' : 'is-pass'}`, role: 'status' },
      failing.length
        ? t('someFail', { n: failing.length, total: results.length, list: failing.map((r) => t(`pair.${r.id}`)).join(', ') })
        : t('allPass', { n: results.length }))
  }

  // Font picker: one select per role; "Bunny Fonts…" reveals a name field.
  const fontPicker = (key) => {
    const font = state[key]
    const options = []
    if (key === 'heading') options.push(h('option', { value: 'body', selected: font.source === 'body' }, t('sameAsBody')))
    options.push(h('option', { value: 'system', selected: font.source === 'system' }, t('systemFont')))
    options.push(h('optgroup', { label: t('curated') }, data.fonts.curated.map((f) => h('option', {
      value: `curated:${f.slug}`, selected: font.source === 'curated' && font.value === f.slug,
    }, `${f.family} · ${t(`category.${f.category}`)}`))))
    if (data.fonts.uploaded.length) {
      options.push(h('optgroup', { label: t('uploaded') }, data.fonts.uploaded.map((f) => h('option', {
        value: `upload:${f.family}`, selected: font.source === 'upload' && font.value === f.family,
      }, f.family))))
    }
    options.push(h('option', { value: 'bunny', selected: font.source === 'bunny' }, t('bunny')))

    const status = h('p', { class: 'tc-note', role: 'status' })
    const nameInput = h('input', {
      type: 'text', class: 'tc-input', value: font.source === 'bunny' ? font.value : '', placeholder: t('bunnyPlaceholder'),
      'aria-label': t('bunny'),
    })
    const load = async () => {
      const name = nameInput.value.trim()
      if (!isFamilyName(name)) {
        status.textContent = t('bunnyInvalid')
        return
      }
      status.textContent = t('loading')
      try {
        const css = await (await fetch(bunnyUrl(name))).text()
        if (!css.includes('@font-face')) {
          status.textContent = t('bunnyNotFound', { name })
          return
        }
      } catch {
        status.textContent = t('bunnyNotFound', { name })
        return
      }
      state[key] = { source: 'bunny', value: name }
      update()
    }
    const bunny = h('div', { class: 'tc-bunny', hidden: font.source !== 'bunny' },
      h('div', { class: 'tc-inline' }, nameInput, h('button', { type: 'button', class: 'tc-button', onclick: load }, t('load'))),
      h('p', { class: 'tc-note' }, t('bunnyNote')),
      status)
    nameInput.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); load() } })

    const select = h('select', {
      class: 'tc-input', 'aria-label': t(`${key}Font`),
      onchange: (e) => {
        const [source, ...rest] = e.target.value.split(':')
        if (source === 'bunny') {
          bunny.hidden = false
          nameInput.focus()
          return
        }
        state[key] = { source, value: rest.join(':') }
        update()
      },
    }, options)
    return h('div', { class: 'tc-field' }, h('label', { class: 'tc-row-label' }, t(`${key}Font`)), select, bunny)
  }

  // Header options. Saved with Save into Site → Header (they stay when the
  // customizer is removed).
  const setHeader = (key, value) => {
    state.header = { ...state.header, [key]: value }
    update()
  }
  const check = (checked, label, note, onChange) => h('label', { class: 'tc-check' },
    h('input', { type: 'checkbox', checked, onchange: (e) => onChange(e.target.checked) }),
    h('span', {}, h('span', { class: 'tc-row-label' }, label), h('span', { class: 'tc-note' }, note)))
  const field = (label, control) => h('div', { class: 'tc-field' }, h('span', { class: 'tc-row-label' }, label), control)
  const headerControls = () => {
    const options = (key) => data.header[key].map((value) => [value, t(`${key}.${value}`)])
    const controls = [
      check(state.header.sticky, t('sticky'), t('stickyHelp'), (value) => setHeader('sticky', value)),
      check(state.darkMode, t('darkSwitch'), t('darkSwitchHelp'), (value) => { state.darkMode = value; update() }),
      field(t('width'), segmented(options('width'), state.header.width, (value) => setHeader('width', value), t('width'))),
      field(t('layout'), segmented(options('layout'), state.header.layout, (value) => setHeader('layout', value), t('layout'))),
      field(t('style'), segmented(options('style'), state.header.style, (value) => setHeader('style', value), t('style'))),
    ]
    if (data.languages.length > 1) {
      controls.push(field(t('lang'), segmented(options('lang'), state.header.lang, (value) => setHeader('lang', value), t('lang'))))
      if (state.header.lang !== 'labels') {
        if (data.languages.includes('en')) controls.push(field(t('flagEn'), segmented(options('flagEn'), state.header.flagEn, (value) => setHeader('flagEn', value), t('flagEn'))))
        if (data.languages.includes('pt')) controls.push(field(t('flagPt'), segmented(options('flagPt'), state.header.flagPt, (value) => setHeader('flagPt', value), t('flagPt'))))
      }
    }
    controls.push(h('p', { class: 'tc-note' }, t('headerNote')))
    return controls
  }

  // ---------------------------------------------------------------- export, save

  const exportCss = () => {
    const x = themeCss(state, { forExport: true })
    const local = (css) => css.replace(new RegExp(location.origin.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), '')
    const lines = [
      `/* ${t('exportComment')} */`,
      '',
      '/* 1. src/main.css, inside @plugin "daisyui/theme" { name: "monochrome"; … } */',
      ...x.vars.filter((v) => v.startsWith('--color-') || v.startsWith('--radius-')).map((v) => `  ${v};`),
      '',
      '/* 2. src/main.css, replacing the html[data-theme="dark"] block */',
      'html[data-theme="dark"] {',
      '  color-scheme: dark;',
      ...x.dark.map((v) => `  ${v};`),
      '}',
      '',
      '/* 3. Fonts and heading style */',
      ...x.links.map((href) => `@import url("${href}"); /* ${t('exportImport')} */`),
      ...x.faces.map(local),
      '@theme {',
      ...x.vars.filter((v) => v.startsWith('--font-')).map((v) => `  ${v.replace(':', ': ')};`),
      '}',
      ':root {',
      ...x.vars.filter((v) => v.startsWith('--heading-')).map((v) => `  ${v.replace(':', ': ')};`),
      '}',
    ]
    const textarea = h('textarea', { class: 'tc-code', readonly: true, rows: '18', spellcheck: 'false' })
    textarea.value = lines.join('\n')
    const copyButton = h('button', {
      type: 'button', class: 'tc-button is-primary',
      onclick: async () => {
        try {
          await navigator.clipboard.writeText(textarea.value)
        } catch {
          textarea.select()
          document.execCommand('copy')
        }
        copyButton.textContent = t('copied')
      },
    }, t('copy'))
    const dialog = h('dialog', { class: 'tc-dialog', 'aria-label': t('export') },
      h('h3', { class: 'tc-heading' }, t('export')),
      h('p', { class: 'tc-note' }, t('exportHelp')),
      textarea,
      h('div', { class: 'tc-inline tc-end' },
        h('button', { type: 'button', class: 'tc-button', onclick: () => dialog.close() }, t('close')),
        copyButton))
    dialog.addEventListener('close', () => dialog.remove())
    document.body.append(dialog)
    dialog.showModal()
  }

  const save = async (button, message) => {
    const failing = ['light', 'dark'].flatMap((m) => checkPalette(state[m]).filter((r) => !r.pass))
    if (failing.length && !window.confirm(t('confirmFail'))) return
    button.disabled = true
    message.textContent = t('saving')
    try {
      const response = await fetch(data.saveUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: data.csrf, state }),
      })
      const result = await response.json().catch(() => ({}))
      if (!response.ok) throw new Error(result.error || response.status)
      data.saved = clone({ ...state, customizer: data.saved.customizer })
      clearPreview()
      message.textContent = t('saved')
    } catch (error) {
      message.textContent = t('saveError', { error: error.message })
    } finally {
      button.disabled = false
    }
  }

  // ---------------------------------------------------------------- render

  // Every change rebuilds the panel; keep the body's scroll position, or it
  // would jump back to the top after each pick.
  const render = () => {
    const scrollTop = panel.querySelector('.tc-body')?.scrollTop ?? 0
    build()
    const body = panel.querySelector('.tc-body')
    if (body) body.scrollTop = scrollTop
  }

  const build = () => {
    const message = h('p', { class: 'tc-note', role: 'status' })
    const isDirty = JSON.stringify(state) !== JSON.stringify(fromSaved())
    const saveButton = data.admin && h('button', { type: 'button', class: 'tc-button is-primary', onclick: (e) => save(e.currentTarget, message) }, t('save'))

    panel.replaceChildren(
      h('header', { class: 'tc-top' },
        h('button', {
          type: 'button', class: 'tc-title', 'aria-expanded': String(panel.classList.contains('is-open')),
          onclick: () => {
            panel.classList.toggle('is-open')
            render()
          },
        }, h('span', {}, t('title')), h('span', { class: 'tc-chevron', 'aria-hidden': 'true' }, '▴')),
        segmented([['light', t('light')], ['dark', t('dark')]], mode, (value) => {
          mode = value
          root.dataset.theme = value
          render()
        }, t('mode'))),
      h('div', { class: 'tc-body' },
        h('p', { class: 'tc-note' }, data.admin ? t('introAdmin') : t('introVisitor')),
        section(t('palettes'), presetsView()),
        section(t('colors'),
          colorRow('base-100'),
          colorRow('base-200'),
          colorRow('base-300'),
          textRow(),
          colorRow('primary', 'primary-content'),
          colorRow('secondary', 'secondary-content'),
          colorRow('accent', 'accent-content'),
          colorRow('neutral', 'neutral-content'),
          summary()),
        section(t('fonts'), fontPicker('body'), fontPicker('heading')),
        section(t('header'), ...headerControls()),
        section(t('shape'),
          h('div', { class: 'tc-field' }, h('span', { class: 'tc-row-label' }, t('radius')),
            segmented(Object.keys(data.radius).map((key) => [key, t(`radius.${key}`)]), state.radius, (value) => { state.radius = value; update() }, t('radius'))),
          h('div', { class: 'tc-field' }, h('span', { class: 'tc-row-label' }, t('headingStyle')),
            segmented(Object.keys(data.scales).map((key) => [key, t(`scale.${key}`)]), state.scale, (value) => { state.scale = value; update() }, t('headingStyle'))))),
      h('footer', { class: 'tc-actions' },
        h('div', { class: 'tc-inline' },
          h('button', {
            type: 'button', class: 'tc-button', disabled: !isDirty && !readPreview(), title: t('resetTitle'),
            onclick: () => {
              state = fromSaved()
              syncHeader()
              clearPreview()
              document.getElementById('theme-preview')?.remove()
              root.removeAttribute('data-theme-preview')
              render()
            },
          }, t('reset')),
          h('button', { type: 'button', class: 'tc-button', onclick: exportCss }, t('export')),
          saveButton),
        message))
  }

  // Re-render after a change; keep the caret in a hex field being typed in.
  const update = ({ keepFocus = false } = {}) => {
    const focused = keepFocus && document.activeElement?.dataset?.role
    syncHeader()
    apply()
    render()
    if (focused) panel.querySelector(`.tc-hex[data-role="${focused}"]`)?.focus()
  }

  root.classList.add('has-customizer')
  if (window.matchMedia('(min-width: 64rem)').matches) panel.classList.add('is-open')
  if (readPreview()) apply()
  syncHeader()
  render()
}
