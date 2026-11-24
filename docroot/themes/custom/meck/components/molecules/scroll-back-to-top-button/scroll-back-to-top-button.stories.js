import ScrollBackToTopButton from './demo.twig';
import component from './scroll-back-to-top-button.component';
import schemaToArgs from '../../../utils/schemaToArgs';

import('./scroll-back-to-top-button');

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Building blocks/Molecules/Scroll back to top button',
  component: 'Scroll back to top button',
  argTypes: controlArgs,
};

export const Default = (args) => ScrollBackToTopButton({...args});
Default.args = {
  title: "Back To Top",
};
