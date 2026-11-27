import demo from './_demo.twig';
import component from '../../templates/section/card-container/card-container.section';
import schemaToArgs from "../../../utils/schemaToArgs";

const controlArgs = schemaToArgs(component.schema);
const Template = (args) => demo({...args});

export default {
  title: 'Cards/Person content',
  component: 'Grid',
  argTypes: controlArgs,
};

export const Grid = Template.bind({});
Grid.storyName = 'Grid';
Grid.args = {
      header: 'center',
      bgColor: 'color-faded-purple',
      mainContainer: {
        width: '12',
        outerSpacing: 'lg',
        innerSpacing: 'remove',
      },
      desktopDisplay: {
        displayType: 'slider',
        slideShowItems: 4,
      },
      mobileDisplay: {
        displayType: 'slider',
        slideWidth: 'full',
      },
    };
