import searchResults from './search-results.twig';
import component from './search-results.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Dynamic components/Search results',
  component: 'Search results',
  argTypes: controlArgs,
};

export const Default = (args) => searchResults({...args});
Default.args = {
  searchResultItems: [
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
