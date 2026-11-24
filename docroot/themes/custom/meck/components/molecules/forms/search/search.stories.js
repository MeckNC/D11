import search from './search.twig';
import searchSpanish from './search-spanish.twig';
import component from './search.component';
import schemaToArgs from "../../../../utils/schemaToArgs";
import('./search');

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Molecules/Forms/Search',
  component: 'Search',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Search component

Source: https://designsystem.digital.gov/components/search/
`,
      },
    },
  },
};

export const Search = (args) => search({...args});
Search.args = {
  textInput: {
    inputBox: {
      id: 'search-field-search-field',
      name: 'search',
      type: 'search',
    },
    label: {
      id: 'search-field-search-field',
      text: ' Search ',
      classNames: 'usa-sr-only',
    },
  },
  button:{
    text: '<span class="usa-search__submit-text">Search</span>',
    image: {
      src: '/images/uswds/usa-icons-bg/search--white.svg',
      classNames: 'usa-search__submit-icon',
      alt: 'Search',
    },
    type: 'submit',
  },
};

export const SearchBigVariant = (args) => search({...args});
SearchBigVariant.args = {
  textInput: {
    inputBox: {
      id: 'search-field-en-big',
      name: 'search',
      type: 'search',
    },
    label: {
      id: 'search-field-en-big',
      text: ' Search ',
      classNames: 'usa-sr-only',
    },
  },
  button:{
    text: '<span class="usa-search__submit-text">Search</span>',
    image: {
      src: '/images/uswds/usa-icons-bg/search--white.svg',
      classNames: 'usa-search__submit-icon',
      alt: 'Search',
    },
    type: 'submit',
  },
  size: 'big',
};

export const SearchSmallVariant = (args) => search({...args});
SearchSmallVariant.args = {
  textInput: {
    inputBox: {
      id: 'search-field-en-small',
      name: 'search',
      type: 'search',
    },
    label: {
      id: 'search-field-en-small',
      text: ' Search ',
      classNames: 'usa-sr-only',
    },
  },
  button:{
    image: {
      src: '/images/uswds/usa-icons-bg/search--white.svg',
      classNames: 'usa-search__submit-icon',
      alt: 'Search',
    },
    type: 'submit',
  },
  size: 'small',
};

export const SearchSpanish = (args) => searchSpanish({...args});
SearchSpanish.args = {
  textInput: {
    inputBox: {
      id: 'search-field-es',
      name: 'search',
      type: 'search',
    },
    label: {
      id: 'search-field-es',
      text: ' Buscar ',
      classNames: 'usa-sr-only',
    },
  },
  button:{
    text: '<span class="usa-search__submit-text">Buscar</span>',
    image: {
      src: '/images/uswds/usa-icons-bg/search--white.svg',
      classNames: 'usa-search__submit-icon',
      alt: 'Buscar',
    },
    type: 'submit',
  },
};

export const SearchSpanishBigVariant = (args) => searchSpanish({...args});
SearchSpanishBigVariant.args = {
  textInput: {
    inputBox: {
      id: 'search-field-es',
      name: 'search',
      type: 'search',
    },
    label: {
      id: 'search-field-es',
      text: ' Buscar ',
      classNames: 'usa-sr-only',
    },
  },
  button:{
    text: '<span class="usa-search__submit-text">Buscar</span>',
    image: {
      src: '/images/uswds/usa-icons-bg/search--white.svg',
      classNames: 'usa-search__submit-icon',
      alt: 'Buscar',
    },
    type: 'submit',
  },
  size: 'big',
};

export const SearchSpanishSmallVariant = (args) => searchSpanish({...args});
SearchSpanishSmallVariant.args = {
  textInput: {
    inputBox: {
      id: 'search-field-es',
      name: 'search',
      type: 'search',
    },
    label: {
      id: 'search-field-es',
      text: ' Buscar ',
      classNames: 'usa-sr-only',
    },
  },
  button:{
    image: {
      src: '/images/uswds/usa-icons-bg/search--white.svg',
      classNames: 'usa-search__submit-icon',
      alt: 'Buscar',
    },
    type: 'submit',
  },
  size: 'small',
};


