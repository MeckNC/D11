import eventHeader from './event-header.twig';
import component from './event-header.component';
import schemaToArgs from '../../../../utils/schemaToArgs';
import image from '../../../../images/storybook/image-styles/568x414.png'

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Dynamic components/Content header/Event header',
  component: 'Event header',
  argTypes: controlArgs,
};

export const Default = (args) => eventHeader({...args});
Default.args = {
  title: 'Event title',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  datetime: '<div>\n' +
    '  <span class="smart-date--date">\n' +
    '    <time dateTime="2022-12-25T14:00:00-05:00">\n' +
    '      <span class="date-label">Date: </span>\n' +
    '      Sunday, Dec 25, 2022\n' +
    '    </time>\n' +
    '  </span>\n' +
    '  <br>\n' +
    '  <span class="smart-date--time">\n' +
    '    <time dateTime="2022-12-25T14:00:00-05:00">\n' +
    '      <span class="time-label">Time: </span>2 - \n' +
    '    </time>\n' +
    '    <time dateTime="2022-12-25T15:00:00-05:00">3 pm</time>\n' +
    '</span>\n' +
    '</div>',
  dateTimeDescription: 'Some description for date and time',
  category: 'Online meeting',
  location: '3205 Freedom Drive Charlotte, NC 28208',
  facilities: [
    {facility: 'Facility 1'},
    {facility: 'Facility 2'},
  ],
};

export const NoCategory = (args) => eventHeader({...args});
NoCategory.args = {
  title: 'Event title',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  datetime: '<div>\n' +
    '  <span className="smart-date--date">\n' +
    '    <time dateTime="2022-12-25T14:00:00-05:00">\n' +
    '      <span className="date-label">Date: </span>\n' +
    '      Sunday, Dec 25, 2022\n' +
    '    </time>\n' +
    '  </span>\n' +
    '  <br>\n' +
    '  <span className="smart-date--time">\n' +
    '    <time dateTime="2022-12-25T14:00:00-05:00">\n' +
    '      <span className="time-label">Time: </span>2 - \n' +
    '    </time>\n' +
    '    <time dateTime="2022-12-25T15:00:00-05:00">3 pm</time>\n' +
    '</span>\n' +
    '</div>',
  dateTimeDescription: 'Some description for date and time',
  location: '3205 Freedom Drive Charlotte, NC 28208',
  facilities: [
    {facility: 'Facility 1'},
    {facility: 'Facility 2'},
  ],
};

export const NoFacility = (args) => eventHeader({...args});
NoFacility.args = {
  title: 'Event title',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  datetime: '<div>\n' +
    '  <span className="smart-date--date">\n' +
    '    <time dateTime="2022-12-25T14:00:00-05:00">\n' +
    '      <span className="date-label">Date: </span>\n' +
    '      Sunday, Dec 25, 2022\n' +
    '    </time>\n' +
    '  </span>\n' +
    '  <br>\n' +
    '  <span className="smart-date--time">\n' +
    '    <time dateTime="2022-12-25T14:00:00-05:00">\n' +
    '      <span className="time-label">Time: </span>2 - \n' +
    '    </time>\n' +
    '    <time dateTime="2022-12-25T15:00:00-05:00">3 pm</time>\n' +
    '</span>\n' +
    '</div>',
  dateTimeDescription: 'Some description for date and time',
  category: 'Online meeting',
  location: '3205 Freedom Drive Charlotte, NC 28208',
};
