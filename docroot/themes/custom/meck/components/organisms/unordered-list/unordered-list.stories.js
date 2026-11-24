import unorderedList from './unordered-list.twig';
import component from './unordered-list.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Banners/Unordered list',
  component: 'Unordered list',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

let subText = '<p>\n' +
  '      Many of the unaccepted items below can be taken to retailers, or any of the recycled through separate systems.\n <br>' +
  '      four <a class="usa-link" href="#" target="_blank">Mecklenburg County Full Service Recycling Centers</a> where they are\n <br>' +
  '      recycled through separate systems.\n <br></p>';

export const Default = (args) => unorderedList({...args});
Default.args = {
  heading: '2',
  displayHeading: '4',
  title: 'Important Notes On Recycling',
  highlight: 'primary-color-poppy-red',
  background: 'color-faded-purple',
  subText: subText,
  columns: [
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
        {text: 'Wire Hangers'},
        {text: 'Sharp Object'},
      ],
    },
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
        {text: 'Wire Hangers'},
        {text: 'Sharp Object'},
      ],
    },
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
        {text: 'Wire Hangers'},
        {text: 'Sharp Object'},
      ],
    },
  ],
};

export const OneColumn = (args) => unorderedList({...args});
OneColumn.args = {
  heading: '2',
  displayHeading: '4',
  title: 'Important Notes On Recycling',
  highlight: 'primary-color-poppy-red',
  background: 'color-faded-purple',
  subText: subText,
  columns: [
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
      ],
    },
  ],
};

export const TwoColumn = (args) => unorderedList({...args});
TwoColumn.args = {
  heading: '2',
  displayHeading: '4',
  title: 'Important Notes On Recycling',
  highlight: 'primary-color-poppy-red',
  background: 'color-faded-purple',
  subText: subText,
  columns: [
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
      ],
    },
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
        {text: 'Wire Hangers'},
        {text: 'Sharp Object'},
      ],
    },
  ],
};

export const FourColumn = (args) => unorderedList({...args});
FourColumn.args = {
  heading: '2',
  displayHeading: '4',
  title: 'Important Notes On Recycling',
  highlight: 'primary-color-poppy-red',
  background: 'color-faded-purple',
  subText: subText,
  columns: [
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
      ],
    },
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
        {text: 'Wire Hangers'},
        {text: 'Sharp Object'},
      ],
    },
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
      ],
    },
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
      ],
    },
  ],
};

export const NoSubText = (args) => unorderedList({...args});
NoSubText.args = {
  heading: '2',
  displayHeading: '4',
  title: 'Important Notes On Recycling',
  highlight: 'primary-color-poppy-red',
  background: 'color-faded-purple',
  columns: [
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
        {text: 'Wire Hangers'},
        {text: 'Sharp Object'},
      ],
    },
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
        {text: 'Wire Hangers'},
        {text: 'Sharp Object'},
      ],
    },
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
        {text: 'Wire Hangers'},
        {text: 'Sharp Object'},
      ],
    },
  ],
};

export const DifferentIcons = (args) => unorderedList({...args});
DifferentIcons.args = {
  heading: '2',
  displayHeading: '4',
  title: 'Important Notes On Recycling',
  highlight: 'primary-color-poppy-red',
  background: 'color-faded-purple',
  subText: subText,
  columns: [
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
        {text: 'Wire Hangers'},
        {text: 'Sharp Object'},
      ],
    },
    {
      icon: {
        faIcon: 'check',
        faStyle: 'solid',
        color: 'primary-color-teal',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
        {text: 'Wire Hangers'},
        {text: 'Sharp Object'},
      ],
    },
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
        {text: 'Wire Hangers'},
        {text: 'Sharp Object'},
      ],
    },
  ],
};

export const DifferentListLength = (args) => unorderedList({...args});
DifferentListLength.args = {
  heading: '2',
  displayHeading: '4',
  title: 'Important Notes On Recycling',
  highlight: 'primary-color-poppy-red',
  background: 'color-faded-purple',
  subText: subText,
  columns: [
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
      ],
    },
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
        {text: 'Wire Hangers'},
        {text: 'Sharp Object'},
      ],
    },
    {
      icon: {
        faIcon: 'xmark',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
      list: [
        {text: 'Cords'},
        {text: 'Syringes'},
        {text: 'Batteries'},
      ],
    },
  ],
};
