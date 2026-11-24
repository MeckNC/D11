import document from './document.twig';
import component from './document.component';
import schemaToArgs from '../../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Dynamic components/Content field/Document',
  component: 'Document',
  argTypes: controlArgs,
};

export const Default = (args) => document({...args});
Default.args = {
  label_hidden: true,
  label: 'Workplans',
  documents: [
    {
      title: 'Test document 1',
      url: '#',
    },
    {
      title: 'Test document 2',
      url: '#',
    }
  ],
};
