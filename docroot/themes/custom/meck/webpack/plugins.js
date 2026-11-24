/* eslint-disable no-underscore-dangle */
const path = require('path');
const webpack = require('webpack');
const { CleanWebpackPlugin } = require('clean-webpack-plugin');
const _MiniCssExtractPlugin = require('mini-css-extract-plugin');
const _ImageminPlugin = require('imagemin-webpack-plugin').default;
const _SpriteLoaderPlugin = require('svg-sprite-loader/plugin');
const glob = require('glob');
const _MergeComponentJsonWebpackPlugin = require('./plugins/MergeComponentJsonWebpackPlugin');
const _FontAwesomeAssetsWebpackPlugin = require('./plugins/FontAwesomeAssetsWebpackPlugin');

const imagePath = path.resolve(__dirname, '../images');

const MergeComponentJsonWebpackPlugin = new _MergeComponentJsonWebpackPlugin({
  "output": {
    "groupBy": [
      {
        "pattern": "./components/**/*.component.js",
        "fileName": "./components.json"
      },
      {
        "pattern": "./components/**/*.section.js",
        "fileName": "./sections.json"
      },
    ]
  },
});

const MiniCssExtractPlugin = new _MiniCssExtractPlugin({
  filename: 'style.css',
  chunkFilename: '[id].css',
});

const ImageminPlugin = new _ImageminPlugin({
  disable: process.env.NODE_ENV !== 'production',
  externalImages: {
    context: imagePath,
    sources: glob.sync(path.resolve(imagePath, '**/*.{png,jpg,gif,svg}')),
    destination: imagePath,
  },
});

const SpriteLoaderPlugin = new _SpriteLoaderPlugin({
  plainSprite: true,
});

const ProgressPlugin = new webpack.ProgressPlugin();

// Font Awesome Pro web fonts, served from dist/fontawesome/ (see meck/icon-fa).
// Only the styles the icon components offer: solid, regular, light, thin,
// duotone and brands.
const FontAwesomeAssetsWebpackPlugin = new _FontAwesomeAssetsWebpackPlugin({
  css: [
    'fontawesome.min.css',
    'solid.min.css',
    'regular.min.css',
    'light.min.css',
    'thin.min.css',
    'duotone.min.css',
    'brands.min.css',
  ],
  webfonts: [
    'fa-solid-900.woff2',
    'fa-regular-400.woff2',
    'fa-light-300.woff2',
    'fa-thin-100.woff2',
    'fa-duotone-900.woff2',
    'fa-brands-400.woff2',
  ],
});

module.exports = {
  MergeComponentJsonWebpackPlugin,
  FontAwesomeAssetsWebpackPlugin,
  ProgressPlugin,
  MiniCssExtractPlugin,
  ImageminPlugin,
  SpriteLoaderPlugin,
  CleanWebpackPlugin: new CleanWebpackPlugin({
    cleanOnceBeforeBuildPatterns: ['!*.{png,jpg,gif,svg}'],
    cleanAfterEveryBuildPatterns: ['remove/**', '!js', '!*.{png,jpg,gif,svg}'],
  }),
};
