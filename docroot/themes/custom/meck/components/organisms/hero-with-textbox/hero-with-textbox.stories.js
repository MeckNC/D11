import heroWithTextbox from './hero-with-textbox.twig';
import component from './hero-with-textbox.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import desktopImage from "../../../images/storybook/image-styles/1408x500.png"
import mobileImage from "../../../images/storybook/image-styles/376x500.png"
import tabletImage from "../../../images/storybook/image-styles/1024x500.png"

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Heroes/Hero with textbox',
  component: 'Hero with textbox',
  argTypes: controlArgs,
};

export const HeroWithTextbox = (args) => heroWithTextbox({...args});
HeroWithTextbox.args = {
  heading: '1',
  displayHeading: '2',
  title: 'Park and Recreation',
  text: '<p>Enhancing community wellness through recreation, open space, and natural resources.</p>',
  textBg: 'gradient-color-purple',
  image: {
    image: {
      src: desktopImage,
      alt: 'hero with textbox banner alt text'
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
};

export const HeroWithoutTextbox = (args) => heroWithTextbox({...args});
HeroWithoutTextbox.args = {
  image: {
    image: {
      src: desktopImage,
      alt: 'hero with textbox banner alt text'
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
};
