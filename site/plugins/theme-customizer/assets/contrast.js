// WCAG 2.x contrast helpers, shared by the customizer (src/customizer.js) and
// the build-time preset check (scripts/check-palettes.mjs). Colors are
// #rrggbb strings.

export const ROLES = [
  'base-100', 'base-200', 'base-300', 'base-content',
  'primary', 'primary-content',
  'secondary', 'secondary-content',
  'accent', 'accent-content',
  'neutral', 'neutral-content',
]

export const isHex = (value) => typeof value === 'string' && /^#[0-9a-f]{6}$/i.test(value)

const toRgb = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
const toHex = (rgb) => '#' + rgb.map((c) => Math.round(Math.min(1, Math.max(0, c)) * 255).toString(16).padStart(2, '0')).join('')

const linear = (c) => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4)
const gamma = (c) => (c <= 0.0031308 ? c * 12.92 : 1.055 * c ** (1 / 2.4) - 0.055)

export const luminance = (hex) => {
  const [r, g, b] = toRgb(hex).map(linear)
  return 0.2126 * r + 0.7152 * g + 0.0722 * b
}

export const contrast = (a, b) => {
  const [hi, lo] = [luminance(a), luminance(b)].sort((x, y) => y - x)
  return (hi + 0.05) / (lo + 0.05)
}

// color-mix(in oklab, fg <amount>, bg), which is what Tailwind's
// text-base-content/70 compiles to on a solid background.
const toOklab = (hex) => {
  const [r, g, b] = toRgb(hex).map(linear)
  const l = Math.cbrt(0.4122214708 * r + 0.5363325363 * g + 0.0514459929 * b)
  const m = Math.cbrt(0.2119034982 * r + 0.6806995451 * g + 0.1073969566 * b)
  const s = Math.cbrt(0.0883024619 * r + 0.2817188376 * g + 0.6299787005 * b)
  return [
    0.2104542553 * l + 0.793617785 * m - 0.0040720468 * s,
    1.9779984951 * l - 2.428592205 * m + 0.4505937099 * s,
    0.0259040371 * l + 0.7827717662 * m - 0.808675766 * s,
  ]
}
const fromOklab = ([L, A, B]) => {
  const l = (L + 0.3963377774 * A + 0.2158037573 * B) ** 3
  const m = (L - 0.1055613458 * A - 0.0638541728 * B) ** 3
  const s = (L - 0.0894841775 * A - 1.291485548 * B) ** 3
  return toHex([
    4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s,
    -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s,
    -0.0041960863 * l - 0.7034186147 * m + 1.707614701 * s,
  ].map(gamma))
}
export const mix = (fg, bg, amount) => {
  const a = toOklab(fg)
  const b = toOklab(bg)
  return fromOklab(a.map((v, i) => v * amount + b[i] * (1 - amount)))
}

// Text/background pairs every palette is checked on. `muted` is the 70%
// text used for excerpts, card text, breadcrumbs and the footer.
export const PAIRS = [
  { id: 'text', fg: 'base-content', bg: 'base-100', label: 'Text' },
  { id: 'text-200', fg: 'base-content', bg: 'base-200', label: 'Text on surface' },
  { id: 'text-300', fg: 'base-content', bg: 'base-300', label: 'Text on border tone' },
  { id: 'muted', fg: 'base-content', bg: 'base-100', amount: 0.7, label: 'Muted text' },
  { id: 'primary', fg: 'primary-content', bg: 'primary', label: 'Primary' },
  { id: 'secondary', fg: 'secondary-content', bg: 'secondary', label: 'Secondary' },
  { id: 'accent', fg: 'accent-content', bg: 'accent', label: 'Accent' },
  { id: 'neutral', fg: 'neutral-content', bg: 'neutral', label: 'Neutral' },
]

export const AA = 4.5

export const checkPalette = (colors) => PAIRS.map((pair) => {
  const bg = colors[pair.bg]
  const fg = pair.amount ? mix(colors[pair.fg], bg, pair.amount) : colors[pair.fg]
  const ratio = contrast(fg, bg)
  return { ...pair, ratio, pass: ratio >= AA }
})

// The more readable of the palette's own text and background colors, then
// black/white, for a "-content" role on the given background.
export const bestContent = (bg, candidates = []) => [...candidates, '#ffffff', '#000000']
  .filter(isHex)
  .reduce((best, c) => (contrast(c, bg) >= AA && !best ? c : best), null)
  ?? (contrast('#ffffff', bg) >= contrast('#000000', bg) ? '#ffffff' : '#000000')
