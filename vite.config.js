import { defineConfig } from 'vite'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig(({ mode }) => ({
  base: '/assets/',
  plugins: [tailwindcss()],
  build: {
    watch: mode === 'development' ? {
      include: ['src/**', 'site/templates/**/*.php', 'site/snippets/**/*.php'],
    } : null,
    outDir: 'assets',
    emptyOutDir: false,
    rollupOptions: {
      input: 'src/main.js',
      output: {
        entryFileNames: 'js/[name].js',
        chunkFileNames: 'js/[name].js',
        // Fonts referenced from main.css (src/fonts/, written by
        // composer theme:bake) → assets/fonts/; anything else by extension.
        assetFileNames: (asset) => /\.(woff2?|ttf|otf)$/i.test(asset.names?.[0] ?? '')
          ? 'fonts/[name].[ext]'
          : '[ext]/[name].[ext]',
      },
    },
  },
}))
