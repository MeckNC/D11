import meckAccordion from './meck-accordion.twig';
import component from './meck-accordion.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import '../../molecules/accordion/accordion';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Banners/Accordion',
  component: 'Accordion',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const BorderedAccordion = (args) => meckAccordion({...args});
BorderedAccordion.args = {
  heading: '3',
  displayHeading: '3',
  header: 'Child Support Services',
  highlight: 'primary-color-poppy-red',
  subitems: [
    {
      title: 'Paternity Establishment for Children Born Outside of Marriage',
      text: "<p>The Empowering Fathers Program (EFP) is designed for noncustodial fathers who face barriers in securing and retaining employment and provides the opportunity to secure a livable wage. The EFP supports program participants through employment assistance, coaching, and training opportunities with the ultimate goal to assist fathers in improving and maintaining healthy relationships with the custodial parent and their children.</p>",
    },
    {
      title: 'Location of Noncustodial Parents',
      text:
        '<p>1The Empowering Fathers Program (EFP) is designed for noncustodial fathers who face\n' +
        '      barriers in securing and retaining employment and provides the \n' +
        '      opportunity to secure a livable wage. The EFP supports program  \n' +
        '      participants through employment assistance, coaching, and training  \n' +
        '       opportunities with the ultimate goal to assist fathers in improving \n' +
        '      and maintaining healthy relationships with the custodial parent and their children.</p>',
    },
    {
      title: 'Collection and Distribution of Support',
      text:
        '<p>The Empowering Fathers Program (EFP) is designed for noncustodial fathers who face\n' +
        '      barriers in securing and retaining employment and provides the \n' +
        '      opportunity to secure a livable wage. The EFP supports program  \n' +
        '      participants through employment assistance, coaching, and training  \n' +
        '       opportunities with the ultimate goal to assist fathers in improving \n' +
        '      and maintaining healthy relationships with the custodial parent and their children.</p>',
    },
    {
      title: 'Establishment & Enforcement of Support Obligations',
      text:
        '<p>The Empowering Fathers Program (EFP) is designed for noncustodial fathers who face\n' +
        '      barriers in securing and retaining employment and provides the \n' +
        '      opportunity to secure a livable wage. The EFP supports program  \n' +
        '      participants through employment assistance, coaching, and training  \n' +
        '       opportunities with the ultimate goal to assist fathers in improving \n' +
        '      and maintaining healthy relationships with the custodial parent and their children.</p>',
    },
    {
      title: 'Empowering Fathers Program (EFP)',
      text:
        '<p>The Empowering Fathers Program (EFP) is designed for noncustodial fathers who face\n' +
        '      barriers in securing and retaining employment and provides the \n' +
        '      opportunity to secure a livable wage. The EFP supports program  \n' +
        '      participants through employment assistance, coaching, and training  \n' +
        '       opportunities with the ultimate goal to assist fathers in improving \n' +
        '      and maintaining healthy relationships with the custodial parent and their children.</p>',
    },
  ],
};
