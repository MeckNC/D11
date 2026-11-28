import demo from './_demo.twig';
import component from '../../templates/section/card-container/card-container.section';
import schemaToArgs from "../../../utils/schemaToArgs";

const controlArgs = schemaToArgs(component.schema);
const Template = (args) => demo({...args});

export default {
  title: 'Cards/Image CTA',
  component: 'Grid',
  argTypes: controlArgs,
};

export const Grid = Template.bind({});
Grid.storyName = 'Grid';
Grid.args = {
      header: 'center',
      outerSpacing: 'xs',
      mainContainer: {
        width: '8',
        innerSpacing: 'xs',
      },
      desktopDisplay: {
        displayType: 'grid',
        numberOfColumns: 2,
        cardSpacing: '11',
        cardAlignment: 'center',
      },
      mobileDisplay: {
        displayType: 'slider',
        slideWidth: 'full',
      },
    };
