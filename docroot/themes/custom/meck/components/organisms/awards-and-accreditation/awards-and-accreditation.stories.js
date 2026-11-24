import awardsAndAccreditation from './awards-and-accreditation.twig';
import component from './awards-and-accreditation.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image168x139 from '../../../images/storybook/image-styles/169x138.png'

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Banners/Awards and accreditation',
  component: 'Awards and accreditation',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const AwardsAndAccreditation = (args) => awardsAndAccreditation({ ...args });
AwardsAndAccreditation.args = {
    title: 'Awards and Accreditations',
    heading: '3',
    displayHeading: '3',
    background: 'color-faded-purple',
    images: [
      {
        src: image168x139,
        alt: 'Awards And Accreditation Image'
      },
      {
        src: image168x139,
        alt: 'Awards And Accreditation Image'
      },
      {
        src: image168x139,
        alt: 'Awards And Accreditation Image'
      },
      {
        src: image168x139,
        alt: 'Awards And Accreditation Image'
      },
      {
        src: image168x139,
        alt: 'Awards And Accreditation Image'
      },
    ],
  };

  export const OneImage = (args) => awardsAndAccreditation({ ...args });
  OneImage.args = {
    heading: '3',
    displayHeading: '3',
    title: 'Awards and Accreditations',
    background: 'color-faded-purple',
    images: [
      {
        src: image168x139,
        alt: 'Awards And Accreditation Image'
      },
    ],
  };

