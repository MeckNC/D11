import demo from './_demo.twig';
import component from './card-container.section';
import schemaToArgs from "../../../../utils/schemaToArgs";
import '@accessible360/accessible-slick';
import './card-container';
import '../../../atoms/expandable-button/expandable-button';

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Templates/Section/Card container',
  component: 'Card container',
  argTypes: controlArgs,
};

export const Default = (args) => demo({...args});
Default.args = {
  bgColor: 'primary-color-teal',
  outerSpacing: 'xl',
  mainContainer: {
    bgColor: 'color-faded-purple',
    outerSpacing: 'sm',
    innerSpacing: 'remove',
    width: '12',
  },
  header: 'center',
  desktopDisplay: {
    displayType: 'grid',
    numberOfColumns: 4,
    cardSpacing: '2',
  },
  mobileDisplay: {
    displayType: 'grid',
    numberOfColumns: 2,
    cardSpacing: '3',
  },
};

export const DesktopGridMobileGrid = (args) => demo({...args});
DesktopGridMobileGrid.args = {
  bgColor: 'primary-color-teal',
  outerSpacing: 'xl',
  mainContainer: {
    bgColor: 'color-faded-purple',
    outerSpacing: 'sm',
    innerSpacing: 'remove',
    width: '12',
  },
  header: 'center',
  desktopDisplay: {
    displayType: 'grid',
    numberOfColumns: 4,
    cardSpacing: '2',
  },
  mobileDisplay: {
    displayType: 'grid',
    numberOfColumns: 2,
    cardSpacing: '3',
  },
};

export const DesktopGridMobileSlider = (args) => demo({...args});
DesktopGridMobileSlider.args = {
  bgColor: 'primary-color-teal',
  outerSpacing: 'xl',
  mainContainer: {
    bgColor: 'color-faded-purple',
    outerSpacing: 'sm',
    innerSpacing: 'remove',
    width: '12',
  },
  header: 'center',
  desktopDisplay: {
    displayType: 'grid',
    numberOfColumns: 4,
    cardSpacing: '2',
  },
  mobileDisplay: {
    displayType: 'slider',
    slideWidth: '277',
  },
};

export const DesktopGridMobileCollapsible = (args) => demo({...args});
DesktopGridMobileCollapsible.args = {
  bgColor: 'primary-color-teal',
  outerSpacing: 'xl',
  mainContainer: {
    bgColor: 'color-faded-purple',
    outerSpacing: 'sm',
    innerSpacing: 'remove',
    width: '12',
  },
  header: 'center',
  desktopDisplay: {
    displayType: 'grid',
    numberOfColumns: 4,
    cardSpacing: '2',
  },
  mobileDisplay: {
    displayType: 'collapsible',
    numberOfColumns: 2,
    cardSpacing: '3',
    collapsibleShowItems: 4,
  },
};

export const DesktopGridMobileAccordion = (args) => demo({...args});
DesktopGridMobileAccordion.args = {
  bgColor: 'primary-color-teal',
  outerSpacing: 'xl',
  mainContainer: {
    bgColor: 'color-faded-purple',
    outerSpacing: 'sm',
    innerSpacing: 'remove',
    width: '12',
  },
  header: 'center',
  desktopDisplay: {
    displayType: 'grid',
    numberOfColumns: 4,
    cardSpacing: '2',
  },
  mobileDisplay: {
    displayType: 'accordion',
    cardSpacing: '3',
  },
};

export const DesktopSliderMobileSlider = (args) => demo({...args});
DesktopSliderMobileSlider.args = {
  bgColor: 'primary-color-teal',
  outerSpacing: 'xl',
  mainContainer: {
    bgColor: 'color-faded-purple',
    outerSpacing: 'sm',
    innerSpacing: 'sm',
    width: '12',
  },
  header: 'center',
  desktopDisplay: {
    displayType: 'slider',
    slideShowItems: 4,
  },
  mobileDisplay: {
    displayType: 'slider',
    slideWidth: 'full',
  },
};

export const WithFullWidthBackground = (args) => demo({...args});
WithFullWidthBackground.args = {
  bgColor: 'primary-color-teal',
  outerSpacing: 'xl',
  mainContainer: {
    width: '12',
    outerSpacing: 'sm',
    innerSpacing: 'remove',
  },
  header: 'center',
  desktopDisplay: {
    displayType: 'grid',
    numberOfColumns: 4,
    cardSpacing: '2',
  },
  mobileDisplay: {
    displayType: 'grid',
    numberOfColumns: 2,
    cardSpacing: '3',
  },
};

export const WithMainContentBackground = (args) => demo({...args});
WithMainContentBackground.args = {
  outerSpacing: 'xl',
  mainContainer: {
    bgColor: 'primary-color-teal',
    outerSpacing: 'sm',
    innerSpacing: 'remove',
    borderRadius: true,
    width: '12',
  },
  header: 'center',
  desktopDisplay: {
    displayType: 'grid',
    numberOfColumns: 4,
    cardSpacing: '2',
  },
  mobileDisplay: {
    displayType: 'grid',
    numberOfColumns: 2,
    cardSpacing: '3',
  },
};

export const WithTag = (args) => demo({...args});
WithTag.args = {
  bgColor: 'primary-color-teal',
  outerSpacing: 'xl',
  mainContainer: {
    bgColor: 'color-faded-purple',
    outerSpacing: 'sm',
    innerSpacing: 'remove',
    borderRadius: true,
    tag: {
      text: 'new',
      color: 'primary-color-purple',
      position: 'left',
    },
    width: '12',
  },
  header: 'center',
  desktopDisplay: {
    displayType: 'grid',
    numberOfColumns: 4,
    cardSpacing: '2',
  },
  mobileDisplay: {
    displayType: 'grid',
    numberOfColumns: 2,
    cardSpacing: '3',
  },
};
