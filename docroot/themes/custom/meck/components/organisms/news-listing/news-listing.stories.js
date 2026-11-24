import searchResults from './news-listing.twig';
import component from './news-listing.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Dynamic components/News listing',
  component: 'News listing',
  argTypes: controlArgs,
};

export const Default = (args) => searchResults({...args});
Default.args = {
  items: [
    {
      title: 'Park And Recreation',
      url: 'https://google.com',
      summary: 'The Mecklenburg County Park and Recreation Department is home to 230 parks and facilities located on more than 21,000 acres of parkland throughout Mecklenburg County.',
    },
    {
      title: 'Park And Recreation',
      url: '#',
      summary: 'The Mecklenburg County Park and Recreation Department is home to 230 parks and facilities located on more than 21,000 acres of parkland throughout Mecklenburg County.',
    },
    {
      title: 'Park And Recreation',
      url: '#',
      summary: 'The Mecklenburg County Park and Recreation Department is home to 230 parks and facilities located on more than 21,000 acres of parkland throughout Mecklenburg County.',
    },
    {
      title: 'Park And Recreation',
      url: '#',
      summary: 'The Mecklenburg County Park and Recreation Department is home to 230 parks and facilities located on more than 21,000 acres of parkland throughout Mecklenburg County.',
    },
  ],
};
