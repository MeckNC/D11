import officeLocation from './office-location.twig';
import component from './office-location.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Building blocks/Molecules/Office location',
  component: 'Office location',
  argTypes: controlArgs,
};

export const OfficeLocation = (args) => officeLocation({...args});
OfficeLocation.args = {
  title: 'About Us',
  locationLabel: 'Business Office',
  officeLocation:{
    address1: '2145 Suttle Avenue',
    city: 'Charlotte',
    state: 'NC',
    zipcode: '28208',
    url: 'https://goo.gl/maps/w3fqKzN5R4tq7Dcf7',
  },
  hoursLabel: 'Business Hours',
  officeHours: 'Mon-Fri 7 a.m. - 4 p.m.',
  contactLabel: 'Contact Info',
  phone: '980-314-2900',
  email: 'clerk@mecknc.gov',
};

export const OfficeLocationNoTitle = (args) => officeLocation({...args});
OfficeLocationNoTitle.args = {
  title: '',
  locationLabel: 'Business Office',
  officeLocation:{
    address1: '2145 Suttle Avenue',
    city: 'Charlotte',
    state: 'NC',
    zipcode: '28208',
    url: 'https://goo.gl/maps/w3fqKzN5R4tq7Dcf7',
  },
  hoursLabel: 'Business Hours',
  officeHours: 'Mon-Fri 7 a.m. - 4 p.m.',
  contactLabel: 'Contact Info',
  phone: '980-314-2900',
  email: 'clerk@mecknc.gov',
};

export const OfficeLocationNoHoursLabel = (args) => officeLocation({...args});
OfficeLocationNoHoursLabel.args = {
  title: '',
  locationLabel: 'Business Office',
  officeLocation:{
    address1: '2145 Suttle Avenue',
    city: 'Charlotte',
    state: 'NC',
    zipcode: '28208',
    url: 'https://goo.gl/maps/w3fqKzN5R4tq7Dcf7',
  },
  hoursLabel: '',
  officeHours: 'Mon-Fri 7 a.m. - 4 p.m.',
  contactLabel: 'Contact Info',
  phone: '980-314-2900',
  email: 'clerk@mecknc.gov',
};
