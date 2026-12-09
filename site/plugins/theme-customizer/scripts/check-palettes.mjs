// Fails when a preset palette in palettes.json
// misses WCAG AA (4.5:1) on any text pair, so a preset can never ship
// unreadable. Run with `npm run check:palettes` after editing palettes.json.
import { readFileSync } from 'node:fs'
import { ROLES, isHex, checkPalette } from '../assets/contrast.js'

const presets = JSON.parse(readFileSync(new URL('../palettes.json', import.meta.url)))
const ids = new Set([...presets.light, ...presets.dark].map((p) => p.id))
let failed = 0

for (const [mode, list] of Object.entries(presets)) {
  for (const palette of list) {
    const problems = []
    for (const role of ROLES) if (!isHex(palette.colors[role])) problems.push(`${role} is not #rrggbb`)
    if (palette.dark && !ids.has(palette.dark)) problems.push(`dark partner "${palette.dark}" doesn't exist`)
    if (!problems.length) {
      for (const r of checkPalette(palette.colors)) if (!r.pass) problems.push(`${r.label} ${r.ratio.toFixed(2)}:1`)
    }
    if (problems.length) {
      failed++
      console.error(`✗ ${mode}/${palette.id}: ${problems.join(', ')}`)
    }
  }
}
if (failed) {
  console.error(`${failed} palette(s) fail WCAG AA.`)
  process.exit(1)
}
console.log(`✓ ${ids.size} palettes pass WCAG AA`)
