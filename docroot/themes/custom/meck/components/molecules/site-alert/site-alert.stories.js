import siteAlert from './site-alert.twig';
import component from './site-alert.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'USWDS/Molecules/Site Alert',
  component: 'Site-alert',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Site Alert component

Source: https://designsystem.digital.gov/components/site-alert/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const InformationSiteAlert = (args) => siteAlert({...args});
InformationSiteAlert.args = {heading:'Short alert message', text: 'Additional context and followup information including\n' +
    '        <a class="usa-link" href="javascript:void(0);">a link</a>.',type:'info', };

export const EmergencySiteAlert = (args) => siteAlert({...args});
EmergencySiteAlert.args = {heading:'Short alert message', text: 'Additional context and followup information including\n' +
    '        <a class="usa-link" href="javascript:void(0);">a link</a>.',type:'emergency', };

export const EmergencySiteAlertNoHeader = (args) => siteAlert({...args});
EmergencySiteAlertNoHeader.args = {text: '<strong>Short alert message.</strong> Additional context and followup\n' +
    '        information including\n' +
    '        <a class="usa-link" href="javascript:void(0);">a link</a>.',type:'emergency', };

export const EmergencySiteAlertWithList = (args) => siteAlert({...args});
EmergencySiteAlertWithList.args = {heading:'Short alert message', text: '<ul class="usa-list">\n' +
    '        <li>\n' +
    '          The primary emergency message and\n' +
    '          <a class="usa-link" href="javascript:void(0);">a link</a> for\n' +
    '          supporting context.\n' +
    '        </li>\n' +
    '        <li>\n' +
    '          Another message,\n' +
    '          <a class="usa-link" href="javascript:void(0);">and another link</a>.\n' +
    '        </li>\n' +
    '        <li>A final emergency message.</li>\n' +
    '      </ul>',type:'emergency', };

export const EmergencySiteAlertSlim = (args) => siteAlert({...args});
EmergencySiteAlertSlim.args = {text: '<strong>Short alert message.</strong> Additional context and followup\n' +
    '        information including\n' +
    '        <a class="usa-link" href="javascript:void(0);">a link</a>.',type:'emergency', slim: true};

export const EmergencySiteAlertNoIcon = (args) => siteAlert({...args});
EmergencySiteAlertNoIcon.args = {text: '<strong>Short alert message.</strong> Additional context and followup\n' +
    '        information including\n' +
    '        <a class="usa-link" href="javascript:void(0);">a link</a>.',type:'emergency', noIcon:true};
