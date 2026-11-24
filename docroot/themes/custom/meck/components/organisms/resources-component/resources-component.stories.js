import resourcesComponent from './resources-component.twig';
import component from './resources-component.component';
import schemaToArgs from '../../../utils/schemaToArgs';

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Banners/Resources component',
  component: 'Resources component',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const IconLeftTextLeft = (args) => resourcesComponent({...args});
IconLeftTextLeft.args = {
  variant: 'left',
  tagline: 'resource',
  heading: '2',
  displayHeading: '2',
  title: "We are here to help",
  subText: "<p>Mecklenburg County Public Health (MCPH) will continue to work with our partners to ensure COVID-19 screening and testing are available to all who need it in our community, regardless of insurance coverage.</p>",
  card: [
    {
      icon: {
        faIcon: 'house-medical',
        faStyle: 'regular',
        color: 'primary-color-teal',
      },
      link: {
        link: {
          title: 'Find a Testing Location or Self-Test',
          url: '#'
        }
      },
      details: '<p>COVID-19 testing is recommended for people around 5 days after exposure who have symptoms.</p>',
    },
    {
      icon: {
        faIcon: 'shield-virus',
        faStyle: 'light',
        color: 'primary-color-teal',
      },
      link: {
        link: {
          title: 'Covid-19 Treatments',
          url: '#'
        }
      },
      details: '<p>Learn more about what to do or where to get treatment for Covid-19.</p>',
    },
    {
      icon: {
        faIcon: 'syringe',
        faStyle: 'regular',
        color: 'primary-color-teal',
      },
      link: {
        link: {
          title: 'Get your Vaccination',
          url: '#'
        }
      },
      details: '<p>More information about the booster shot for COVID prevention.</p>',
    },
    {
      icon: {
        faIcon: 'head-side-mask',
        faStyle: 'light',
        color: 'primary-color-teal',
      },
      link: {
        link: {
          title: 'Get your Vaccination',
          url: '#'
        }
      },
      details: '<p>Learn more about Face covering and vaccination requirements.</p>',
    },
  ],
};

export const IconCenterTextCenter = (args) => resourcesComponent({...args});
IconCenterTextCenter.args = {
  variant: 'center',
  tagline: 'resource',
  heading: '2',
  displayHeading: '2',
  title: "Here's what to do",
  subText: "<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum lobortis vitae mauris laoreet sagittis. Vivamus eu molestie lacus. Phasellus sed varius lectus. Phasellus facilisis placerat elit eu ultrices. Integer eleifend leo eu dui elementum convallis.</p>",
  card: [
    {
      icon: {
        faIcon: 'head-side-mask',
        faStyle: 'light',
        color: 'primary-color-teal',
      },
      link: {
        link: {
          title: 'Prevention and Symptoms',
          url: '#'
        }
      },
      details: '<p>Older adults and people of any age with serious underlying medical conditions might be at higher risk for severe illness from COVID-19.</p>',
    },
    {
      icon: {
        faIcon: 'viruses',
        faStyle: 'light',
        color: 'primary-color-teal',
      },
      link: {
        link: {
          title: 'In Contact With Someone Positive?',
          url: '#'
        }
      },
      details: '<p>Even if you have not had known close contact with someone who has COVID-19, it is important that you still take precautions every day to prevent spread of the virus.</p>',
    },
    {
      icon: {
        faIcon: 'syringe',
        faStyle: 'regular',
        color: 'primary-color-teal',
      },
      link: {
        link: {
          title: 'When You Should Be Tested',
          url: '#'
        }
      },
      details: '<p>COVID-19 testing is recommended for people around 5 days after exposure</p>',
    },
    {
      icon: {
        faIcon: 'shield-virus',
        faStyle: 'light',
        color: 'primary-color-teal',
      },
      link: {
        link: {
          title: 'Prevention and Symptoms',
          url: '#'
        }
      },
      details: '<p>If you test positive and/or develop symptoms of COVID-19, you need to self-isolate at home to avoid spreading the infection to others</p>',
    },
  ],
};
