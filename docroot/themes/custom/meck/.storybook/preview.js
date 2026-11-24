import { useEffect } from '@storybook/preview-api';
import { INITIAL_VIEWPORTS } from '@storybook/addon-viewport';
import Twig from 'twig';
import { setupTwig } from './setupTwig';

// GLOBAL CSS
import '../components/style.scss';

import './jquery-global.js';
// If in a Drupal project, it's recommended to import a symlinked version of drupal.js.
import './_drupal.js';

import 'uswds/js/uswds-init.min'

// addDecorator deprecated, but not sure how to use this otherwise.
export const decorators = [(storyFn) => {
  useEffect(() => Drupal.attachBehaviors(), []);
  return storyFn();
}];

setupTwig(Twig);

const customViewports = {
  meckwide: {
    name: 'Meck 1400',
    styles: {
      width: '1464px',
      height: '100%',
    },
  },
  meckdesk: {
    name: 'Meck 1024',
    styles: {
      width: '1056px',
      height: '100%',
    },
  },
  meckmobile: {
    name: 'Meck 376',
    styles: {
      width: '408px',
      height: '100%',
    },
  },
};

export const parameters = {
  viewport: {
    viewports: {
      ...customViewports,
      ...INITIAL_VIEWPORTS
    },
  },
  options: {
    storySort: {
      order: [
        'Design system',
        'Heroes',
        'Side by sides',
        'Banners',
        'Cards',
        'Column content',
        'Dynamic components',
        'Organisms',
        'Page structure',
        'Templates',
        'Pages',
        'Building blocks',
        ['Protons', 'Atoms', 'Molecules'],
        'USWDS',
      ],
    },
  },
  actions: {
    argTypesRegex: '^on[A-Z].*'
  }
};
