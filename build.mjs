// Bundles js/src/index.js into the file Drupal loads. 'ckeditor5' resolves to the CKEditor5 global of Drupal's own build.
import { build } from 'esbuild'

await build({
  entryPoints: ['js/src/index.js'],
  bundle: true,
  format: 'iife',
  globalName: '__aiDetector',
  minify: true,
  outfile: 'js/build/aiDetector.js',
  footer: { js: 'window.CKEditor5=window.CKEditor5||{};window.CKEditor5.aiDetector=__aiDetector;' },
  plugins: [{
    name: 'drupal-ckeditor5',
    setup(b) {
      b.onResolve({ filter: /^ckeditor5$/ }, () => ({ path: 'ckeditor5', namespace: 'drupal-ck' }))
      b.onLoad({ filter: /.*/, namespace: 'drupal-ck' }, () => ({
        contents: 'const c = window.CKEditor5; export const Plugin = c.core.Plugin, Command = c.core.Command, ButtonView = c.ui.ButtonView',
        loader: 'js',
      }))
    },
  }],
})
