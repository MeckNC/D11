import iconListCard from './card-icon-list.twig';
import component from './card-icon-list.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Icon list',
  component: 'Icon list',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const IconListSingleCard = (args) => iconListCard({ ...args });
IconListSingleCard.args = {
  heading: "3",
  displayHeading: "5",
  iconTitle: "Contact Us",
  icons: [
    {
      icon: {
        faIcon: 'phone',
        faStyle: 'regular',
        color: 'primary-color-teal',
      },
      details: '<p><a href="tel:704-336-7600">704-336-7600</a></p>',
    },
    {
      icon: {
        faIcon: 'envelope',
        faStyle: 'regular',
        color: 'primary-color-teal',
      },
      details: '<p><a href="mailto:mailto:clerk@mecknc.gov">clerk@mecknc.gov</a></p>',
    },
  ],
};
