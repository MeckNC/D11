import banner from './banner.twig';
import component from './banner.component';
import schemaToArgs from "../../../utils/schemaToArgs";
import('./banner');

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Page structure/Banner',
  component: 'Banner',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Banner component

Source: https://designsystem.digital.gov/components/banner/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const Banner = (args) => banner({...args});
Banner.args = {language:'english', tld: '.gov'};

// export const MilBanner = (args) => banner({...args});
// MilBanner.args = {language:'english', tld: '.mil'};
//
// export const SpanishBanner = (args) => banner({...args});
// SpanishBanner.args = {language:'spanish', tld: '.gov'};
//
// export const SpanishMilBanner = (args) => banner({...args});
// SpanishMilBanner.args = {language:'spanish', tld: '.mil'};
