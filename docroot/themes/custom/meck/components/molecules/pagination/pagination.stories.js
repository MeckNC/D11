import pagination from './pagination.twig';
import component from './pagination.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Page structure/Pagination',
  component: 'Pagination',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Pagination component

Source: https://designsystem.digital.gov/components/pagination/
`,
      },
    },
  },
};

export const FirstPage = (args) => pagination({...args});
FirstPage.args = {
  items: {
    next: {
      href: '#',
    },
    pages: [
      {
        text: '1',
        href: '#',
      },
      {
        text: '2',
        href: '#',
      },
      {
        text: '3',
        href: '#',
      },
      {
        text: '4',
        href: '#',
      },
      {
        text: '5',
        href: '#',
      },
    ],
  },
  ellipses: {
    next: 'true',
  },
  current: 1,
};

export const Middle = (args) => pagination({...args});
Middle.args = {
  items: {
    previous: {
      href: '#',
    },
    next: {
      href: '#',
    },
    pages: [
      {
        text: '2',
        href: '#',
      },
      {
        text: '3',
        href: '#',
      },
      {
        text: '4',
        href: '#',
      },
      {
        text: '5',
        href: '#',
      },
      {
        text: '6',
        href: '#',
      },
    ],
  },
  ellipses: {
    previous: 'true',
    next: 'true',
  },
  current: 4,
};

export const LastPage = (args) => pagination({...args});
LastPage.args = {
  items: {
    previous: {
      href: '#',
    },
    pages: [
      {
        text: '5',
        href: '#',
      },
      {
        text: '6',
        href: '#',
      },
      {
        text: '7',
        href: '#',
      },
      {
        text: '8',
        href: '#',
      },
      {
        text: '9',
        href: '#',
      },
    ],
  },
  ellipses: {
    previous: 'true',
  },
  current: 9,
};
