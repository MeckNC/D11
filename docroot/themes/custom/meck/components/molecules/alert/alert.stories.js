import alert from './alert.twig';
import component from './alert.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Building blocks/Molecules/Alert',
  component: 'Alert',
  parameters: {
    docs: {
      description: {
        component: `
### USWDS 2.0 Alert component

Source: https://designsystem.digital.gov/components/alert/
`,
      },
    },
  },
  argTypes: controlArgs,
}

export const InfoAlert = (args) => alert({...args});
InfoAlert.args = {heading:'Informative status', text: 'Lorem ipsum dolor sit amet,\n' +
    '      <a class="usa-link" href="javascript:void(0);">consectetur adipiscing</a>\n' +
    '      elit, sed do eiusmod.',type:'info', };

export const WarningAlert = (args) => alert({...args});
WarningAlert.args = {heading:'Warning status', text: 'Lorem ipsum dolor sit amet,\n' +
    '      <a class="usa-link" href="javascript:void(0);">consectetur adipiscing</a>\n' +
    '      elit, sed do eiusmod.',type:'warning', };

export const ErrorAlert = (args) => alert({...args});
ErrorAlert.args = {heading:'Error status', text: 'Lorem ipsum dolor sit amet,\n' +
    '      <a class="usa-link" href="javascript:void(0);">consectetur adipiscing</a>\n' +
    '      elit, sed do eiusmod.',type:'error', };

export const SuccessAlert = (args) => alert({...args});
SuccessAlert.args = {heading:'Success status', text: 'Lorem ipsum dolor sit amet,\n' +
    '      <a class="usa-link" href="javascript:void(0);">consectetur adipiscing</a>\n' +
    '      elit, sed do eiusmod.',type:'success', };

export const SlimAlert = (args) => alert({...args});
SlimAlert.args = {text: 'Lorem ipsum dolor sit amet,\n' +
    '      <a class="usa-link" href="javascript:void(0);">consectetur adipiscing</a>\n' +
    '      elit, sed do eiusmod.',type:'info', slim:true };

export const NoIconAlert = (args) => alert({...args});
NoIconAlert.args = {text: 'Lorem ipsum dolor sit amet,\n' +
    '      <a class="usa-link" href="javascript:void(0);">consectetur adipiscing</a>\n' +
    '      elit, sed do eiusmod.',type:'info', noIcon:true };
