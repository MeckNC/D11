import textCard from './card-text.twig';
import component from './card-text.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Cards/Text',
  component: 'Text',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const SingleTextCard = (args) => textCard({ ...args });
SingleTextCard.args = {
  title: "Visit Us",
  details: "<p><strong>Office Location</strong><br><a href='https://goo.gl/maps/ZQJmSUfC7fppshuA8'>2145 Suttle Avenue<br>Charlotte, NC 28208</a></p>Hours: Mon-Fri 7 a.m. - 4 p.m.",
}
