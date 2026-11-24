import sideBySideCta from './side-by-side-cta.twig';
import component from './side-by-side-cta.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import seal from '../../../images/seal.png';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Side by sides/Side by side cta',
  component: 'Side by side cta',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

let topText = '<p>We are here to answer your questions</p>';

let bottomText =
  '<p>Code Enforcements Customer Service Center: 980-314-CODE (2633)</p>';

export const Default = (args) => sideBySideCta({...args});
Default.args = {
  background: 'faded-purple',
  tag: 'Service',
  tagBackground: 'primary-color-purple',
  left: {
    image: {
      src: seal,
      alt: 'Some example alt text',
    },
    leftText: '<p>Subscribe below to our Code Enforcement newsletter or to access your subscriber preferences</p>',
    button: {
      link: {
        url: '#',
        title: 'Join Us',
      },
      target: '_blank',
    },
  },
  right: {
    heading: '3',
    displayHeading: '4',
    header: 'Reach out to us!',
    topText: topText,
    bottomText: bottomText,
    highlight: 'primary-color-poppy-red',
    button: {
      link: {
        url: '#',
        title: 'Contact Us',
      }
    },
  },
};

export const LongText = (args) => sideBySideCta({...args});
LongText.args = {
  background: 'color-faded-purple',
  tag: 'Service',
  tagBackground: 'primary-color-purple',
  left: {
    image: {
      src: seal,
      alt: 'Some example alt text',
    },
    leftText: '<p>Subscribe below to our Code Enforcement newsletter or to access your subscriber preferences</p>',
    button: {
      link: {
        url: '#',
        title: 'Join Us',
      }
    },
  },
  right: {
    header: 'Reach out to us!',
    topText: topText,
    bottomText: '<p>Morbi mollis tellus ac sapien. Nulla neque dolor, sagittis eget, iaculis quis, molestie non, velit. Phasellus magna. Nam eget dui. Duis arcu tortor, suscipit eget, imperdiet nec, imperdiet iaculis, ipsum.<br><br>Duis arcu tortor, suscipit eget, imperdiet nec, imperdiet iaculis, ipsum.</p>',
    highlight: 'primary-color-poppy-red',
    button: {
      link: {
        url: '#',
        title: 'Contact Us',
      }
    },
  },
};

export const NoBottomText = (args) => sideBySideCta({...args});
NoBottomText.args = {
  background: 'color-faded-purple',
  tag: 'Service',
  tagBackground: 'primary-color-purple',
  left: {
    image: {
      src: seal,
      alt: 'Some example alt text',
    },
    leftText: '<p>Subscribe below to our Code Enforcement newsletter or to access your subscriber preferences</p>',
    button: {
      link: {
        url: '#',
        title: 'Join Us',
      }
    },
  },
  right: {
    header: 'Reach out to us!',
    topText: topText,
    bottomText: '',
    highlight: 'primary-color-poppy-red',
    button: {
      link: {
        url: '#',
        title: 'Contact Us',
      }
    },
  },
};
