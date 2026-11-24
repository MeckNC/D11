import gridDemo from './_demo.twig';
import component from './grid.section';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Templates/Section/Grid',
  component: 'Grid',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Grid component

Source: https://designsystem.digital.gov/utilities/layout-grid/
`,
      },
    },
  },
};

export const Grid = (args) => gridDemo({...args});
Grid.args = {
  bgColor: 'none',
  outerSpacing: 'remove',
  innerSpacing: 'remove',
  gridRows: [
    {
      gridColumns: [
        {desktopWidth: ' '},
        {desktopWidth: ' '},
        {desktopWidth: ' '},
      ],
    },
  ],
};

export const AutoLayoutGrid = (args) => gridDemo({...args});
AutoLayoutGrid.args = {
  bgColor: 'none',
  outerSpacing: 'remove',
  innerSpacing: 'remove',
  gridRows: [
    {
      gridColumns: [
        {desktopWidth: '-auto'},
        {desktopWidth: '-fill'},
        {desktopWidth: '-fill'},
        {desktopWidth: '-auto'},
      ],
    },
  ],
};

export const ResponsiveGrid = (args) => gridDemo({...args});
ResponsiveGrid.args = {
  bgColor: 'none',
  outerSpacing: 'remove',
  innerSpacing: 'remove',
  gridRows: [
    {
      gridColumns: [
        {desktopWidth: '-1'},
        {desktopWidth: '-2'},
        {desktopWidth: '-3'},
        {desktopWidth: '-4'},
        {desktopWidth: '-2'},
      ],
    },
    {
      gridColumns: [
        {desktopWidth: '-8'},
        {desktopWidth: '-2'},
        {desktopWidth: '-2'},
      ],
    },
  ],
};

export const GridStacked = (args) => gridDemo({...args});
GridStacked.args = {
  bgColor: 'none',
  outerSpacing: 'remove',
  innerSpacing: 'remove',
  gridRows: [
    {
      gridColumns: [
        {desktopWidth: ' '},
        {desktopWidth: ' '},
        {desktopWidth: ' '},
      ],
    },
    {
      gridColumns: [
        {desktopWidth: '-4'},
        {desktopWidth: '-8'},
      ],
    },
  ],
};

export const GridMixAndMatch = (args) => gridDemo({...args});
GridMixAndMatch.args = {
  bgColor: 'none',
  outerSpacing: 'remove',
  innerSpacing: 'remove',
  gridRows: [
    {
      gridColumns: [
        {desktopWidth: '-8'},
        {desktopWidth: '-4', widescreenWidth:'-6'},
      ],
    },
    {
      gridColumns: [
        {desktopWidth: '-4', widescreenWidth: '-6'},
        {desktopWidth: '-4', widescreenWidth: '-6'},
        {desktopWidth: '-4', widescreenWidth: '-6'},
      ],
    },
    {
      gridColumns: [
        {desktopWidth: '-3', mobileWidth: '-6'},
        {desktopWidth: '-3', mobileWidth: '-6'},
        {desktopWidth: '-3', mobileWidth: '-6'},
        {desktopWidth: '-3', mobileWidth: '-6'},
      ],
    },
  ],
};

/*export const GridOffsetting = (args) => gridDemo({...args});
GridOffsetting.args = {
  gridRows: [
    {
      gridColumns: [
        {desktopWidth: '-8', offset: 4},
      ],
    },
  ],
};*/

/*export const GridGutters = (args) => gridDemo({...args});
GridGutters.args = {
  gridRows: [
    {
      gridColumns: [
        {desktopWidth: '-4'},
        {desktopWidth: '-4'},
        {desktopWidth: '-4'},
      ],
      gutter: 'grid-gap',
    },
  ],
};*/
