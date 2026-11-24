import socialMediaIconsTwig from './social-media-icons.twig';
import component from './social-media-icons.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Building blocks/Social media icons',
  component: 'Social media icons',
  argTypes: controlArgs,
};

export const socialMediaIcons = (args) => socialMediaIconsTwig({...args});
socialMediaIcons.args = {
  title: 'Follow Us',
  highlight: 'secondary-color-blue',
  align: 'right',
  social: [
    {
      icon: 'facebook-f',
      url: '#',
    },
    {
      icon: 'twitter',
      url: '#',
    },
    {
      icon: 'linkedin-in',
      url: '#',
    },
  ],
};

export const socialMediaIconsLeft = (args) => socialMediaIconsTwig({...args});
socialMediaIconsLeft.args = {
  title: 'Follow Us',
  highlight: 'secondary-color-blue',
  align: 'left',
  social: [
    {
      icon: 'facebook-f',
      url: '#',
    },
    {
      icon: 'twitter',
      url: '#',
    },
    {
      icon: 'linkedin-in',
      url: '#',
    },
  ],
};

export const socialMediaIconsRight = (args) => socialMediaIconsTwig({...args});
socialMediaIconsRight.args = {
  title: 'Follow Us',
  highlight: 'secondary-color-blue',
  align: 'right',
  social: [
    {
      icon: 'facebook-f',
      url: '#',
    },
    {
      icon: 'twitter',
      url: '#',
    },
    {
      icon: 'linkedin-in',
      url: '#',
    },
  ],
};

export const socialMediaIconsCenter = (args) => socialMediaIconsTwig({...args});
socialMediaIconsCenter.args = {
  title: 'Follow Us',
  highlight: 'secondary-color-blue',
  align: 'center',
  social: [
    {
      icon: 'facebook-f',
      url: '#',
    },
    {
      icon: 'twitter',
      url: '#',
    },
    {
      icon: 'linkedin-in',
      url: '#',
    },
  ],
};
