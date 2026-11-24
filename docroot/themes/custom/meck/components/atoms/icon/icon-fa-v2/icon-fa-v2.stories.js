import icon from './icon-fa-v2.twig';
import component from './icon-fa-v2.component';
import schemaToArgs from "../../../../utils/schemaToArgs";
import('../icon-fa/icon-fa');

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Building blocks/Atoms/Icon/Fontawesome Icon',
  component: 'Fontawesome-Icon',
  argTypes: controlArgs,
}
export const FAIconv2 = (args) => icon({...args});
FAIconv2.args = {faSize:'sm', faIcon: 'calendar', faStyle: 'regular'};


