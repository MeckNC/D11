import ServicesList from './services-listing.twig';
import component from './services-listing.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import image from '../../../images/storybook/image-styles/1048x360.png';
import desktopImage from "../../../images/storybook/image-styles/banner.png";
import mobileImage from "../../../images/storybook/image-styles/mobile_banner.png";
import tabletImage from "../../../images/storybook/image-styles/1024x555.png";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Dynamic components/Services listing',
  component: 'Services listing',
  argTypes: controlArgs,
};

export const Default = (args) => ServicesList({ ...args });
Default.args = {
  department_name: 'Health And Human Services',
  department_description: '<p>Mecklenburg County’s Consolidated Health and Human Services Agency provides essential services that are designed to protect and enhance the health and well-being of Mecklenburg County residents, especially our most vulnerable populations.</p>',
  department_url: '#',
  department_highlight: 'secondary-color-gold',
  image: {
    src: image,
    alt: 'sample alt text'
  },
  services: [
    {
      title: 'Child Support Enforcement',
      details: '<p>Enhance the quality of life of children and families.</p>',
      link: {
        url: '#',
      },
      facilities: [
        {
          link: {
            title: 'This is Facility 1',
            url: '#'
          }
        },
        {
          link: {
            title: 'Facility 2',
            url: '#'
          }
        },
      ],
    },
    {
      title: 'Community Support Services',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      link: {
        url: '#',
      },
    },
    {
      title: 'Social Services (DSS)',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-blue',
      link: {
        url: '#',
      },
      facilities: [
        {
          link: {
            title: 'This is Facility 1',
            url: '#'
          }
        },
        {
          link: {
            title: 'Facility 2',
            url: '#'
          }
        },
      ],
    },
    {
      title: 'Service Title',
      details: '<p>Enhance the quality of life of children and families.</p>',
      highlight: 'secondary-color-cool-gray',
      link: {
        url: '#',
      },
      facilities: [
        {
          link: {
            title: 'This is Facility 1',
            url: '#'
          }
        },
      ],
    },
    {
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-green',
      link: {
        url: '#',
      },
    },
    {
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-gold',
      link: {
        url: '#',
      },
    },
    {
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-blue',
      link: {
        url: '#',
      },
    },
    {
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-cool-gray',
      link: {
        url: '#',
      },
    },
  ],
};

export const NoDescription = (args) => ServicesList({ ...args });
NoDescription.args = {
  department_name: 'Health And Human Services',
  department_description: '<p>Mecklenburg County’s Consolidated Health and Human Services Agency provides essential services that are designed to protect and enhance the health and well-being of Mecklenburg County residents, especially our most vulnerable populations.</p>',
  department_url: '#',
  department_highlight: 'secondary-color-gold',
  image: {
    src: image,
    alt: 'sample alt text'
  },
  services: [
    {
      title: 'Child Support Enforcement',
      details: '<p>Enhance the quality of life of children and families.</p>',
      link: {
        url: '#',
      },
      facilities: [
        {
          link: {
            title: 'This is Facility 1',
            url: '#'
          }
        },
        {
          link: {
            title: 'Facility 2',
            url: '#'
          }
        },
      ],
    },
    {
      title: 'Community Support Services',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      link: {
        url: '#',
      },
    },
    {
      title: 'Social Services (DSS)',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-blue',
      link: {
        url: '#',
      },
      facilities: [
        {
          link: {
            title: 'This is Facility 1',
            url: '#'
          }
        },
        {
          link: {
            title: 'Facility 2',
            url: '#'
          }
        },
      ],
    },
    {
      title: 'Service Title',
      details: '<p>Enhance the quality of life of children and families.</p>',
      highlight: 'secondary-color-cool-gray',
      link: {
        url: '#',
      },
      facilities: [
        {
          link: {
            title: 'This is Facility 1',
            url: '#'
          }
        },
      ],
    },
    {
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-green',
      link: {
        url: '#',
      },
    },
    {
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-gold',
      link: {
        url: '#',
      },
    },
    {
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-blue',
      link: {
        url: '#',
      },
    },
    {
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-cool-gray',
      link: {
        url: '#',
      },
    },
  ],
  hideDescription: true,
};

export const WithoutDepartmentImage = (args) => ServicesList({ ...args });
WithoutDepartmentImage.args = {
  department_name: 'Health And Human Services',
  department_description: '<p>Mecklenburg County’s Consolidated Health and Human Services Agency provides essential services that are designed to protect and enhance the health and well-being of Mecklenburg County residents, especially our most vulnerable populations.</p>',
  department_url: '#',
  department_highlight: 'secondary-color-gold',
  image: {
    src: image,
    alt: 'sample alt text'
  },
  services: [
    {
      title: 'Child Support Enforcement',
      details: '<p>Enhance the quality of life of children and families.</p>',
      link: {
        url: '#',
      },
      facilities: [
        {
          link: {
            title: 'This is Facility 1',
            url: '#'
          }
        },
        {
          link: {
            title: 'Facility 2',
            url: '#'
          }
        },
      ],
    },
    {
      title: 'Community Support Services',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      link: {
        url: '#',
      },
    },
    {
      title: 'Social Services (DSS)',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-blue',
      link: {
        url: '#',
      },
      facilities: [
        {
          link: {
            title: 'This is Facility 1',
            url: '#'
          }
        },
        {
          link: {
            title: 'Facility 2',
            url: '#'
          }
        },
      ],
    },
    {
      title: 'Service Title',
      details: '<p>Enhance the quality of life of children and families.</p>',
      highlight: 'secondary-color-cool-gray',
      link: {
        url: '#',
      },
      facilities: [
        {
          link: {
            title: 'This is Facility 1',
            url: '#'
          }
        },
      ],
    },
    {
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-green',
      link: {
        url: '#',
      },
    },
    {
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-gold',
      link: {
        url: '#',
      },
    },
    {
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-blue',
      link: {
        url: '#',
      },
    },
    {
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-cool-gray',
      link: {
        url: '#',
      },
    },
  ],
  hideImage: true,
};

export const WithServiceImage = (args) => ServicesList({ ...args });
WithServiceImage.args = {
  department_name: 'Health And Human Services',
  department_description: '<p>Mecklenburg County’s Consolidated Health and Human Services Agency provides essential services that are designed to protect and enhance the health and well-being of Mecklenburg County residents, especially our most vulnerable populations.</p>',
  department_url: '#',
  department_highlight: 'secondary-color-gold',
  image: {
    src: image,
    alt: 'sample alt text'
  },
  services: [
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
      title: 'Child Support Enforcement',
      details: '<p>Enhance the quality of life of children and families.</p>',
      link: {
        url: '#',
      },
      facilities: [
        {
          link: {
            title: 'This is Facility 1',
            url: '#'
          }
        },
        {
          link: {
            title: 'Facility 2',
            url: '#'
          }
        },
      ],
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
      title: 'Community Support Services',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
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
      title: 'Social Services (DSS)',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-blue',
      link: {
        url: '#',
      },
      facilities: [
        {
          link: {
            title: 'This is Facility 1',
            url: '#'
          }
        },
        {
          link: {
            title: 'Facility 2',
            url: '#'
          }
        },
      ],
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
      title: 'Service Title',
      details: '<p>Enhance the quality of life of children and families.</p>',
      highlight: 'secondary-color-cool-gray',
      link: {
        url: '#',
      },
      facilities: [
        {
          link: {
            title: 'This is Facility 1',
            url: '#'
          }
        },
      ],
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
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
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
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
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
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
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
      title: 'Service Title',
      details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
      highlight: 'secondary-color-cool-gray',
      link: {
        url: '#',
      },
    },
  ],
};
