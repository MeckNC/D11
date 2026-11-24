// Documentation on theming Storybook: https://storybook.js.org/docs/configurations/theming/

import { create } from '@storybook/theming/create';
import logo from '../images/mecknc_logo_seal.svg';

export default create({
  base: 'light',
  brandTitle: 'Mecklenburg - Datum',
  brandUrl: '#',
  brandImage: logo,
});
