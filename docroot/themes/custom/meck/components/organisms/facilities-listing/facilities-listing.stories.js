import FacilitiesList from './facilities-listing.twig';
import component from './facilities-listing.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import desktopImage from "../../../images/storybook/image-styles/banner.png";
import mobileImage from "../../../images/storybook/image-styles/mobile_banner.png";
import tabletImage from "../../../images/storybook/image-styles/1024x555.png";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Dynamic components/Facility listing',
  component: 'Facility listing',
  argTypes: controlArgs,
};

export const Default = (args) => FacilitiesList({...args});
Default.args = {
  category_name : 'Recreation Centers',
  category_highlight: 'primary-color-poppy-red',
  facilities: [
    {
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
      title: 'Northern Regional Recreation Center',
      details: '<p>18121 Old Statesville Road' +
        '<br/>Cornelius, NC 28031</p>',
      link: {
        url: '#',
      },
    },
    {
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
      title: 'Eastway Regional Recreation Center',
      details: '<p>3150 Eastway Park Drive' +
        '<br/>Charlotte, NC 28213</p>',
      link: {
        url: '#',
      },
    },
    {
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
      title: 'Revolution Park Sports Academy',
      details: '<p>1255 Remount Road' +
        '<br/>Charlotte, NC 28208</p>',
      highlight: 'secondary-color-blue',
      link: {
        url: '#',
      },
    },
    {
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
      title: 'Northern Regional Recreation Center',
      details: '<p>18121 Old Statesville Road' +
        '<br/>Cornelius, NC 28031</p>',
      highlight: 'secondary-color-cool-gray',
      link: {
        url: '#',
      },
    },
    {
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
      title: 'Northern Regional Recreation Center',
      details: '<p>18121 Old Statesville Road' +
        '<br/>Cornelius, NC 28031</p>',
      highlight: 'secondary-color-green',
      link: {
        url: '#',
      },
    },
    {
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
      title: 'Northern Regional Recreation Center',
      details: '<p>18121 Old Statesville Road' +
        '<br/>Cornelius, NC 28031</p>',
      highlight: 'secondary-color-gold',
      link: {
        url: '#',
      },
    },
    {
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
      title: 'Northern Regional Recreation Center',
      details: '<p>18121 Old Statesville Road' +
        '<br/>Cornelius, NC 28031</p>',
      highlight: 'secondary-color-blue',
      link: {
        url: '#',
      },
    },
    {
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
      title: 'Northern Regional Recreation Center',
      details: '<p>18121 Old Statesville Road' +
        '<br/>Cornelius, NC 28031</p>',
      highlight: 'secondary-color-cool-gray',
      link: {
        url: '#',
      },
    },
  ],
};

export const NoImage = (args) => FacilitiesList({ ...args });
NoImage.args = {
  category_name: 'Recreation Centers',
  category_highlight: 'primary-color-poppy-red',
  facilities: [
    {
      title: 'Northern Regional Recreation Center',
      details: '<p>18121 Old Statesville Road' +
        '<br/>Cornelius, NC 28031</p>',
      link: {
        url: '#',
      },
    },
    {
      title: 'Eastway Regional Recreation Center',
      details: '<p>3150 Eastway Park Drive' +
        '<br/>Charlotte, NC 28213</p>',
      link: {
        url: '#',
      },
    },
    {
      title: 'Revolution Park Sports Academy',
      details: '<p>1255 Remount Road' +
        '<br/>Charlotte, NC 28208</p>',
      highlight: 'secondary-color-blue',
      link: {
        url: '#',
      },
    },
    {
      title: 'Northern Regional Recreation Center',
      details: '<p>18121 Old Statesville Road' +
        '<br/>Cornelius, NC 28031</p>',
      highlight: 'secondary-color-cool-gray',
      link: {
        url: '#',
      },
    },
    {
      title: 'Northern Regional Recreation Center',
      details: '<p>18121 Old Statesville Road' +
        '<br/>Cornelius, NC 28031</p>',
      highlight: 'secondary-color-green',
      link: {
        url: '#',
      },
    },
    {
      title: 'Northern Regional Recreation Center',
      details: '<p>18121 Old Statesville Road' +
        '<br/>Cornelius, NC 28031</p>',
      highlight: 'secondary-color-gold',
      link: {
        url: '#',
      },
    },
    {
      title: 'Northern Regional Recreation Center',
      details: '<p>18121 Old Statesville Road' +
        '<br/>Cornelius, NC 28031</p>',
      highlight: 'secondary-color-blue',
      link: {
        url: '#',
      },
    },
    {
      title: 'Northern Regional Recreation Center',
      details: '<p>18121 Old Statesville Road' +
        '<br/>Cornelius, NC 28031</p>',
      highlight: 'secondary-color-cool-gray',
      link: {
        url: '#',
      },
    },
  ],
};
