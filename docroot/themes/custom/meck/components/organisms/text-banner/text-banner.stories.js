import textBanner from './text-banner.twig';
import component from './text-banner.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Banners/Text banner',
  component: 'Text banner',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

let topText = '<p>\n' +
  '      Contact us regarding general questions about\n <br>' +
  '      COVID-19 and vaccines.\n' +
  '      </p>';

let bottomText = '<p>\n' +
  '      <strong>Public Health Hotline:</strong> 980-314-9400\n <br>' +
  '      <strong> Monday-Friday:</strong> 8 a.m. - 5 p.m.\n' +
  '      </p>';

let longText = '<p>Vestibulum ante ipsum primis in faucibus orci luctus et ultrices posuere cubilia Curae; Sed aliquam, nisi quis porttitor congue, elit erat euismod orci, ac placerat dolor lectus quis orci. Vestibulum fringilla pede sit amet augue. Etiam sit amet orci eget eros faucibus tincidunt.\n' +
  '\n' +
  'Donec quam felis, ultricies nec, pellentesque eu, pretium quis, sem. Curabitur nisi. Maecenas egestas arcu quis ligula mattis placerat.\n' +
  '\n' +
  'Vivamus consectetuer hendrerit lacus. Quisque id odio. Proin magna.\n' +
  '\n' +
  'Praesent turpis. Proin viverra, ligula sit amet ultrices semper, ligula arcu tristique sapien, a accumsan nisi mauris ac eros. Fusce ac felis sit amet ligula pharetra condimentum.</p>';

export const TextBanner = (args) => textBanner({ ...args });
TextBanner.args = {
  heading: '3',
  displayHeading: '4',
  header: 'Reach out to us',
  background: 'faded-purple',
  topText: topText,
  tag: 'Covid-19',
  highlight: 'primary-color-poppy-red',
  tagBackground: 'primary-color-purple',
  bottomText: bottomText,
};

export const NoBottomText = (args) => textBanner({ ...args });
NoBottomText.args = {
  heading: '3',
  displayHeading: '4',
  header: 'Reach out to us',
  background: 'faded-purple',
  topText: topText,
  tag: 'Covid-19',
  highlight: 'primary-color-poppy-red',
  tagBackground: 'primary-color-purple',
  bottomText: '',
};

export const LongText = (args) => textBanner({ ...args });
LongText.args = {
  heading: '3',
  displayHeading: '4',
  header: 'Reach out to us',
  background: 'faded-purple',
  topText: longText,
  tag: 'Covid-19',
  highlight: 'primary-color-poppy-red',
  tagBackground: 'primary-color-purple',
  bottomText: longText,
};

export const NoTag = (args) => textBanner({ ...args });
NoTag.args = {
  heading: '3',
  displayHeading: '4',
  header: 'Reach out to us',
  background: 'faded-purple',
  topText: topText,
  tag: '',
  highlight: 'primary-color-poppy-red',
  tagBackground: 'primary-color-purple',
  bottomText: bottomText,
};
