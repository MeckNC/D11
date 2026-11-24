import hero from './hero.twig';
import component from './hero.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import desktopImage from "../../../images/storybook/image-styles/banner.png"
import mobileImage from "../../../images/storybook/image-styles/mobile_banner.png"
import tabletImage from "../../../images/storybook/image-styles/1024x555.png"

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Heroes/Hero',
  component: 'Hero',
  argTypes: controlArgs,
};

export const Hero = (args) => hero({...args});
Hero.args = {
  heading: '1',
  displayHeading: '2',
  title: 'Apply for Covid-19 Relief',
  text: '<p>Funding is available to help those impacted by COVID-19.</p>',
  image: {
    image: {
      src: desktopImage,
      alt: 'Hero banner alt text'
    },
    sources: [
      {
        srcset: desktopImage + ' 1x',
        media: 'all and (min-width: 1024px)',
        type: 'image/png'
      },
      {
        srcset: tabletImage + ' 1x',
        media: 'all and (min-width: 377px)',
        type: 'image/png'
      },
      {
        srcset: mobileImage + ' 1x',
        media: '',
        type: 'image/png'
      }
    ],
  },
  primaryLink: {
    link: {
      url: '#',
      title: 'Apply here',
    },
  },
  secondaryLink: {
    link: {
      url: '#',
      title: 'Read more',
    },
    target: '_blank',
  },
};
