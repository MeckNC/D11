import demo from './_demo.twig';
import component from '../../templates/section/card-container/card-container.section';
import schemaToArgs from "../../../utils/schemaToArgs";

const controlArgs = schemaToArgs(component.schema);
const Template = (args) => demo({...args});

export default {
  title: 'Cards/News with image',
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
        numberOfColumns: 4,
        cardSpacing: '13',
      },
      mobileDisplay: {
        displayType: 'slider',
        slideWidth: '277',
        cardSpacing: '13',
      },
    };
