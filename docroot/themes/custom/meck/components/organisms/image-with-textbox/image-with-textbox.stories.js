import imageWithTextbox from './image-with-textbox.twig';
import component from './image-with-textbox.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import desktopImage from '../../../images/storybook/image-styles/1168x532.png'
import tabletImage from '../../../images/storybook/image-styles/1024x620.png'
import mobileImage from '../../../images/storybook/image-styles/376x620.png'

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Banners/Image with textbox',
  component: 'Image with textbox',
  argTypes: controlArgs,
};

export const ImageWithTextbox = (args) => imageWithTextbox({...args});
ImageWithTextbox.args = {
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
  textboxColor: 'gradient-color-blue',
  heading: '2',
  displayHeading: '4',
  title: 'MeckPass is Available!',
  text: '<p>Come workout with us! Purchase a MeckPass for access to all Aquatic and Fitness Areas today.</p>',
  primaryLink: {
    link: {
      url: '#',
      title: 'Join Now',
    },
  },
};
