import processlist from './process-list.twig';
import component from './process-list.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Molecules/Process list',
  component: 'Process-list',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Process list component

Source: https://designsystem.digital.gov/components/process-list/
`,
      },
    },
  },
};

export const ProcessList = (args) => processlist({...args});
ProcessList.args = {
  processListItems: [
    {
      heading: {
        headingType: 'h4',
        headingText: 'Start a process',
      },
      text:'<p class="margin-top-05">\n' +
        '      Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n' +
        '      ipsum sed pharetra gravida, orci magna rhoncus neque.\n' +
        '    </p>\n' +
        '    <ul>\n' +
        '      <li>\n' +
        '        Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n' +
        '        ipsum sed pharetra gravida, orci magna rhoncus neque, id pulvinar odio\n' +
        '        lorem non turpis.\n' +
        '      </li>\n' +
        '      <li>\n' +
        '        Nullam sit amet enim. Suspendisse id velit vitae ligula volutpat\n' +
        '        condimentum.\n' +
        '      </li>\n' +
        '      <li>Aliquam erat volutpat. Sed quis velit.</li>\n' +
        '    </ul>',
    },
    {
      heading: {
        headingType: 'h4',
        headingText: 'Proceed to the second step',
      },
      text:'<p>\n' +
        '      Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n' +
        '      ipsum sed pharetra gravida, orci magna rhoncus neque, id pulvinar odio\n' +
        '      lorem non turpis. Nullam sit amet enim. Suspendisse id velit vitae ligula\n' +
        '      volutpat condimentum. Aliquam erat volutpat. Sed quis velit. Nulla\n' +
        '      facilisi. Nulla libero. Vivamus pharetra posuere sapien.\n' +
        '    </p>',
    },
    {
      heading: {
        headingType: 'h4',
        headingText: 'Complete the step-by-step process',
      },
      text:'<p>\n' +
        '      Nullam sit amet enim. Suspendisse id velit vitae ligula volutpat\n' +
        '      condimentum. Aliquam erat volutpat. Sed quis velit. Nulla facilisi. Nulla\n' +
        '      libero. Vivamus pharetra posuere sapien.\n' +
        '    </p>',
    },
  ],
};

export const ProcessListNoText = (args) => processlist({...args});
ProcessListNoText.args = {
  processListItems: [
    {
      text:'Start a process.',
    },
    {
      text:'Proceed to the second step.',
    },
    {
      text:'Complete the step-by-step process.',
    },
  ],
};

export const ProcessListCustomSizing = (args) => processlist({...args});
ProcessListCustomSizing.args = {
  processListItems: [
    {
      heading: {
        headingType: 'h4',
        headingText: 'Start a process',
        classNames: 'font-sans-xl line-height-sans-1',
      },
      text:'<p class="font-sans-lg margin-top-1 text-light">\n' +
        '      Nullam sit amet enim. Suspendisse id velit vitae ligula volutpat\n' +
        '      condimentum.\n' +
        '    </p>',
      classNames: 'padding-bottom-4',
    },
    {
      heading: {
        headingType: 'h4',
        headingText: 'Proceed to the second step',
        classNames: 'font-sans-xl line-height-sans-1',
      },
      text:'<p class="font-sans-lg margin-top-1 text-light">\n' +
        '      Suspendisse id velit vitae ligula volutpat condimentum. Aliquam erat\n' +
        '      volutpat.\n' +
        '    </p>',
      classNames: 'padding-bottom-4',
    },
    {
      heading: {
        headingType: 'h4',
        headingText: 'Complete the step-by-step process',
        classNames: 'font-sans-xl line-height-sans-1',
      },
      text:'<p class="font-sans-lg margin-top-1 text-light">\n' +
        '      Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi commodo,\n' +
        '      ipsum sed pharetra gravida, orci magna rhoncus neque.\n' +
        '    </p>',
      classNames: 'padding-bottom-4',
    },
  ],
};
