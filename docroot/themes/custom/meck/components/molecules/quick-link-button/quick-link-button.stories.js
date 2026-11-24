import link from './quick-link-button.twig';
import component from './quick-link.button.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Building blocks/Molecules/Quick link button',
  component: 'Quick-link-button',
  argTypes: controlArgs,
}

export const QuickLinkButton = (args) => link({...args});
QuickLinkButton.args = {link: {link: {title:'North carolina data dashboard', url: '#'}}, text: 'Statewide data and trends from NCDHHS', outline: true};

export const QuickLinkButtonTitleOnly = (args) => link({...args});
QuickLinkButtonTitleOnly.args = {link: {link: {title:'North carolina data dashboard', url: '#'}}, outline: true};

export const QuickLinkButtonNoOutline = (args) => link({...args});
QuickLinkButtonNoOutline.args = {link: {link: {title:'North carolina data dashboard', url: '#'}}, outline: false};

export const QuickLinkButtonWithIcon = (args) => link({...args});
QuickLinkButtonWithIcon.args = {
  link: {link: {title:'North carolina data dashboard', url: '#'}},
  icon: {faIcon: 'calendar', faStyle: 'regular'},
  outline: true
};
