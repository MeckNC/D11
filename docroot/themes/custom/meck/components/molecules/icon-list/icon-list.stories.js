import iconlist from './icon-list.twig';
import component from './icon-list.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Molecules/Icon list',
  component: 'Icon-list',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Icon list component

Source: https://designsystem.digital.gov/components/icon-list/
`,
      },
    },
  },
};

export const IconList = (args) => iconlist({...args});
IconList.args = {
  iconListItems: [
    {
      text:'Wash your hands for 20 seconds with soap',
      icon: {
        faIcon: 'check',
        faStyle: 'solid',
        color: 'primary-color-teal',
      },
    },
    {
      text:'Stay six feet away from others',
      icon: {
        faIcon: 'check',
        faStyle: 'solid',
        color: 'primary-color-teal',
      },
    },
    {
      text:'Avoid large gatherings',
      icon: {
        faIcon: 'x',
        faStyle: 'solid',
        color: 'primary-color-poppy-red',
      },
    },
  ],
};

export const SimpleIconList = (args) => iconlist({...args});
SimpleIconList.args = {
  iconListItems: [
    {
      text:'No processing lines',
      icon: {
        faIcon: 'thumbs-up',
        faStyle: 'regular',
      },
    },
    {
      text:'Access to expedited entry benefits in other countries',
      icon: {
        faIcon: 'thumbs-up',
        faStyle: 'regular',
      },
    },
    {
      text:'Available at major U.S. airports',
      icon: {
        faIcon: 'thumbs-up',
        faStyle: 'regular',
      },
    },
    {
      text:'Reduced wait times',
      icon: {
        faIcon: 'thumbs-up',
        faStyle: 'regular',
      },
    },
  ],
  isPrimary: true,
};

export const RichContentIconList = (args) => iconlist({...args});
RichContentIconList.args = {
  iconListItems: [
    {
      text:'<h3 class="usa-icon-list__title">Donate cash when possible.</h3>\n' +
        '      <p>\n' +
        '        Financial contributions to recognized disaster relief organizations are\n' +
        '        the fastest, most flexible and most effective method of donating.\n' +
        '        Organizations on the ground know what items and quantities are needed,\n' +
        '        often buy in bulk with discounts and, if possible, purchase through\n' +
        '        businesses local to the disaster, which supports economic recovery.\n' +
        '      </p>',
      icon: {
        faIcon: 'circle-check',
        faStyle: 'light',
        color: 'secondary-color-logo-blue',
      },
    },
    {
      text:'<h3 class="usa-icon-list__title">Confirm what donations are needed.</h3>\n' +
        '      <p>\n' +
        '        Unneeded and unsolicited goods burden local organizations’ ability to\n' +
        '        meet survivors’ confirmed needs, drawing away valuable volunteer labor,\n' +
        '        transportation and warehouse space.\n' +
        '      </p>',
      icon: {
        faIcon: 'circle-check',
        faStyle: 'light',
        color: 'secondary-color-logo-blue',
      },
    },
    {
      text:'<h3 class="usa-icon-list__title">\n' +
        '        Talk to trusted organizations about volunteering.\n' +
        '      </h3>\n' +
        '      <p>\n' +
        '        Financial contributions to recognized disaster relief organizations are\n' +
        '        the fastest, most flexible and most effective method of donating.\n' +
        '        Organizations on the ground know what items and quantities are needed,\n' +
        '        often buy in bulk with discounts and, if possible, purchase through\n' +
        '        businesses local to the disaster, which supports economic recovery.\n' +
        '      </p>',
      icon: {
        faIcon: 'circle-check',
        faStyle: 'light',
        color: 'secondary-color-logo-blue',
      },
    },
  ],
};

export const RichContentIconListCustomSize = (args) => iconlist({...args});
RichContentIconListCustomSize.args = {
  iconListItems: [
    {
      text:'<h3 class="usa-icon-list__title">Donate cash when possible.</h3>\n' +
        '      <p>\n' +
        '        Financial contributions to recognized disaster relief organizations are\n' +
        '        the fastest, most flexible and most effective method of donating.\n' +
        '        Organizations on the ground know what items and quantities are needed,\n' +
        '        often buy in bulk with discounts and, if possible, purchase through\n' +
        '        businesses local to the disaster, which supports economic recovery.\n' +
        '      </p>',
      icon: {
        faIcon: 'dollar-sign',
        faStyle: 'solid',
        color: 'secondary-color-green',
      },
    },
    {
      text:'<h3 class="usa-icon-list__title">Confirm what donations are needed.</h3>\n' +
        '      <p>\n' +
        '        Unneeded and unsolicited goods burden local organizations’ ability to\n' +
        '        meet survivors’ confirmed needs, drawing away valuable volunteer labor,\n' +
        '        transportation and warehouse space.\n' +
        '      </p>',
      icon: {
        faIcon: 'dollar-sign',
        faStyle: 'solid',
        color: 'secondary-color-green',
      },
    },
    {
      text:'<h3 class="usa-icon-list__title">\n' +
        '        Talk to trusted organizations about volunteering.\n' +
        '      </h3>\n' +
        '      <p>\n' +
        '        Financial contributions to recognized disaster relief organizations are\n' +
        '        the fastest, most flexible and most effective method of donating.\n' +
        '        Organizations on the ground know what items and quantities are needed,\n' +
        '        often buy in bulk with discounts and, if possible, purchase through\n' +
        '        businesses local to the disaster, which supports economic recovery.\n' +
        '      </p>',
      icon: {
        faIcon: 'dollar-sign',
        faStyle: 'solid',
        color: 'secondary-color-green',
      },
    },
  ],
  size: 'lg',
};

export const IconListCustomSize = (args) => iconlist({...args});
IconListCustomSize.args = {
  iconListItems: [
    {
      text:'<span class="text-bold">Timing.</span> Is now the right time to start a business?',
      icon: {
        faIcon: 'circle-question',
        faStyle: 'regular',
        color: 'logo-blue',
      },
    },
    {
      text:'<span class="text-bold">Funding.</span> Do I have enough money to launch a business?',
      icon: {
        faIcon: 'circle-question',
        faStyle: 'regular',
        color: 'logo-blue',
      },
    },
    {
      text:'<span class="text-bold">Need.</span> Will this business fill a real need for my customers?',
      icon: {
        faIcon: 'circle-question',
        faStyle: 'regular',
        color: 'logo-blue',
      },
    },
  ],
  size: 'lg',
};
