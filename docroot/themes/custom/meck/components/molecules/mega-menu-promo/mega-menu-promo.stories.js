import mega_menu_promo from './mega-menu-promo.twig';
import component from './mega-menu-promo.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/568x414.png';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Building blocks/Molecules/Mega menu promo',
  component: 'Mega-menu-promo',
  argTypes: controlArgs,
};

export const MegaMenuPromo = (args) => mega_menu_promo({...args});
MegaMenuPromo.args = {
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  text: '<p><a class="usa-link" href="#">Learn more by clicking here</a></p>',
};
