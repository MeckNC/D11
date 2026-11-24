module.exports = {
  stories: [
    '../components/**/*.stories.mdx',
    '../components/**/!(icon-fa-v2).stories.@(js|jsx|ts|tsx)',
  ],

  addons: [
    '@storybook/addon-a11y',
    '@storybook/addon-links',
    '@storybook/addon-essentials',
    '@storybook/addon-mdx-gfm'
  ],

  staticDirs: [
    '../dist',
    '../images',
    {
      from: '../images',
      to: 'images'
    }
  ],

  framework: {
    name: '@storybook/html-webpack5',
    options: {}
  },

  docs: {
    autodocs: true
  },

  // IDE container has ~3GB RAM; terser minification OOM-kills the build.
  webpackFinal: async (config) => {
    config.optimization = { ...config.optimization, minimize: false };
    return config;
  },
};
