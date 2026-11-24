import address from './address.twig';
import component from './address.component';
import schemaToArgs from '../../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Dynamic components/Content field/Address',
  component: 'Address',
  argTypes: controlArgs,
};

export const Default = (args) => address({...args});
Default.args = {
  streetAddress1: '3205',
  streetAddress2: 'Freedom Drive',
  city: 'Charlotte',
  state: 'NC',
  zip: '28208',
  locationUrl: '',
  addressMultiLine: false,
  locationLabelHidden: false,
};

export const NoStreetAddress1 = (args) => address({...args});
NoStreetAddress1.args = {
  streetAddress2: 'Street address 2',
  city: 'City',
  state: 'State',
  zip: '441502',
  locationUrl: '',
  addressMultiLine: true,
  locationLabelHidden: false,
};

export const NoStreetAddress2 = (args) => address({...args});
NoStreetAddress2.args = {
  streetAddress1: 'Street address 1',
  city: 'City',
  state: 'State',
  zip: '441502',
  locationUrl: '',
  addressMultiLine: true,
  locationLabelHidden: false,
};

export const NoCity = (args) => address({...args});
NoCity.args = {
  streetAddress1: 'Street address 1',
  streetAddress2: 'Street address 2',
  state: 'State',
  zip: '441502',
  locationUrl: '',
  addressMultiLine: true,
  locationLabelHidden: false,
};

export const NoState = (args) => address({...args});
NoState.args = {
  streetAddress1: 'Street address 1',
  streetAddress2: 'Street address 2',
  city: 'City',
  zip: '441502',
  locationUrl: '',
  addressMultiLine: true,
  locationLabelHidden: false,
};

export const NoZip = (args) => address({...args});
NoZip.args = {
  streetAddress1: 'Street address 1',
  streetAddress2: 'Street address 2',
  city: 'City',
  state: 'State',
  locationUrl: '',
  addressMultiLine: true,
  locationLabelHidden: false,
};



