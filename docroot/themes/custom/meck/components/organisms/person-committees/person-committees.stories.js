import personCommittees from './person-committees.twig';

export default {
  title: 'Dynamic components/Person - Committees',
  component: 'Person committees',
};

export const Default = (args) => personCommittees({...args});
Default.args = {
  committees: [
    {
      highlight: 'secondary-color-blue',
      icon: {
        faIcon: 'phone',
        faStyle: 'light',
        color: 'primary-color-poppy-red',
      },
      link: {
        link: {
          title: 'Example',
          url: '#'
        },
        target: '_blank',
      },
    },
    {
      highlight: 'secondary-color-blue',
      icon: {
        faIcon: 'phone',
        faStyle: 'light',
        color: 'primary-color-poppy-red',
      },
      link: {
        link: {
          title: 'Example',
          url: '#'
        },
        target: '_blank',
      },
    },
    {
      highlight: 'secondary-color-blue',
      icon: {
        faIcon: 'phone',
        faStyle: 'light',
        color: 'primary-color-poppy-red',
      },
      link: {
        link: {
          title: 'Example',
          url: '#'
        },
        target: '_blank',
      },
    },
    {
      highlight: 'secondary-color-blue',
      icon: {
        faIcon: 'phone',
        faStyle: 'light',
        color: 'primary-color-poppy-red',
      },
      link: {
        link: {
          title: 'Example',
          url: '#'
        },
        target: '_blank',
      },
    },
  ]
};

