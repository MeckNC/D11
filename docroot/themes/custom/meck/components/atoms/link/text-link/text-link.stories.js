import link from './text-link.twig';
import component from './text-link.component';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);


export default {
  title: 'Building blocks/Atoms/Link/Text Link',
  component: 'Text-link',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Link component

Source: https://designsystem.digital.gov/components/link/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const TextLink = (args) => link({...args});
TextLink.args = {link: {title:'This is a link', url: '#'}, target:'_blank'};

export const VisitedLink = (args) => link({...args});
VisitedLink.args = {link: {title:'This is a link', url: '#'}, visited: true};

export const ExternalLink = (args) => link({...args});
ExternalLink.args = {link: {title:'This is an external link', url: '#'}, external: true, target: '_blank'};

export const DarkbgLink = (args) => link({...args});
DarkbgLink.args = {link: {title:'This is a link on a dark background', url: '#'}, dark_bg: true};

export const ExternalDarkbgLink = (args) => link({...args});
ExternalDarkbgLink.args = {link: {title:'This is an alternate external text link on a dark background', url: '#'}, external: true, dark_bg: true, target: '_blank'};
