import demo from './_demo.twig';
import component from '../../templates/section/card-container/card-container.section';
import schemaToArgs from "../../../utils/schemaToArgs";

const controlArgs = schemaToArgs(component.schema);
const Template = (args) => demo({...args});

export default {
  title: 'Cards/Larger image text',
  component: 'Grid',
  argTypes: controlArgs,
};

export const Grid = Template.bind({});
Grid.storyName = 'Grid';
Grid.args = {
      header: 'center',
      bgColor: 'gradient-color-teal',
      outerSpacing: 'xl',
      mainContainer: {
        width: '8',
      },
      desktopDisplay: {
        displayType: 'grid',
        numberOfColumns: 3,
        cardSpacing: '4',
        cardAlignment: 'center',
      },
      mobileDisplay: {
        displayType: 'grid',
        numberOfColumns: 1,
        cardSpacing: '4',
        cardAlignment: 'center',
      },
    };
