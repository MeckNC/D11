import onlineServicesList from './link-list-banner.twig';
import component from './link-list-banner.component';
import '../../atoms/expandable-button/expandable-button';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Banners/Link list banner',
  component: 'Link list banner',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const Default = (args) => onlineServicesList({...args});
Default.args = {
  heading: '3',
  displayHeading: '5',
  header: 'Online Services',
  highlight: 'primary-color-poppy-red',
  links: [
    {
      link: {
        link: {
          title: 'Air Pollution Facility Database',
          url: '#',
        },
        target: '_blank',
      },
    },
    {
      link: {
        link: {
          title: 'Air Pollution Facility Database',
          url: '#',
        },
        target: '_blank',
      },
    },
    {
      link: {
        link: {
          title: 'Air Pollution Facility Database',
          url: '#',
        },
        target: '_blank',
      },
    },
    {
      link: {
        link: {
          title: 'Air Pollution Facility Database',
          url: '#',
        },
        target: '_blank',
      },
    },
    {
      link: {
        link: {
          title: 'Air Pollution Facility Database',
          url: '#',
        },
        target: '_blank',
      },
    },
    {
      link: {
        link: {
          title: 'Air Pollution Facility Database',
          url: '#',
        },
        target: '_blank',
      },
    },
    {
      link: {
        link: {
          title: 'Air Pollution Facility Database',
          url: '#',
        },
        target: '_blank',
      },
    },
    {
      link: {
        link: {
          title: 'Air Pollution Facility Database',
          url: '#',
        },
        target: '_blank',
      },
    },
    {
      link: {
        link: {
          title: 'Air Pollution Facility Database',
          url: '#',
        },
        target: '_blank',
      },
    },
    {
      link: {
        link: {
          title: 'Air Quality GovOnline Portal',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'Code Enforcement Inspector Territories',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'Electronic Plan Management',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'Internet Permit and Inspection System',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'Electronic Plan Management',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'Internet Permit and Inspection System',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'How to Register to use Internet Permitting',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'How to Register to use Internet Permitting',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'How to Register to use Internet Permitting',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'How to Register to use Internet Permitting',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'How to Register to use Internet Permitting',
          url: '#',
        }
      },
    },
  ],
};
