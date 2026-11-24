import cardsQuickLinks from './demo.twig';
import component from './cards-with-quick-links.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Dynamic components/Cards with quick links',
  component: 'Cards with quick links',
  argTypes: controlArgs,
};

export const CardsWithQuickLinks = (args) => cardsQuickLinks({...args});
CardsWithQuickLinks.args = {
  heading: '2',
  displayHeading: '2',
  quickLinksHeader: 'Quick Links',
  quickLinks: [
    {
      link: {title: 'North carolina data dashboard', url: '#'},
      icon: {faIcon: 'syringe', faStyle: 'regular'},
    },
    {
      link: {title: 'North carolina data dashboard', url: '#'},
    },
    {
      link: {title: 'North carolina data dashboard', url: '#'},
    },
    {
      link: {title: 'North carolina data dashboard', url: '#'},
    },
  ],
};
