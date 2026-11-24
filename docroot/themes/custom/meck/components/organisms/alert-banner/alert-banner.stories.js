import alertBanner from './alert-banner.twig';
import component from './alert-banner.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Banners/Alert banner',
  component: 'Alert banner',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const InformativeStatus = (args) => alertBanner({ ...args });
InformativeStatus.args =  {
  heading: 'Informative status',
  text: 'This is a succinct, helpful message.',
  type: 'info',
};

export const Warning = (args) => alertBanner({ ...args });
Warning.args =  {
  heading: 'Warning status',
  text: 'This is a succinct, helpful message.',
  type: 'warning',
};

export const Error = (args) => alertBanner({ ...args });
Error.args =  {
  heading: 'Error status',
  text: 'This is a succinct, helpful message.',
  type: 'error',
};

export const Success = (args) => alertBanner({ ...args });
Success.args =  {
  heading: 'Success status',
  text: 'This is a succinct, helpful message.',
  type: 'success',
};
