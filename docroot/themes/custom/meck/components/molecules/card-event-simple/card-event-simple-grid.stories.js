import demo from './demo.twig';
import component from '../../templates/section/card-container/card-container.section';
import schemaToArgs from "../../../utils/schemaToArgs";

const controlArgs = schemaToArgs(component.schema);
const Template = (args) => demo({...args});

export default {
  title: 'Cards/Events Simple',
  component: 'Grid',
  argTypes: controlArgs,
};

export const Grid = Template.bind({});
Grid.storyName = 'Grid';
Grid.args = {
      bgColor: 'none',
      mainContainer: {
        width: '10',
      },
      desktopDisplay: {
        displayType: 'grid',
        numberOfColumns: 3,
        cardSpacing: '14',
        cardAlignment: 'center',
      },
      mobileDisplay: {
        displayType: 'collapsible',
        numberOfColumns: 2,
        cardSpacing: '14',
        collapsibleShowItems: 2,
      },
    };
