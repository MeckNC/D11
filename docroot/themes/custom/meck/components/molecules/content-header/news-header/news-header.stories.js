import newsHeader from './news-header.twig';
import component from './news-header.component';
import schemaToArgs from '../../../../utils/schemaToArgs';
import image from '../../../../images/storybook/image-styles/568x414.png'

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Dynamic components/Content header/News header',
  component: 'News header',
  argTypes: controlArgs,
};

export const Default = (args) => newsHeader({...args});
Default.args = {
  title: 'A sample news',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  published_date: '2022-04-10',
  facilities: [
    {facility: 'Facility 1'},
    {facility: 'Facility 2'},
  ],
};

export const WithoutFacility = (args) => newsHeader({...args});
WithoutFacility.args = {
  title: 'A sample news',
  image: {
    src: image,
    alt: 'Some example alt text'
  },
  published_date: '2022-04-10',
};

export const WithoutImage = (args) => newsHeader({...args});
WithoutImage.args = {
  title: 'A sample news',
  published_date: '2022-04-10',
  facilities: [
    {facility: 'Facility 1'},
    {facility: 'Facility 2'},
  ],
};

export const WithoutImageAndFacility = (args) => newsHeader({...args});
WithoutImageAndFacility.args = {
  title: 'A sample news',
  published_date: '2022-04-10',
};
