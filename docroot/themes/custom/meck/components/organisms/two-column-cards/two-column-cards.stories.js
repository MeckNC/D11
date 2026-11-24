import twoColumnCard from './two-column-cards.twig';
import component from './two-column-cards.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/552x305.png'

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Side by sides/Two column cards',
  component: 'Two column cards',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

let shortText = '<p>\n' +
  '      Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n' +
  '      ipsum sed pharetra gravida, orci magna rhoncus neque.\n' +
  '    </p>';
let longText1 = '<p>\n' +
  '      Self Service Centers are limited to accept the same items,\n' +
  '      that you can recycle with Curbside Cart Recycling:.\n' +
  '    </p>\n' +
  '    <ul>\n' +
  '      <li>Paper (junk mail, magazines and phonebooks)</li>\n' +
  '      <li>Cardboard</li>\n' +
  '      <li>Aluminum Cans/Metal Cans</li>\n' +
  '      <li>Milk and Juice Cartons</li>\n' +
  '      <li>Plastic Jugs and Plastic Bottles with NECKS Only</li>\n' +
  '      <li>Glass bottles</li>\n' +
  '    </ul>\n' +
  '    <p>\n' +
  '      Click below to learn more about our locations\n' +
  '      and Acceptable/Non-Acceptable recyclable items.\n' +
  '    </p>';
let longText2 = '<p>\n' +
  '      Drop Off Centers are staffed and accept a wider variety\n' +
  '       of materials for recycling. Fees may apply.\n' +
  '    </p>\n' +
  '    <ul>\n' +
  '      <li>Mattresses/Box springs</li>\n' +
  '      <li>Furniture</li>\n' +
  '      <li>​Lawnmowers & ​Yard Waste</li>\n' +
  '      <li>Toilets/Cabinets</li>\n' +
  '      <li>Used Motor Oil</li>\n' +
  '      <li>Tires (Limit 5)</li>\n' +
  '    </ul>\n' +
  '    <p>\n' +
  '      Click below to learn more about our locations and\n' +
  '      Acceptable/Non-Acceptable recyclable items.\n' +
  '    </p>'

export const TwoColumnCards = (args) => twoColumnCard({ ...args });
TwoColumnCards.args = {
  left: {
    image: {
      src: image,
      alt: 'Two column card image'
    },
    heading: '2',
    displayHeading: '4',
    title: 'Self-Service Recycling Centers',
    details: longText1,
    button: {
      link: {
        url: '#',
        title: 'Learn More',
      },
      buttonStyle: 'secondary',
    },
  },
  right: {
    image: {
      src: image,
      alt: 'Two column card image'
    },
    heading: '2',
    displayHeading: '4',
    title: 'Full Service Drop Off Centers',
    details: longText2,
    button: {
      link: {
        url: '#',
        title: 'Learn More',
      },
      buttonStyle: 'secondary',
    },
  },
};

export const NoImage = (args) => twoColumnCard({ ...args });
NoImage.args = {
  left: {
    title: 'Self-Service Recycling Centers',
    details: longText1,
    button: {
      link: {
        url: '#',
        title: 'Learn More',
      },
      buttonStyle: 'secondary',
    },
  },
  right: {
    title: 'Full Service Drop Off Centers',
    details: longText2,
    button: {
      link: {
        url: '#',
        title: 'Learn More',
      },
      buttonStyle: 'secondary',
    },
  },
};
export const ShortText = (args) => twoColumnCard({ ...args });
ShortText.args = {
  left: {
    image: {
      src: image,
      alt: 'Two column card image'
    },
    title: 'Self-Service Recycling Centers',
    details: shortText,
    button: {
      link: {
        url: '#',
        title: 'Learn More',
      },
      buttonStyle: 'secondary',
    },
  },
  right: {
    image: {
      src: image,
      alt: 'Two column card image'
    },
    title: 'Full Service Drop Off Centers',
    details: shortText,
    button: {
      link: {
        url: '#',
        title: 'Learn More',
      },
      buttonStyle: 'secondary',
    },
  },
};

export const UnevenText = (args) => twoColumnCard({ ...args });
UnevenText.args = {
  left: {
    image: {
      src: image,
      alt: 'Two column card image'
    },
    title: 'Self-Service Recycling Centers',
    details: shortText,
    button: {
      link: {
        url: '#',
        title: 'Learn More',
      },
      buttonStyle: 'secondary',
    },
  },
  right: {
    image: {
      src: image,
      alt: 'Two column card image'
    },
    title: 'Full Service Drop Off Centers',
    details: longText2,
    button: {
      link: {
        url: '#',
        title: 'Learn More',
      },
      buttonStyle: 'secondary',
    },
  },
};
