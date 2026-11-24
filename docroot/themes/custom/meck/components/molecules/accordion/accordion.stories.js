import accordion from './accordion.twig';
import component from './accordion.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import './accordion';

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Molecules/Accordion',
  component: 'Accordion',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Accordion component

Source: https://designsystem.digital.gov/components/accordion/
`,
      },
    },
  },
};

export const BorderlessAccordion = (args) => accordion({...args});
BorderlessAccordion.args = {
  items: [
    {
      title: 'First Amendment',
      text: {
        value: 'Congress shall make no law respecting an establishment of religion, or\n' +
          '      prohibiting the free exercise thereof; or abridging the freedom of speech,\n' +
          '      or of the press; or the right of the people peaceably to assemble, and to\n' +
          '      petition the Government for a redress of grievances.'
      },
      id: 'a1',
      default_open: false,
    },
    {
      title: 'Second Amendment',
      text: {
        value: 'A well regulated Militia, being necessary to the security of a free State,\n' +
          '      the right of the people to keep and bear Arms, shall not be infringed.'
      },
      id: 'a2',
      default_open: false,
    },
    {
      title: 'Third Amendment',
      text: {
        value: 'No Soldier shall, in time of peace be quartered in any house, without the\n' +
          '      consent of the Owner, nor in time of war, but in a manner to be prescribed\n' +
          '      by law.'
      },
      id: 'a3',
      default_open: false,
    },
    {
      title: 'Fourth Amendment',
      text: {value: 'The right of the people to be secure in their persons, houses, papers, and effects, against unreasonable searches and seizures, shall not be violated, and no Warrants shall issue, but upon probable cause, supported by Oath or affirmation, and particularly describing the place to be searched, and the persons or things to be seized.'},
      id: 'a4',
      default_open: false,
    },
  ],
};

export const BorderedAccordion = (args) => accordion({...args});
BorderedAccordion.args = {
  items: [
    {
      title: 'First Amendment',
      text: {
        value: 'Congress shall make no law respecting an establishment of religion, or\n' +
          '      prohibiting the free exercise thereof; or abridging the freedom of speech,\n' +
          '      or of the press; or the right of the people peaceably to assemble, and to\n' +
          '      petition the Government for a redress of grievances.'
      },
      id: 'b1',
      default_open: false,
    },
    {
      title: 'Second Amendment',
      text: {
        value: 'A well regulated Militia, being necessary to the security of a free State,\n' +
          '      the right of the people to keep and bear Arms, shall not be infringed.'
      },
      id: 'b2',
      default_open: false,
    },
    {
      title: 'Third Amendment',
      text: {
        value: 'No Soldier shall, in time of peace be quartered in any house, without the\n' +
          '      consent of the Owner, nor in time of war, but in a manner to be prescribed\n' +
          '      by law.'
      },
      id: 'b3',
      default_open: false,
    },
    {
      title: 'Fourth Amendment',
      text: {value: 'The right of the people to be secure in their persons, houses, papers, and effects, against unreasonable searches and seizures, shall not be violated, and no Warrants shall issue, but upon probable cause, supported by Oath or affirmation, and particularly describing the place to be searched, and the persons or things to be seized.'},
      id: 'b4',
      default_open: false,
    },
  ],
  bordered: true,
};

export const MultiselectableAccordion = (args) => accordion({...args});
MultiselectableAccordion.args = {
  items: [
    {
      title: 'First Amendment',
      text: {
        value: 'Congress shall make no law respecting an establishment of religion, or\n' +
          '      prohibiting the free exercise thereof; or abridging the freedom of speech,\n' +
          '      or of the press; or the right of the people peaceably to assemble, and to\n' +
          '      petition the Government for a redress of grievances.'
      },
      id: 'c1',
      default_open: false,
    },
    {
      title: 'Second Amendment',
      text: {
        value: 'A well regulated Militia, being necessary to the security of a free State,\n' +
          '      the right of the people to keep and bear Arms, shall not be infringed.'
      },
      id: 'c2',
      default_open: false,
    },
    {
      title: 'Third Amendment',
      text: {
        value: 'No Soldier shall, in time of peace be quartered in any house, without the\n' +
          '      consent of the Owner, nor in time of war, but in a manner to be prescribed\n' +
          '      by law.'
      },
      id: 'c3',
      default_open: false,
    },
    {
      title: 'Fourth Amendment',
      text: {value: 'The right of the people to be secure in their persons, houses, papers, and effects, against unreasonable searches and seizures, shall not be violated, and no Warrants shall issue, but upon probable cause, supported by Oath or affirmation, and particularly describing the place to be searched, and the persons or things to be seized.'},
      id: 'c4',
      default_open: false,
    },
  ],
  multiselectable: true,
};

