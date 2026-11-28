import demo from './_demo.twig';
import component from '../../templates/section/card-container/card-container.section';
import schemaToArgs from "../../../utils/schemaToArgs";

const controlArgs = schemaToArgs(component.schema);
const Template = (args) => demo({...args});

export default {
  title: 'Cards/Image text',
  component: 'Grid',
  argTypes: controlArgs,
};

export const Grid = Template.bind({});
Grid.storyName = 'Grid';
Grid.args = {
      bgColor: 'gradient-color-teal',
      outerSpacing: 'sm',
      mainContainer: {
        width: '12',
        outerSpacing: 'remove',
        innerSpacing: 'remove',
      },
      header: 'center',
      desktopDisplay: {
        displayType: 'grid',
        numberOfColumns: 4,
        cardSpacing: '2',
        cardAlignment: 'center',
      },
      mobileDisplay: {
        displayType: 'slider',
        slideWidth: '277',
      },
    };
