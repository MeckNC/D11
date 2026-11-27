import demo from './_demo.twig';
import component from '../../templates/section/card-container/card-container.section';
import schemaToArgs from "../../../utils/schemaToArgs";

const controlArgs = schemaToArgs(component.schema);
const Template = (args) => demo({...args});

export default {
  title: 'Cards/Image information',
  component: 'Grid',
  argTypes: controlArgs,
};

export const Grid = Template.bind({});
Grid.storyName = 'Grid';
Grid.args = {
      header: 'center',
      outerSpacing: 'xl',
      mainContainer: {
        width: '10',
      },
      desktopDisplay: {
        displayType: 'grid',
        numberOfColumns: 3,
        cardSpacing: '6',
        cardAlignment: 'center',
      },
       mobileDisplay: {
        displayType: 'slider',
        slideWidth: 'full',
      },
    };
