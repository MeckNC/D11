import footer from './footer.twig';
import component from './footer.component';
import schemaToArgs from "../../../utils/schemaToArgs";

import('./footer');

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Page structure/Footer',
  component: 'Footer',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Footer component

Source: https://designsystem.digital.gov/components/footer/
`,
      },
    },
  },
};

export const Footer = (args) => footer({...args});
Footer.args = {
  primaryLinks: [
    {
      title: '&lt;Primary link&gt;',
      classNames: 'usa-footer__primary-link',
      below: [
        {
          title: '&lt;Secondary link&gt;',
          url: 'javascript:void(0);',
        },
        {
          title: '&lt;Secondary link&gt;',
          url: 'javascript:void(0);',
        },
        {
          title: '&lt;Secondary link&gt;',
          url: 'javascript:void(0);',
        },
        {
          title: '&lt;Secondary link&gt;',
          url: 'javascript:void(0);',
        },
      ],
    },
    {
      title: '&lt;Primary link&gt;',
      classNames: 'usa-footer__primary-link',
      below: [
        {
          title: '&lt;Secondary link&gt;',
          url: 'javascript:void(0);',
        },
        {
          title: '&lt;Secondary link&gt;',
          url: 'javascript:void(0);',
        },
        {
          title: '&lt;Secondary link&gt;',
          url: 'javascript:void(0);',
        },
        {
          title: '&lt;Secondary link&gt;',
          url: 'javascript:void(0);',
        },
      ],
    },
    {
      title: '&lt;Primary link&gt;',
      classNames: 'usa-footer__primary-link',
      below: [
        {
          title: '&lt;Secondary link&gt;',
          url: 'javascript:void(0);',
        },
        {
          title: '&lt;Secondary link&gt;',
          url: 'javascript:void(0);',
        },
        {
          title: '&lt;Secondary link&gt;',
          url: 'javascript:void(0);',
        },
        {
          title: '&lt;Secondary link&gt;',
          url: 'javascript:void(0);',
        },
      ],
    },
  ],
  social: [
    {
      icon: 'facebook-f',
      url: '#',
    },
    {
      icon: 'twitter',
      url: '#',
    },
    {
      icon: 'youtube',
      url: '#',
    },
    {
      icon: 'linkedin-in',
      url: '#',
    },
  ],
  agencyLogo: {
    src: 'images/mecknc_logo_horizontal.png',
    alt: 'Mecklenburg County North Carolina',
    classNames: 'usa-footer__logo-img',
  },
  agencyLogoMobile: {
    src: 'images/mecknc_logo_vertical.png',
    alt: 'Mecklenburg County North Carolina',
    classNames: 'usa-footer__logo-img-mobile',
  },
  officeLocation:{
    address1: 'Valerie Woodard Center',
      address2: '3205 Freedom Drive',
      city: 'Charlotte',
      state: 'NC',
      zipcode: '28208',
  },
  officeHours: 'Mon-Fri 8 a.m. - 5 p.m.',
  phone: '980-314-2900',
  email: 'clerk@mecknc.gov',
  big: true,
  copyrightText: '©2022 Mecklenburg County Government',
  officeName: 'Mecklenburg County',
  secondaryLinks: [
    {title: 'Test 1', url: '#'},
    {title: 'Test 1', url: '#'},
    {title: 'Test 1', url: '#'},
    {title: 'Test 1', url: '#'},
  ],
};
