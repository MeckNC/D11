import search from './site-search.twig';
import component from './site-search.component';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Banners/Homepage search',
  component: 'Homepage search',
  argTypes: controlArgs,
};

export const Search = (args) => search({...args});
Search.args = {
  title: 'Search Mecklenburg County',
};
