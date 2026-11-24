import imageTextTwig from './image-text.twig';
import component from './image-text.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/568x414.png'

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Side by sides/Image text/50-50 variant',
  component: 'Image text',
  argTypes: controlArgs,
};

let detailsValue = "<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum lobortis vitae mauris laoreet sagittis. Vivamus eu molestie lacus. Phasellus sed varius lectus. Phasellus facilisis placerat elit eu ultrices.</p>";

export const RightImage = (args) => imageTextTwig({...args});
RightImage.args = {
  header: 'Popular Activities',
  title: 'Where do I pay my bills?',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  imagePosition: 'right',
  details: '<p><strong>McDowell Campground will be closed through January 3.</strong></p>' + detailsValue,
  button: {
    link: {
      url: '#',
      title: 'Plan your trip',
    },
    buttonStyle: 'secondary',
  },
  highlight: 'secondary-color-blue',
  variant: '5_5',
};

export const LeftImage = (args) => imageTextTwig({...args});
LeftImage.args = {
  title: 'Plan for your trip',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  imagePosition: 'left',
  details: detailsValue,
  button: {
    link: {
      url: '#',
      title: 'Plan your trip',
    },
    buttonStyle: 'secondary',
  },
  highlight: 'secondary-color-blue',
  variant: '5_5',
};

export const WithTag = (args) => imageTextTwig({...args});
WithTag.args = {
  title: 'Plan for your trip',
  tag: 'Payable',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  imagePosition: 'left',
  details: detailsValue,
  button: {
    link: {
      url: '#',
      title: 'Plan your trip',
    },
    buttonStyle: 'secondary',
  },
  highlight: 'secondary-color-blue',
  tagBackground: 'primary-color-purple',
  variant: '5_5',
};

export const LongText = (args) => imageTextTwig({...args});
LongText.args = {
  title: 'Plan for your trip',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  imagePosition: 'right',
  details: '<p><strong>Mecklenburg County Park and Recreation Aquatic and Fitness Memberships</strong></p>' + detailsValue + detailsValue,
  button: {
    link: {
      url: '#',
      title: 'Plan your trip',
    },
    buttonStyle: 'secondary',
  },
  highlight: 'secondary-color-blue',
  variant: '5_5',
};

export const ShortText = (args) => imageTextTwig({...args});
ShortText.args = {
  title: 'Plan for your trip',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  imagePosition: 'left',
  details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum lobortis vitae</p>',
  button: {
    link: {
      url: '#',
      title: 'Plan your trip',
    },
    buttonStyle: 'secondary',
  },
  highlight: 'secondary-color-blue',
  variant: '5_5',
};
