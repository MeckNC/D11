import subheading from './subheading.twig';
import component from './subheading.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Column content/Subheading',
  component: 'Subheading',
  argTypes: controlArgs
};

export const Subheading = (args) => subheading({...args});
Subheading.args = {
  text: 'This is my subheading',
  heading: '3',
  classNames: 'testClass',
  textAlignCenter: false
};

export const SubheadingWithHighlight = (args) => subheading({...args});
SubheadingWithHighlight.args = {
  text: 'This is my subheading with highlight',
  heading: '3',
  highlight: 'secondary-color-green',
};

export const SubheadingWithLink = (args) => subheading({...args});
SubheadingWithLink.args = {
  heading: '3',
  text: 'This is a subheading with link',
  link: {
    link: {
      url: '#'
    },
  }
};

export const SubheadingWithHighlightLink = (args) => subheading({...args});
SubheadingWithHighlightLink.args = {
  heading: '3',
  text: 'This is a subheading with link and highlight',
  link: {
    link: {
      url: '#'
    },
  },
  highlight: 'secondary-color-green',
};

export const SubheadingWithAlignedCenter = (args) => subheading({...args});
SubheadingWithAlignedCenter.args = {
  heading: '3',
  text: 'This is a subheading with text aligned center',
  textAlignCenter: true,
};

export const SubheadingWithAlignedCenterWithHighlight = (args) => subheading({...args});
SubheadingWithAlignedCenterWithHighlight.args = {
  heading: '3',
  text: 'This is a subheading with text aligned center',
  textAlignCenter: true,
  highlight: 'secondary-color-green',
};

export const SubheadingWithLinkAndAlignedCenterWithHighlight = (args) => subheading({...args});
SubheadingWithLinkAndAlignedCenterWithHighlight.args = {
  heading: '3',
  text: 'This is a subheading with link and aligned center with highlight',
  link: {
    link: {
      url: '#'
    }
  },
  textAlignCenter: true,
  highlight: 'secondary-color-green',
};

export const SubheadingWithStylesFromAnotherHeadingType = (args) => subheading({...args});
SubheadingWithStylesFromAnotherHeadingType.args = {
  heading: '1',
  displayHeading: '4',
  text: 'This is a h1 heading but with a style from h4',
};

