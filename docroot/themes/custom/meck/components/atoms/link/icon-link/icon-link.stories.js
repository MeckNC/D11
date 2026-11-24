import link from './icon-link.twig';
import component from './icon-link.component';
import schemaToArgs from "../../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);


export default {
  title: 'Building blocks/Atoms/Link/Icon Link',
  component: 'Icon-link',
  argTypes: controlArgs,
}

export const LeftIconLink = (args) => link({...args});
LeftIconLink.args = {
  link: {title:'Go back', url: '#'},
  icon:{
    faIcon: 'angle-left',
    faStyle: 'regular',
  },
  iconPosition: 'left'
};

export const RightIconLink = (args) => link({...args});
RightIconLink.args = {
  link: {title:'View next one', url: '#'},
  icon:{
    faIcon: 'angle-right',
    faStyle: 'regular',
  },
  iconPosition: 'right'
};
