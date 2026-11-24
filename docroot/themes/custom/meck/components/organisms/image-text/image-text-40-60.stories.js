import imageTextTwig from './image-text.twig';
import component from './image-text.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/568x414.png'

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Side by sides/Image text/40-60 variant',
  component: 'Image text ',
  argTypes: controlArgs,
};
let detailsValue = "<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum lobortis vitae mauris laoreet sagittis. Vivamus eu molestie lacus. Phasellus sed varius lectus. Phasellus facilisis placerat elit eu ultrices. Integer eleifend leo eu dui elementum convallis.</p>";

export const RightImage = (args) => imageTextTwig({...args});
RightImage.args = {
  title: 'Where do I pay my bills?',
  tag: 'Payable',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  imagePosition: 'right',
  details: '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum lobortis vitae mauris laoreet sagittis. Vivamus eu molestie lacus. Phasellus sed varius lectus. Phasellus facilisis placerat elit eu ultrices. Integer eleifend leo eu dui elementum convallis.</p>',
  button: {
    link: {
      url: '#',
      title: 'Plan your trip',
    },
    buttonStyle: 'secondary',
  },
  background: 'faded-purple',
  highlight: 'secondary-color-blue',
  tagBackground: 'primary-color-purple',
  variant: '4_6',
};

export const LeftImage = (args) => imageTextTwig({...args});
LeftImage.args = {
  title: 'Plan for your trip',
  tag: 'Park and Rec',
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
  background: 'faded-purple',
  highlight: 'secondary-color-green',
  tagBackground: 'primary-color-purple',
  variant: '4_6',
};

export const NoTag = (args) => imageTextTwig({...args});
NoTag.args = {
  title: 'Plan for your trip',
  tag: '',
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
  background: 'faded-purple',
  highlight: 'secondary-color-green',
  tagBackground: 'primary-color-purple',
  variant: '4_6',
};

export const LongText = (args) => imageTextTwig({...args});
LongText.args = {
  title: 'Plan for your trip',
  tag: 'Park and Rec',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  imagePosition: 'right',
  details: detailsValue + detailsValue,
  button: {
    link: {
      url: '#',
      title: 'Plan your trip',
    },
    buttonStyle: 'secondary',
  },
  background: 'faded-purple',
  highlight: 'secondary-color-green',
  tagBackground: 'primary-color-poppy-red-adjusted',
  variant: '4_6',
};

export const ShortText = (args) => imageTextTwig({...args});
ShortText.args = {
  title: 'Plan for your trip',
  tag: 'Park and Rec',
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
  background: 'faded-purple',
  highlight: 'secondary-color-green',
  tagBackground: 'primary-color-purple',
  variant: '4_6',
};
