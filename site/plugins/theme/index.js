// Panel side of the theme-color field (index.php). Swatches for the theme's
// color roles, a custom color picker and a clear button. Stores the role
// name ("primary") or the custom #rrggbb. Plain Vue options with template
// strings: the Panel ships Vue with its template compiler, so no build step.
const ROLE_LABELS = {
  'base-100': 'Background', 'base-200': 'Surface', 'base-300': 'Border tone', 'base-content': 'Text',
  primary: 'Primary', 'primary-content': 'Text on primary',
  secondary: 'Secondary', 'secondary-content': 'Text on secondary',
  accent: 'Accent', 'accent-content': 'Text on accent',
  neutral: 'Neutral', 'neutral-content': 'Text on neutral',
}
const roleLabel = (value) => ROLE_LABELS[value] || value || ''
const isHex = (value) => /^#[0-9a-f]{3,8}$/i.test(value || '')

panel.plugin('base/theme', {
  fields: {
    'theme-color': {
      props: {
        label: String, help: String, name: String, type: String,
        disabled: Boolean, required: Boolean,
        value: String, placeholder: String,
        swatches: { type: Array, default: () => [] },
      },
      computed: {
        isCustom() { return isHex(this.value) },
        current() {
          if (!this.value) return this.placeholder || 'Default'
          return this.isCustom ? `Custom ${this.value}` : roleLabel(this.value)
        },
      },
      methods: {
        // Not named "label": that's the field's label prop.
        roleLabel,
        pick(value) { this.$emit('input', value) },
      },
      template: `
        <k-field v-bind="$props" class="k-theme-color-field">
          <div class="ktc">
            <button v-for="s in swatches" :key="s.role" type="button" class="ktc-swatch"
              :class="{ 'is-selected': value === s.role }" :style="{ background: s.hex }"
              :title="roleLabel(s.role)" :aria-label="roleLabel(s.role)" :aria-pressed="value === s.role ? 'true' : 'false'"
              :disabled="disabled" @click="pick(s.role)"></button>
            <label class="ktc-swatch ktc-custom" :class="{ 'is-selected': isCustom }" :style="isCustom ? { background: value } : {}" title="Custom color">
              <input type="color" :value="isCustom ? value.slice(0, 7) : '#888888'" :disabled="disabled" aria-label="Custom color" @input="pick($event.target.value)">
            </label>
            <button v-if="value && !disabled" type="button" class="ktc-clear" title="Clear" aria-label="Clear" @click="pick('')">×</button>
          </div>
          <p class="ktc-current">{{ current }}</p>
        </k-field>`,
    },
  },
  components: {
    // How the value shows in a structure table (the buttons' columns).
    'k-theme-color-field-preview': {
      props: { value: String, column: Object, field: Object },
      computed: {
        isHexValue() { return isHex(this.value) },
        hex() {
          if (isHex(this.value)) return this.value
          return (this.field?.swatches || []).find((s) => s.role === this.value)?.hex
        },
      },
      methods: { roleLabel },
      template: `
        <div class="k-theme-color-field-preview">
          <span v-if="value" class="ktc-dot" :style="{ background: hex }"></span>
          <span>{{ isHexValue ? value : roleLabel(value) }}</span>
        </div>`,
    },
  },
})
