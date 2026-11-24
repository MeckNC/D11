import header from './header.twig';
import component from './header.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import('./header');
import logoImage from "../../../images/mecknc_logo_seal.svg";
import image from "../../../images/storybook/image-styles/568x414.png";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Page structure/Header',
  component: 'Header',
  argTypes: controlArgs,
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Header component

Source: https://designsystem.digital.gov/components/header/
`,
      },
    },
  },
};



export const Header = (args) => header({...args});
Header.args = {
  logo: {
    src: logoImage,
    alt: ''
  },
  menu: [
    {
      title: 'Residents',
      below: [
        {
          url: '#',
          title: 'About the County',
          below: [
            {
              title: 'About County Government',
              url: '#'
            },
            {
              title: 'Bringing Mecklenburg County to You',
              url: '#'
            },
            {
              title: 'County Budget',
              url: '#'
            },
            {
              title: 'Clerk to the Board',
              url: '#'
            },
            {
              title: 'County Departments',
              url: '#'
            },
          ],
        },
        {
          url: '#',
          title: 'Elected Officials',
          below: [
            {
              title: 'At Large - Pat Cotham',
              url: '#'
            },
            {
              title: 'District 1 - Elaine Powell',
              url: '#'
            },
            {
              title: 'District 2 - Vilma D. Leake',
              url: '#'
            },
            {
              title: 'District 3 - George Dunlap',
              url: '#'
            },
          ],
        },
        {
          url: '#',
          title: 'How do I?',
          below: [
            {
              title: 'Request a Public Record',
              url: '#'
            },
            {
              title: 'Watch Meeting Videos',
              url: '#'
            },
            {
              title: 'Request a Speaker',
              url: '#'
            },
            {
              title: 'Visit Department Websites',
              url: '#'
            },
          ],
        },
      ],
      promo: {
        image: {
          src: image,
          alt: 'Some example alt text'
        },
        text: '<p>Some sample text, <a class="usa-link" href="#">Learn more by clicking here</a></p>',
      },
    },
    {
      title: 'Businesses',
      below: [
        {
          url: '#',
          title: '4 Column menu',
          below: [
            {
              title: 'About County Government',
              url: '#'
            },
            {
              title: 'Bringing Mecklenburg County to You',
              url: '#'
            },
            {
              title: 'County Budget',
              url: '#'
            },
            {
              title: 'Clerk to the Board',
              url: '#'
            },
            {
              title: 'County Departments',
              url: '#'
            },
          ],
        },
        {
          url: '#',
          title: '4 Column menu',
          below: [
            {
              title: 'At Large - Pat Cotham',
              url: '#'
            },
            {
              title: 'District 1 - Elaine Powell',
              url: '#'
            },
            {
              title: 'District 2 - Vilma D. Leake',
              url: '#'
            },
            {
              title: 'District 3 - George Dunlap',
              url: '#'
            },
          ],
        },
        {
          url: '#',
          title: '4 Column menu',
          below: [
            {
              title: 'Request a Public Record',
              url: '#'
            },
            {
              title: 'Watch Meeting Videos',
              url: '#'
            },
            {
              title: 'Request a Speaker',
              url: '#'
            },
            {
              title: 'Visit Department Websites',
              url: '#'
            },
          ],
        },
        {
          title: '4 Column menu no link',
          below: [
            {
              title: 'Request a Public Record (nolink)',
            },
            {
              title: 'Watch Meeting Videos',
              url: '#'
            },
            {
              title: 'Request a Speaker',
              url: '#'
            },
            {
              title: 'Visit Department Websites',
              url: '#'
            },
          ],
        },
      ],
      promo: {
        image: {
          src: image,
          alt: 'Some example alt text'
        },
        text: '<p><a class="usa-link" href="#">Learn more by clicking here</a></p>',
      },
    },
    {
      title: 'Government',
      below: [
        {
          url: '#',
          title: '3 Column menu no promo',
          below: [
            {
              title: 'About County Government',
              url: '#'
            },
            {
              title: 'Bringing Mecklenburg County to You',
              url: '#'
            },
            {
              title: 'County Budget',
              url: '#'
            },
            {
              title: 'Clerk to the Board',
              url: '#'
            },
            {
              title: 'County Departments',
              url: '#'
            },
          ],
        },
        {
          url: '#',
          title: '3 Column menu no promo',
          below: [
            {
              title: 'At Large - Pat Cotham',
              url: '#'
            },
            {
              title: 'District 1 - Elaine Powell',
              url: '#'
            },
            {
              title: 'District 2 - Vilma D. Leake',
              url: '#'
            },
            {
              title: 'District 3 - George Dunlap',
              url: '#'
            },
          ],
        },
        {
          url: '#',
          title: '3 Column menu no promo',
          below: [
            {
              title: 'Request a Public Record',
              url: '#'
            },
            {
              title: 'Watch Meeting Videos',
              url: '#'
            },
            {
              title: 'Request a Speaker',
              url: '#'
            },
            {
              title: 'Visit Department Websites',
              url: '#'
            },
          ],
        },
      ],
    },
    {
      title: 'Simple link',
      url: '#',
    },
    ],
  search: true,
  megaMenu: true,
};
