import link from './button-link.twig';
import component from './button-link.component';
import schemaToArgs from "../../../../utils/schemaToArgs";

const controlArgs = schemaToArgs(component.schema);
const Template = (args) => link({...args});

export default {
  title: 'Building blocks/Atoms/Link/Button Link',
  component: 'Button-link',
  argTypes: controlArgs,
};

export const Primary = Template.bind({});
Primary.storyName = 'Primary';
Primary.args = {
        link: {title:'This is a button link', url: '#'},
        buttonStyle: 'secondary'
        };

export const PrimaryDarkBackground = Template.bind({});
PrimaryDarkBackground.storyName = 'Primary dark background';
PrimaryDarkBackground.args = {
        link: {title:'This is a button link', url: '#'},
        buttonStyle: 'secondary_dark_bg'
        };

export const Secondary = Template.bind({});
Secondary.storyName = 'Secondary';
Secondary.args = {
        link: {title:'This is a button link', url: '#'},
        buttonStyle: 'outline'
        };
