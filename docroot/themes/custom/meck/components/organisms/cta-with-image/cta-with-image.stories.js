import ctaWithImage from './cta-with-image.twig';
import component from './cta-with-image.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import desktopImage from "../../../images/storybook/image-styles/1138x436.png";
import mobileImage from "../../../images/storybook/image-styles/344x306.png";
import tabletImage from "../../../images/storybook/image-styles/1024x306.png";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Banners/CTA with Image',
  component: 'CTA with Image',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const CtaWithImage = (args) => ctaWithImage({ ...args });
CtaWithImage.args = {
  heading: '2',
  displayHeading: '3',
  title: "Read COVID-19\n" +
    "Updates and Requirements",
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
        media: 'all and (min-width: 480px)',
        type: 'image/png'
      }
    ],
  },
  button: {
    link: {
      url: '#',
      title: 'Learn More',
    },
  },
};

export const LongText = (args) => ctaWithImage({ ...args });
LongText.args = {
  heading: '2',
  displayHeading: '3',
  title: "This is a really really really really really really really really really really really really really really really really really long text",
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
        media: 'all and (min-width: 480px)',
        type: 'image/png'
      }
    ],
  },
  button: {
    link: {
      url: '#',
      title: 'Learn More',
    },
  },
};
