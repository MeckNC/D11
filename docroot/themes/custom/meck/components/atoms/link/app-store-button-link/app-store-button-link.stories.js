import link from './app-store-button-link.twig';
import component from './app-store-button-link.component';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Building blocks/Atoms/Link/App store button link',
  component: 'Link',
  argTypes: controlArgs,
}

export const AppleStoreButton = (args) => link({...args});
AppleStoreButton.args = {
  link: {url: '#'},
  appStoreButton: 'apple'};

export const GoogleStoreButton = (args) => link({...args});
GoogleStoreButton.args = {
  link: {url: '#'},
  appStoreButton: 'google'};
