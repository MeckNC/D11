import demo from './_demo.twig';
import component from '../../templates/section/card-container/card-container.section';
import schemaToArgs from "../../../utils/schemaToArgs";

const controlArgs = schemaToArgs(component.schema);
const Template = (args) => demo({...args});

export default {
  title: 'Cards/Icon CTA',
  component: 'Grid',
  argTypes: controlArgs,
};

export const Grid = Template.bind({});
Grid.storyName = 'Grid';
Grid.args = {
      header: 'center',
      outerSpacing: 'sm',
      mainContainer: {
        width: '12',
        bgColor: 'gradient-color-teal',
        outerSpacing: 'xl',
        innerSpacing: 'remove',
        borderRadius: true,
        tag: {
          text: 'Login',
          color: 'primary-color-purple',
          position: 'left',
          },
      },
      desktopDisplay: {
        displayType: 'grid',
        numberOfColumns: 3,
        cardSpacing: '10',
        cardAlignment: 'center',
      },
      mobileDisplay: {
        displayType: 'grid',
        numberOfColumns: 1,
        cardSpacing: '10',
        cardAlignment: 'center',
      },
    };
