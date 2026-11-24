/**
 * Copies the Font Awesome Pro web-font CSS and .woff2 files from the
 * installed @fortawesome/fontawesome-pro npm package into dist/fontawesome/,
 * so the theme serves them itself (no Kit, no CDN).
 *
 * Output keeps the package's css/ + webfonts/ layout, so the relative
 * url("../webfonts/...") references inside the CSS keep working.
 */
const fs = require('fs');
const path = require('path');

const PLUGIN_NAME = 'FontAwesomeAssetsWebpackPlugin';

class FontAwesomeAssetsWebpackPlugin {
  constructor(options = {}) {
    this.packageDir = options.packageDir
      || path.dirname(require.resolve('@fortawesome/fontawesome-pro/package.json'));
    this.outputDir = options.outputDir || 'fontawesome';
    this.css = options.css || [];
    this.webfonts = options.webfonts || [];
  }

  apply(compiler) {
    const { webpack } = compiler;
    const { RawSource } = webpack.sources;

    compiler.hooks.thisCompilation.tap(PLUGIN_NAME, (compilation) => {
      compilation.hooks.processAssets.tap(
        { name: PLUGIN_NAME, stage: webpack.Compilation.PROCESS_ASSETS_STAGE_ADDITIONAL },
        () => {
          const files = [
            ...this.css.map((f) => `css/${f}`),
            ...this.webfonts.map((f) => `webfonts/${f}`),
          ];
          files.forEach((rel) => {
            const src = path.join(this.packageDir, rel);
            if (!fs.existsSync(src)) {
              compilation.errors.push(new Error(`${PLUGIN_NAME}: missing ${src}`));
              return;
            }
            compilation.fileDependencies.add(src);
            compilation.emitAsset(`${this.outputDir}/${rel}`, new RawSource(fs.readFileSync(src)));
          });
        },
      );
    });
  }
}

module.exports = FontAwesomeAssetsWebpackPlugin;
