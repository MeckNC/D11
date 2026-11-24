import textCTA from './text-cta.twig';
import component from './text-cta.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Side by sides/Text cta',
  component: 'Text cta',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};
let leftText =
  '<p>Click on the button below if you did not find what you were looking for in this page</p>';

let rightText =
  '<p>We are constantly trying to improve your experience</p>';

export const Default = (args) => textCTA({...args});
Default.args = {
  highlight: 'primary-color-poppy-red',
  left: {
    heading: '3',
    displayHeading: '4',
    header: 'Related Links',
    leftText: leftText,
    button: {
      link: {
        url: '#',
        title: 'LEARN MORE',
      },
      buttonStyle: 'secondary',
      target: '_blank',
    },
  },
  right: {
    heading: '3',
    displayHeading: '4',
    header: 'Take our Survey!',
    rightText: rightText,
    button: {
      link: {
        url: '#',
        title: 'Contact Us',
      },
      buttonStyle: 'outline',
      target: '_blank',
    },
  },
};
