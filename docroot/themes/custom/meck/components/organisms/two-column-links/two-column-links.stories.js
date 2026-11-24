import twoColumnLink from './two-column-links.twig';
import component from './two-column-links.component';
import schemaToArgs from '../../../utils/schemaToArgs';
import seal from "../../../images/seal.png";

let controlArgs = schemaToArgs(component.schema);

export default {
  title: 'Side by sides/Two column link',
  component: 'Two column link',
  parameters: {
    docs: {
      description: {
        component: ``,
      },
    },
  },
  argTypes: controlArgs,
};

export const Default = (args) => twoColumnLink({...args});
Default.args = {
  image: {
    src: seal,
    alt: 'Some example alt text'
  },
  left: {
    heading: '2',
    displayHeading: '4',
    title: 'Quick links for Voters',
    links: [
      {
        link: {
          link: {
            title: 'Polling Places',
            url: '#'
          },
        },
      },
      {
        link: {
          link: {
            title: 'Vote by Mail',
            url: '#'
          },
        },
      },
      {
        link: {
          link: {
            title: 'Facts About Elections',
            url: '#'
          }
        },
      },
    ]
  },
  right: {
    heading: '2',
    displayHeading: '4',
    title: 'Quick links for Candidates',
    links: [
      {
        link: {
          link: {
            title: 'Election Information',
            url: '#'
          }
        },
      },
      {
        link: {
          link: {
            title: 'Data and Reports',
            url: '#'
          }
        },
      },
      {
        link: {
          link: {
            title: 'Candidates',
            url: '#'
          }
        },
      },
    ]
  }
};

export const NoImage = (args) => twoColumnLink({...args});
NoImage.args = {
  left: {
    heading: '2',
    displayHeading: '4',
    title: 'Quick links for Voters',
    links: [
      {
        link: {
         link: {
           title: 'Polling Places',
           url: '#'
         }
        },
      },
      {
        link: {
          link: {
            title: 'Vote by Mail',
            url: '#'
          }
        },
      },
      {
        link: {
          link: {
            title: 'Facts About Elections',
            url: '#'
          }
        },
      },
    ]
  },
  right: {
    heading: '2',
    displayHeading: '4',
    title: 'Quick links for Candidates',
    links: [
      {
        link: {
         link: {
           title: 'Election Information',
           url: '#'
         }
        },
      },
      {
        link: {
         link: {
           title: 'Data and Reports',
           url: '#'
         }
        },
      },
      {
        link: {
         link: {
           title: 'Candidates',
           url: '#'
         }
        },
      },
    ]
  }
};

export const OneLink = (args) => twoColumnLink({...args});
OneLink.args = {
  image: {
    src: seal,
    alt: 'Some example alt text'
  },
  left: {
    title: 'Quick links for Voters',
    links: [
      {
        link: {
          link: {
            title: 'Polling Places',
            url: '#'
          }
        },
      },
    ]
  },
  right: {
    title: 'Quick links for Candidates',
    links: [
      {
        link: {
         link: {
           title: 'Election Information',
           url: '#'
         }
        },
      },
    ]
  }
};

export const FiveLinks = (args) => twoColumnLink({...args});
FiveLinks.args = {
  image: {
    src: seal,
    alt: 'Some example alt text'
  },
  left: {
    title: 'Quick links for Voters',
    links: [
      {
        link: {
          link: {
            title: 'Polling Places',
            url: '#'
          }
        },
      },
      {
        link: {
          link: {
            title: 'Vote by Mail',
            url: '#'
          }
        },
      },
      {
        link: {
          link: {
            title: 'Facts About Elections',
            url: '#'
          }
        },
      },
      {
        link: {
          link: {
            title: 'Facts About Elections',
            url: '#'
          }
        },
      },
      {
        link: {
          link: {
            title: 'Facts About Elections',
            url: '#'
          }
        },
      },
    ]
  },
  right: {
    title: 'Quick links for Candidates',
    links: [
      {
        link: {
          link: {
            title: 'Election Information',
            url: '#'
          }
        },
      },
      {
        link: {
          link: {
            title: 'Data and Reports',
            url: '#'
          }
        },
      },
      {
        link: {
          link: {
            title: 'Candidates',
            url: '#'
          }
        },
      },
      {
        link: {
          link: {
            title: 'Candidates',
            url: '#'
          }
        },
      },
      {
        link: {
          link: {
            title: 'Candidates',
            url: '#'
          }
        },
      },
    ]
  }
};

