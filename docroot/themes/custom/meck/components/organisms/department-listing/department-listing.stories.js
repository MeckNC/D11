import departmentListing from './_demo.twig';
import component from './department-listing.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import desktopImage from '../../../images/storybook/image-styles/1048x360.png';
import mobileImage from '../../../images/storybook/image-styles/1024x180.png'

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Dynamic components/Department listing',
  component: 'Department listing',
  argTypes: controlArgs,
};

export const Demo = (args) => departmentListing({...args});
Demo.args = {
  image: {
    image: {
      src: desktopImage,
      alt: 'sample alt text'
    },
    sources: [
      {
        srcset: desktopImage + ' 1x',
        media: 'all and (min-width: 1024px)',
        type: 'image/png'
      },
      {
        srcset: mobileImage + ' 1x',
        media: '',
        type: 'image/png'
      }
    ],
  },
  title: 'Placeholder',
  details: '<p>Find helpful links to guide you to information about the Mecklenburg County team and the services we provide.</p>',
  highlight: 'secondary-color-green',
};
