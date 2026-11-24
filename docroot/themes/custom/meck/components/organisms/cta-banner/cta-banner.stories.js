import cta from './cta-banner.twig';
import component from './cta-banner.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Banners/CTA banner',
  component: 'CTA banner',
  argTypes: controlArgs,
};

export const Default = (args) => cta({...args});
Default.args = {
  heading: '4',
  displayHeading: '4',
  title: "Look up your NC voter registration information!",
  bannerBgColor: "gradient-color-blue",
  button: {
    link: {
      url: '#',
      title: 'VOTER LOOKUP',
    },
    target: '_blank',
  },
};

