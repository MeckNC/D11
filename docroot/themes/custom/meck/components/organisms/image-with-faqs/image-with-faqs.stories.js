import imageWithFaqsTwig from './image-with-faqs.twig';
import component from './image-with-faqs.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/568x414.png'

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Side by sides/Image with faqs ',
  component: 'Image with faqs ',
  argTypes: controlArgs,
};
let detailsValue = "<p>We make it easy for voters</p>";

export const LeftImage = (args) => imageWithFaqsTwig({...args});
LeftImage.args = {
  heading: '2',
  displayHeading: '4',
  title: 'Information for Voters',
  highlight: 'primary-color-poppy-red',
  subText: detailsValue,
  faqs: [
    {
      link: {
        link: {
          title: 'How do I receive a voter card?',
          url: 'https://www.google.co.in/',
        },
        target: '_blank',
      },
      answer: '<p>Click here to apply for new, replace, update or re-register for a voter card</p>',
    },
    {
      link: {
        link: {
          title: 'How do I change my party?',
          url: '#',
        }
      },
      answer: '<p>You can update your party online or if you have your voter card, the back is a change form.</p>',
    },
    {
      link: {
        link: {
          title: 'How do I update my address?',
          url: '#',
        },
      },
      answer: '<p>Click here to update or register for new address.</p>',
    },
  ],
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  imagePosition: 'left',
};

export const RightImage = (args) => imageWithFaqsTwig({...args});
RightImage.args = {
  heading: '2',
  displayHeading: '4',
  title: 'Information for Voters',
  highlight: 'primary-color-poppy-red',
  subText: '<p>We make it easy for voters</p>',
  faqs: [
    {
      link: {
        link: {
          title: 'How do I receive a voter card?',
          url: 'https://www.google.co.in/',
        },
      },
      answer: '<p>Click here to apply for new, replace, update or re-register for a voter card</p>',
    },
    {
      link: {
        link: {
          title: 'How do I change my party?',
          url: '#',
        },
      },
      answer: '<p>You can update your party online or if you have your voter card, the back is a change form.</p>',
    },
    {
      link: {
        link: {
          title: 'How do I update my address?',
          url: '#',
        },
      },
      answer: '<p>Click here to update or register for new address.</p>',
    },
  ],
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  imagePosition: 'right',
};

export const LongText = (args) => imageWithFaqsTwig({...args});
LongText.args = {
  heading: '2',
  displayHeading: '4',
  title: 'Information for Voters',
  highlight: 'primary-color-poppy-red',
  subText: detailsValue,
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  imagePosition: 'right',
  faqs: [
    {
      link: {
        link: {
          title: 'How do I receive a voter card?',
          url: 'https://www.google.co.in/',
        },
      },
      answer: '<p>Click here to apply for new, replace, update or re-register for a voter card</p>',
    },
    {
      answer: '<p>You can update your party online or if you have your voter card, the back is a change form.</p>',
      link: {
        link: {
          title: 'How do I change my party?',
          url: '#',
        },
      }
    },
    {
      answer: '<p>Click here to update or register for new address.</p>',
      link: {
        link: {
          title: 'How do I update my address?',
          url: '#',
        },
      }
    },
    {
      answer: '<p>Click here to update or register for new address.</p>',
      link: {
        link: {
          title: 'How do I update my address?',
          url: '#',
        },
      }
    },
    {
      answers: '<p>Click here to update or register for new address.</p>',
      link: {
        link: {
          title: 'How do I update my address?',
          url: '#',
        },
      }
    },
  ],
};

export const ShortText = (args) => imageWithFaqsTwig({...args});
ShortText.args = {
  heading: '2',
  displayHeading: '4',
  title: 'Plan for your trip',
  highlight: 'primary-color-poppy-red',
  subText: detailsValue,
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  imagePosition: 'left',
  faqs: [
    {
      answer: '<p>Click here to apply for new, replace, update or re-register for a voter card</p>',
      link: {
        link: {
          title: 'How do I receive a voter card?',
          url: '#',
        },
      }
    },
  ],
};

export const NoLink = (args) => imageWithFaqsTwig({...args});
NoLink.args = {
  heading: '2',
  displayHeading: '4',
  title: 'Information for Voters',
  highlight: 'primary-color-poppy-red',
  subText: detailsValue,
  faqs: [
    {
      link: {
        link: {
          title: 'How do I receive a voter card?',
          url: '',
        },
        target: '_blank',
      },
      answer: '<p>Click here to apply for new, replace, update or re-register for a voter card</p>',
    },
    {
      link: {
        link: {
          title: 'How do I change my party?',
          url: '',
        }
      },
      answer: '<p>You can update your party online or if you have your voter card, the back is a change form.</p>',
    },
    {
      link: {
        link: {
          title: 'Link: How do I update my address?',
          url: '#',
        },
      },
      answer: '<p>Click here to update or register for new address.</p>',
    },
  ],
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  imagePosition: 'left',
};
