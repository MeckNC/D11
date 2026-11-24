import colors from './_colors.twig';
import component from './colors.component';
const primaryColors = component.schema.properties.primaryColor.enum;
const textColors = component.schema.properties.textColor.enum;
const secondaryColors = component.schema.properties.secondaryColor.enum;
const gradientColors = component.schema.properties.gradientColor.enum;
const bgColors = component.schema.properties.bgColor.enum;

/**
 * Storybook Definition.
 */
export default {
  title: 'Design system/Colors',
};

export const MeckcoPrimaryColors = () => (colors({primaryColor: primaryColors}));

export const MeckcoSecondaryColors = () => (colors({secondaryColor: secondaryColors}));

export const MeckcoGradientColors = () => (colors({gradientColor: gradientColors}));

export const MeckcoTextColors = () => (colors({textColor: textColors}));

export const MeckcoBackgroundColors = () => (colors({bgColor: bgColors}));
