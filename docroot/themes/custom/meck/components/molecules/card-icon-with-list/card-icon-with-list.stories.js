import quickLinks from './card-icon-with-list.twig';
import component from './card-icon-with-list.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Icon with list',
  component: 'Icon with list',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const Card = (args) => quickLinks({...args});
Card.args = {
  title: "Disposal & Recycling",
  highlight: 'primary-color-poppy-red',
  icon: {
    faIcon: 'house-chimney-window',
    faStyle: 'regular',
    color: 'primary-color-purple',
  },
  links: [
    {
      link: {
        link: {
          title: 'Permitting',
          url: '#',
        },
      },
    },
    {
      link: {
        link: {
          title: 'Plan Review',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'Inspections',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'Architects & Engineers',
          url: '#',
        }
      },
    },
    {
      link: {
        link: {
          title: 'Contractors',
          url: '#',
        }
      },
    },
  ],
};
