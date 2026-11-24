import sidebar from './side-bar.twig';
import component from './side-navigation.component';
import schemaToArgs from "../../../utils/schemaToArgs";

let controlArgs = schemaToArgs(component.schema);

/**
 * Storybook Definition.
 */
export default {
  title: 'Page structure/Side Bar',
  component: 'Side bar',
  argTypes: controlArgs,
};

export const SideBar = (args) => sidebar({...args});
SideBar.args = {
  navListItems: [
    {
      title: 'Parent link', url: 'javascript:void(0);',
    },
    {
      title: 'Parent link',
      url: 'javascript:void(0);',
      in_active_trail: true,
      below: [
        {
          title: 'Child link', url: 'javascript:void(0);',
        },
        {
          title: 'Current link',
          url: 'javascript:void(0);',
          current: true,
          in_active_trail: true,
          below: [
            {
              title: 'Grandchild link', url: 'javascript:void(0);',
            },
            {
              title: 'Grandchild link', url: 'javascript:void(0);',
            },
            {
              title: 'Grandchild link', url: 'javascript:void(0);',
            },
          ],
        },
        {
          title: 'Child link', url: 'javascript:void(0);',
        },
        {
          title: 'Child link', url: 'javascript:void(0);',
        },
        {
          title: 'Child link', url: 'javascript:void(0);',
        },
      ],
    },
    {
      title: 'Parent link', url: 'javascript:void(0);',
    },
  ],
};
