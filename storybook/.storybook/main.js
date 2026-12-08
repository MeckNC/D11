/** Mecklenburg County D11 Storybook (replaces the D9 "meck" theme Storybook, Dec. 8, 2026). */
export default {
  stories: ['../stories/**/*.mdx', '../stories/**/*.stories.js'],
  addons: ['@storybook/addon-essentials', '@storybook/addon-a11y'],
  staticDirs: ['../static'],
  framework: { name: '@storybook/html-vite', options: {} },
  docs: { autodocs: false },
  core: { disableTelemetry: true },
  // Served from /storybook/ on the D11 sites.
  viteFinal: async (config) => ({ ...config, base: './' }),
};
