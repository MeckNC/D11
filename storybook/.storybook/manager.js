import { addons } from '@storybook/manager-api';
import { create } from '@storybook/theming/create';

addons.setConfig({
  theme: create({
    base: 'light',
    brandTitle: 'Mecklenburg County · D11 components',
    brandUrl: '/',
    brandTarget: '_self',
    colorPrimary: '#001E62',
    colorSecondary: '#2058CA',
    fontBase: 'Roboto, "Helvetica Neue", Arial, sans-serif',
  }),
});
