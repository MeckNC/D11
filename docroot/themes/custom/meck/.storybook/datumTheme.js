// Documentation on theming Storybook: https://storybook.js.org/docs/configurations/theming/

import { create } from '@storybook/theming/create';
import logo from '../images/logo.png';

export default create({
  base: 'light',
  brandTitle: 'Datum',
  brandUrl: '/',
  brandImage: logo,
});
