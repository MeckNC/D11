import button from './button.twig';
import component from './button.component';
import schemaToArgs from "../../../utils/schemaToArgs";

const controlArgs = schemaToArgs(component.schema);
const Template = (args) => button({...args});

export default {
  title: 'Column content/Button',
  component: 'Button',
  argTypes: controlArgs,
};

export const PrimaryButton = Template.bind({});
PrimaryButton.storyName = 'Primary button';
PrimaryButton.args = {text: 'Button', style: 'secondary'};

export const ButtonDarkBackground = Template.bind({});
ButtonDarkBackground.storyName = 'Button dark background';
ButtonDarkBackground.args = {text: 'Button', style: 'secondary_dark_bg'};

export const SecondaryButton = Template.bind({});
SecondaryButton.storyName = 'Secondary button';
SecondaryButton.args = {text: 'Button', style: 'outline'};

export const DisabledButton = Template.bind({});
DisabledButton.storyName = 'Disabled button';
DisabledButton.args = {text:'Button', style: 'disabled'};

export const SecondaryDisabledButton = Template.bind({});
SecondaryDisabledButton.storyName = 'Secondary disabled button';
SecondaryDisabledButton.args = {text:'Button', style: 'secondary_disabled',};

export const UnstyledButton = Template.bind({});
UnstyledButton.storyName = 'Unstyled button';
UnstyledButton.args = {text:'Button', unstyled: true};
