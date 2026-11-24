import textWithReadmore from './text-with-readmore.twig';
import component from './text-with-readmore.component';
import schemaToArgs from '../../../utils/schemaToArgs';

import('../../atoms/expandable-button/expandable-button');
import('./text-with-readmore');

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Column Content/Text with read more',
  component: 'Text with read more',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

let subText = "<p>The Department of Community Resources (DCR) through its Community Resource Center, supports the core departments of Mecklenburg County Health and Human Services (HHS) in doing their business through an integrated service delivery model of subject-matter experts from each core department and community partners who provide services to County residents in our HHS Community Resource Center. In addition, DCR is responsible for administering Child Support Services and Unified Workforce Development programs, as well as Integrated Health and Human Services Mail Services.</p><p><strong> Mission</strong></p><p>To Strengthen Individuals and Families: Ensure the basic need of individuals and families are met and they have the resources to achieve greater economic independence and thrive.</p><p>Promote Health & Wellness: Improve individual and family wellness, and support physical, mental, and emotional health through education and practice.</p><p>Build Community: Cultivate opportunities for individuals, families, and communities to connect and partner with essential services, advancing a safe and high quality of life.</p>";

export const Default = (args) => textWithReadmore({...args});
Default.args = {
  textAlignment: 'left',
  heading: '3',
  displayHeading: '3',
  title: "About Us",
  displayShorterTextMobile: true,
  mobileLineDisplay: 3,
  subText: subText,
};

export const MobileReadmoreDisable = (args) => textWithReadmore({...args});
MobileReadmoreDisable.args = {
  textAlignment: 'left',
  heading: '3',
  displayHeading: '3',
  title: "About Us",
  displayShorterTextMobile: false,
  subText: subText,
};

export const TextLeft = (args) => textWithReadmore({...args});
TextLeft.args = {
  textAlignment: 'left',
  heading: '3',
  displayHeading: '3',
  title: "About Us",
  displayShorterTextMobile: true,
  mobileLineDisplay: 3,
  subText: subText,
};

export const TextCenter = (args) => textWithReadmore({...args});
TextCenter.args = {
  textAlignment: 'center',
  heading: '3',
  displayHeading: '3',
  title: "About Us",
  displayShorterTextMobile: true,
  mobileLineDisplay: 3,
  subText: subText,
};
