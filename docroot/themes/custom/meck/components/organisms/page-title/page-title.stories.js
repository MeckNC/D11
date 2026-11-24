import pageTitle from './page-title.twig';
import component from './page-title.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Heroes/Page title',
  component: 'Page title',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const Default = (args) => pageTitle({...args});
Default.args = {
  title: "Disposal & Recycling",
  heroBgColor: "gradient-color-purple"
};

export const AutoTitle = (args) => pageTitle({...args});
AutoTitle.args = {
  title: "",
  heroBgColor: "gradient-color-purple"
};

export const WithSubTitle = (args) => pageTitle({...args});
WithSubTitle.args = {
  title: "Disposal & Recycling",
  subTitle: "Reduce, Reuse, Recycle",
  heroBgColor: "gradient-color-purple"
};
