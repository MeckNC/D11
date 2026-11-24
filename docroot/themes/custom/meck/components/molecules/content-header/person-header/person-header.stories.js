import personHeader from './person-header.twig';
import component from './person-header.component';
import schemaToArgs from '../../../../utils/schemaToArgs';
import image from '../../../../images/storybook/image-styles/142x142.png'

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Dynamic components/Content header/Person header',
  component: 'Person header',
  argTypes: controlArgs,
};

export const Default = (args) => personHeader({...args});
Default.args = {
  title: 'Elaine Powell',
  jobTitle: 'Vice Chair',
};

export const NoJobTitle = (args) => personHeader({...args});
NoJobTitle.args = {
  title: 'Elaine Powell',
};

