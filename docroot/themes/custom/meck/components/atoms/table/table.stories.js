import table from './table.twig';
import component from './table.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import './table';

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Atoms/Table',
  component: 'Table',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Table component

Source: https://designsystem.digital.gov/components/table/
`,
      },
    },
  },
};

export const Table = (args) => table({...args});
Table.args = {
  headers: [[
    {
      text: 'Document title',
    },
    {
      text: 'Description',
    },
    {
      text: 'Year',
    },
  ]],
  rows: [
    [
      {
        text: 'Declaration of Independence',
      },
      {
        text: 'Statement adopted by the Continental Congress declaring independence from the British Empire.',
      },
      {
        text: '1776',
      },
    ],
    [
      {
        text: 'Bill of Rights',
      },
      {
        text: 'The first ten amendments of the U.S. Constitution guaranteeing rights and freedoms.',
      },
      {
        text: '1791',
      },
    ],
    [
      {
        text: 'Declaration of Sentiments',
      },
      {
        text: 'A document written during the Seneca Falls Convention outlining the rights that American women should be entitled to as citizens.',
      },
      {
        text: '1848',
      },
    ],
    [
      {
        text: 'Emancipation Proclamation',
      },
      {
        text: 'An executive order granting freedom to slaves in designated southern states.',
      },
      {
        text: '1863',
      },
    ],
  ],
  caption: 'A table shows information in columns and rows.',
};

export const BorderlessTable = (args) => table({...args});
BorderlessTable.args = {
  headers: [[
    {
      text: 'Document title',
    },
    {
      text: 'Description',
    },
    {
      text: 'Year',
    },
  ]],
  rows: [
    [
      {
        text: 'Declaration of Independence',
      },
      {
        text: 'Statement adopted by the Continental Congress declaring independence from the British Empire.',
      },
      {
        text: '1776',
      },
    ],
    [
      {
        text: 'Bill of Rights',
      },
      {
        text: 'The first ten amendments of the U.S. Constitution guaranteeing rights and freedoms.',
      },
      {
        text: '1791',
      },
    ],
    [
      {
        text: 'Declaration of Sentiments',
      },
      {
        text: 'A document written during the Seneca Falls Convention outlining the rights that American women should be entitled to as citizens.',
      },
      {
        text: '1848',
      },
    ],
    [
      {
        text: 'Emancipation Proclamation',
      },
      {
        text: 'An executive order granting freedom to slaves in designated southern states.',
      },
      {
        text: '1863',
      },
    ],
  ],
  caption: 'Borderless table: A borderless table can be useful when you want the information to feel more a part of the text it accompanies and extends.',
  borderless: true,
};

export const ScrollableTable = (args) => table({...args});
ScrollableTable.args = {
  headers: [
    [
      {
        text: 'Federal Budget Baseline Projections',
        rowspan: 2,
      },
      {
        text: '2017',
        colspan: 2,
      },
      {
        text: '2018',
        colspan: 2,
      },
      {
        text: '2019',
        colspan: 2,
      },
      {
        text: '2020',
        colspan: 2,
      },
      {
        text: '2021',
        colspan: 2,
      },
      {
        text: 'Hist. Avg.',
        colspan: 2,
      },
    ],
    [
      {
        text: '%GDP',
      },
      {
        text: 'USD*',
      },
      {
        text: '%GDP',
      },
      {
        text: 'USD*',
      },
      {
        text: '%GDP',
      },
      {
        text: 'USD*',
      },
      {
        text: '%GDP',
      },
      {
        text: 'USD*',
      },
      {
        text: '%GDP',
      },
      {
        text: 'USD*',
      },
      {
        text: '%GDP',
      },
      {
        text: 'USD*',
      },
    ],
  ],
  rows: [
    [
      {text: 'Revenue'},
      {text: '17.2%'},
      {text: '3,316'},
      {text: '16.4%'},
      {text: '3,338'},
      {text: '16.3%'},
      {text: '3,490'},
      {text: '16.7%'},
      {text: '3,678'},
      {text: '17.2%'},
      {text: '3,827%'},
      {text: '17.4%'},
      {text: '3,381'},
    ],
    [
      {text: 'Outlays'},
      {text: '20.6%'},
      {text: '3,982'},
      {text: '20.2%'},
      {text: '4,142'},
      {text: '16.3%'},
      {text: '4,470'},
      {text: '16.7%'},
      {text: '3,678'},
      {text: '21.6%'},
      {text: '3,827%'},
      {text: '20.3%'},
      {text: '4,198'},
    ],
    [
      {text: 'Budget Deficit'},
      {text: '17.2%'},
      {text: '3,316'},
      {text: '16.4%'},
      {text: '804'},
      {text: '4.6%'},
      {text: '3,490'},
      {text: '16.7%'},
      {text: '3,678'},
      {text: '4.9%'},
      {text: '3,827%'},
      {text: '17.4%'},
      {text: '483'},
    ],
    [
      {text: 'Debt Held by Public'},
      {text: '16.4%'},
      {text: '3,338'},
      {text: '16.3%'},
      {text: '3,490'},
      {text: '17.2%'},
      {text: '3,316'},
      {text: '17.2%'},
      {text: '3,827%'},
      {text: '16.7%'},
      {text: '3,678'},
      {text: '17.4%'},
      {text: '3,381'},
    ],
  ],
  caption: 'Scrollable table: A scrollable table is ideal for dense, tabular data.',
  scrollable: true,
};

export const StackedTable = (args) => table({...args});
StackedTable.args = {
  headers: [[
    {
      text: 'Document title',
    },
    {
      text: 'Description',
    },
    {
      text: 'Year',
    },
  ]],
  rows: [
    [
      {
        text: 'Declaration of Independence',
        data_label: "Document title",
      },
      {
        text: 'Statement adopted by the Continental Congress declaring independence from the British Empire.',
        data_label: 'Description',
      },
      {
        text: '1776',
        data_label: 'Year',
      },
    ],
    [
      {
        text: 'Bill of Rights',
        data_label: "Document title",
      },
      {
        text: 'The first ten amendments of the U.S. Constitution guaranteeing rights and freedoms.',
        data_label: 'Description',
      },
      {
        text: '1791',
        data_label: 'Year',
      },
    ],
    [
      {
        text: 'Declaration of Sentiments',
        data_label: "Document title",
      },
      {
        text: 'A document written during the Seneca Falls Convention outlining the rights that American women should be entitled to as citizens.',
        data_label: 'Description',
      },
      {
        text: '1848',
        data_label: 'Year',
      },
    ],
    [
      {
        text: 'Emancipation Proclamation',
        data_label: "Document title",
      },
      {
        text: 'An executive order granting freedom to slaves in designated southern states.',
        data_label: 'Description',
      },
      {
        text: '1863',
        data_label: 'Year',
      },
    ],
  ],
  caption: 'Responsive stacked table',
  stacked: true,
};

export const StackedTableWithHeader = (args) => table({...args});
StackedTableWithHeader.args = {
  headers: [[
    {
      text: 'Document title',
    },
    {
      text: 'Description',
    },
    {
      text: 'Year',
    },
  ]],
  rows: [
    [
      {
        text: 'Declaration of Independence',
        data_label: "Document title",
      },
      {
        text: 'Statement adopted by the Continental Congress declaring independence from the British Empire.',
        data_label: 'Description',
      },
      {
        text: '1776',
        data_label: 'Year',
      },
    ],
    [
      {
        text: 'Bill of Rights',
        data_label: "Document title",
      },
      {
        text: 'The first ten amendments of the U.S. Constitution guaranteeing rights and freedoms.',
        data_label: 'Description',
      },
      {
        text: '1791',
        data_label: 'Year',
      },
    ],
    [
      {
        text: 'Declaration of Sentiments',
        data_label: "Document title",
      },
      {
        text: 'A document written during the Seneca Falls Convention outlining the rights that American women should be entitled to as citizens.',
        data_label: 'Description',
      },
      {
        text: '1848',
        data_label: 'Year',
      },
    ],
    [
      {
        text: 'Emancipation Proclamation',
        data_label: "Document title",
      },
      {
        text: 'An executive order granting freedom to slaves in designated southern states.',
        data_label: 'Description',
      },
      {
        text: '1863',
        data_label: 'Year',
      },
    ],
  ],
  caption: 'Responsive stacked table with header',
  stacked_header: true,
};

export const SortableTable = (args) => table({...args});
SortableTable.args = {
  headers: [[
    {
      text: 'Alphabetical',
      sortable: true,
    },
    {
      text: 'Month',
      sortable: true,
    },
    {
      text: 'Percent',
      sortable: true,
    },
    {
      text: 'Count',
      sortable: true,
    },
    {
      text: 'Rank (Ordinal)',
      sortable: true,
    },
    {
      text: 'Rank (Cardinal)',
      sortable: true,
    },
    {
      text: 'Unix Timestamp',
      sortable: true,
    },
  ]],
  rows: [
    [
      {
        text: 'Tango',
      },
      {
        text: 'March',
        data_sort_value: 3,
      },
      {
        text: '20.6%',
        data_sort_value: 0.206,
      },
      {
        text: '23,612',
        data_sort_value: 23612,
      },
      {
        text: 'Third',
        data_sort_value: 3,
      },
      {
        text: '3rd',
        data_sort_value: 3,
      },
      {
        text: 'March 27, 2012',
        data_sort_value: 1332884673452,
      },
    ],
    [
      {
        text: 'Foxtrot',
      },
      {
        text: 'April',
        data_sort_value: 4,
      },
      {
        text: '2.6%',
        data_sort_value: 0.026,
      },
      {
        text: '-32',
        data_sort_value: -32,
      },
      {
        text: 'First',
        data_sort_value: 1,
      },
      {
        text: '1st',
        data_sort_value: 1,
      },
      {
        text: 'April 9, 2021',
        data_sort_value: 1617974313232,
      },
    ],
    [
      {
        text: 'Hilo',
      },
      {
        text: 'January',
        data_sort_value: 1,
      },
      {
        text: '-3.6%',
        data_sort_value: -0.036,
      },
      {
        text: '0.002',
        data_sort_value: 0.002,
      },
      {
        text: 'Second',
        data_sort_value: 2,
      },
      {
        text: '2nd',
        data_sort_value: 2,
      },
      {
        text: 'January 20, 2021',
        data_sort_value: 1611169964684,
      },
    ],
  ],
  caption: 'Sortable table example',
  scrollable: true,
};
