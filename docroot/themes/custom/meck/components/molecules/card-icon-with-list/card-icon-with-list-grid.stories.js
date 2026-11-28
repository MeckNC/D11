import demo from './_demo.twig';
import component from '../../templates/section/card-container/card-container.section';
import schemaToArgs from "../../../utils/schemaToArgs";

const controlArgs = schemaToArgs(component.schema);
const Template = (args) => demo({...args});

export default {
  title: 'Cards/Icon with list',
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
        width: '10',
        outerSpacing: 'remove',
        innerSpacing: 'remove',
      },
      desktopDisplay: {
        displayType: 'grid',
        numberOfColumns: 3,
        cardSpacing: '7',
        cardAlignment: 'center',
      },
      mobileDisplay: {
        displayType: 'accordion',
        cardSpacing: 7,
      },
    };
