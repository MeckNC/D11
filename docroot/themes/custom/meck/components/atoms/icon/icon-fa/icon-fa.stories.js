import icon from './icon-fa.twig';
import component from './icon-fa.component';
import schemaToArgs from "../../../../utils/schemaToArgs";
import('./icon-fa');

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Building blocks/Atoms/Icon/Fontawesome Icon',
  component: 'Fontawesome-Icon',
  argTypes: controlArgs,
}
export const FAIcon = (args) => icon({...args});
FAIcon.args = {faSize:'sm', faIcon: 'calendar', faStyle: 'regular'};


