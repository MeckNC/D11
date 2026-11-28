import demo from './_demo.twig';
import component from '../../templates/section/card-container/card-container.section';
import schemaToArgs from "../../../utils/schemaToArgs";

const controlArgs = schemaToArgs(component.schema);
const Template = (args) => demo({...args});

export default {
  title: 'Cards/Icon text',
  component: 'Grid',
  argTypes: controlArgs,
};

export const Grid = Template.bind({});
Grid.storyName = 'Grid';
Grid.args = {
      header: 'center',
      bgColor: 'none',
      outerSpacing: 'sm',
      mainContainer: {
        width: '8',
        outerSpacing: 'remove',
        innerSpacing: 'remove',
      },
      desktopDisplay: {
        displayType: 'grid',
        numberOfColumns: 5,
        cardSpacing: '3',
        cardAlignment: 'center',
      },
      mobileDisplay: {
        displayType: 'collapsible',
        numberOfColumns: 2,
        cardSpacing: 3,
        collapsibleShowItems: 6,
      },
    };
