import socialMediaTwig from './social-media.twig';
import component from './social-media.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Banners/Social media',
  component: 'Social media',
  argTypes: controlArgs,
};

export const socialMedia = (args) => socialMediaTwig({...args});
socialMedia.args = {
  title: 'Follow Us',
  align: 'right',
  highlight: 'secondary-color-blue',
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

export const fiveIcons = (args) => socialMediaTwig({...args});
fiveIcons.args = {
  title: 'Follow Us',
  align: 'right',
  highlight: 'secondary-color-blue',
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
      icon: 'instagram',
      url: '#',
    },
    {
      icon: 'youtube',
      url: '#',
    },
    {
      icon: 'linkedin-in',
      url: '#',
    },
  ],
}
