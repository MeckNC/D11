import identifier from './identifier.twig';
import identifierSpanish from './identifier-spanish.twig';
import component from './identifier.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'USWDS/Molecules/Identifier',
  component: 'Identifier',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Identifier component

Source: https://designsystem.digital.gov/components/identifier/
`,
      },
    },
  },
};

export const Identifier = (args) => identifier({...args});
Identifier.args = {
  language: 'english',
  domain: 'Testdomain.gov',
  parentAgencies: [
    {name: 'Test Agency Name', link: 'javascript:void(0);', logo: '/images/uswds/circle-gray-20.svg'},
  ],
  links: {
    about: 'https://www.gsa.gov/about-us',
    accessibility: 'https://www.gsa.gov/website-information/accessibility-aids',
    foiaRequests: 'https://www.gsa.gov/reference/freedom-of-information-act-foia',
    noFearActData: 'https://www.gsa.gov/reference/civil-rights-programs/notification-and-federal-employee-antidiscrimination-and-retaliation-act-of-2002',
    officeOfInspector: 'https://www.gsaig.gov/',
    performanceReport: 'https://www.gsa.gov/reference/reports/budget-performance',
    privacyPolicy: 'https://www.dhs.gov/privacy-policy',
  }
};

export const IdentifierMultipleLogoParents = (args) => identifier({...args});
IdentifierMultipleLogoParents.args = {
  language: 'english',
  domain: 'Testdomain.gov',
  parentAgencies: [
    {name: 'Test Agency Name 1', link: 'javascript:void(0);', logo: '/images/uswds/circle-gray-20.svg'},
    {name: 'Test Agency Name 2', link: 'javascript:void(0);', logo: '/images/uswds/circle-gray-20.svg'},
  ],
  links: {
    about: 'https://www.gsa.gov/about-us',
    accessibility: 'https://www.gsa.gov/website-information/accessibility-aids',
    foiaRequests: 'https://www.gsa.gov/reference/freedom-of-information-act-foia',
    noFearActData: 'https://www.gsa.gov/reference/civil-rights-programs/notification-and-federal-employee-antidiscrimination-and-retaliation-act-of-2002',
    officeOfInspector: 'https://www.gsaig.gov/',
    performanceReport: 'https://www.gsa.gov/reference/reports/budget-performance',
    privacyPolicy: 'https://www.dhs.gov/privacy-policy',
  }
};

export const IdentifierNoLogos = (args) => identifier({...args});
IdentifierNoLogos.args = {
  language: 'english',
  domain: 'Testdomain.gov',
  parentAgencies: [
    {name: 'Test Agency Name', link: 'javascript:void(0);',},
  ],
  links: {
    about: 'https://www.gsa.gov/about-us',
    accessibility: 'https://www.gsa.gov/website-information/accessibility-aids',
    foiaRequests: 'https://www.gsa.gov/reference/freedom-of-information-act-foia',
    noFearActData: 'https://www.gsa.gov/reference/civil-rights-programs/notification-and-federal-employee-antidiscrimination-and-retaliation-act-of-2002',
    officeOfInspector: 'https://www.gsaig.gov/',
    performanceReport: 'https://www.gsa.gov/reference/reports/budget-performance',
    privacyPolicy: 'https://www.dhs.gov/privacy-policy',
  }
};

export const TaxpayerDisclaimer = (args) => identifier({...args});
TaxpayerDisclaimer.args = {
  language: 'english',
  domain: 'Testdomain.gov',
  parentAgencies: [
    {name: 'Test Agency Name', link: 'javascript:void(0);', logo: '/images/uswds/circle-gray-20.svg'},
  ],
  links: {
    about: 'https://www.gsa.gov/about-us',
    accessibility: 'https://www.gsa.gov/website-information/accessibility-aids',
    foiaRequests: 'https://www.gsa.gov/reference/freedom-of-information-act-foia',
    noFearActData: 'https://www.gsa.gov/reference/civil-rights-programs/notification-and-federal-employee-antidiscrimination-and-retaliation-act-of-2002',
    officeOfInspector: 'https://www.gsaig.gov/',
    performanceReport: 'https://www.gsa.gov/reference/reports/budget-performance',
    privacyPolicy: 'https://www.dhs.gov/privacy-policy',
  },
  taxpayerDisclaimer: true,
};

export const IdentifierSpanish = (args) => identifierSpanish({...args});
IdentifierSpanish.args = {
  language: 'english',
  domain: 'Testdomain.gov',
  parentAgencies: [
    {name: 'Test Agency Name', link: 'javascript:void(0);', logo: '/images/uswds/circle-gray-20.svg'},
  ],
  links: {
    about: 'https://www.gsa.gov/about-us',
    accessibility: 'https://www.gsa.gov/website-information/accessibility-aids',
    foiaRequests: 'https://www.gsa.gov/reference/freedom-of-information-act-foia',
    noFearActData: 'https://www.gsa.gov/reference/civil-rights-programs/notification-and-federal-employee-antidiscrimination-and-retaliation-act-of-2002',
    officeOfInspector: 'https://www.gsaig.gov/',
    performanceReport: 'https://www.gsa.gov/reference/reports/budget-performance',
    privacyPolicy: 'https://www.dhs.gov/privacy-policy',
  }
};
