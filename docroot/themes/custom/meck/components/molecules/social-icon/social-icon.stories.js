import socialIcon from './social-icon.twig';
import component from './social-icon.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Building blocks/Molecules/Social icon',
  component: 'Social-icon',
  argTypes: controlArgs,
};

export const SocialIcon = (args) => socialIcon({...args});
SocialIcon.args = {
  items: [
    {
      icon: 'facebook-f',
      url: 'https://facebook.com',
      title: 'Facebook',
    },
    {
      icon: 'x-twitter',
      url: 'https://facebook.com',
      title: 'Twitter',
    },
    {
      icon: 'youtube',
      url: 'https://facebook.com',
      title: 'Youtube',
    },
    {
      icon: 'instagram',
      url: 'https://facebook.com',
      title: 'Instagram',
    },
    {
      icon: 'linkedin-in',
      url: 'https://linkedin.com',
      title: 'Linkedin In',
    }
  ],
};
