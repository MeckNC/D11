import personInfo from './person-info.twig';
import component from './person-info.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import image from '../../../images/storybook/image-styles/400x400.png'

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Dynamic components/Person - Info',
  component: 'Person info',
  argTypes: controlArgs,
};

export const Default = (args) => personInfo({...args});
Default.args = {
  officeLocation: {
    address1: 'Address line 1',
    address2: 'Address line 2',
    zipcode: '28208',
    city: 'Charlotte',
    state: 'NC',
  },
  email: 'elaine.powell.example@meckco.gov',
  phoneNumber: '555-555-5555',
  officeHours: 'Mon-Fri 7 a.m. - 4 p.m.',
  image: {
    src: image,
    alt: 'Elaine Powell'
  },
  socialIcons: {
    title: 'Follow Me',
    highlight: 'secondary-color-blue',
    align: 'left',
    social: [
      {
        icon: 'facebook-f',
        url: '#',
      },
      {
        icon: 'twitter',
        url: '#',
      },
      {
        icon: 'linkedin-in',
        url: '#',
      },
    ],
  }
};
