import { useEffect } from '@storybook/preview-api';
import base from '../stories/generated/base.json';

/*
 * Each story carries the CSS and JavaScript Drupal attached when it rendered
 * the component on Stage (parameters.meck). Files are loaded from this site
 * (/themes, /modules, /core), so the components look exactly as on the D11
 * sites. Story CSS is swapped when the story changes; theme CSS stays.
 */
const scripts = new Set();
const url = (path) => (/^(https?:)?\/\//.test(path) || path.startsWith('/') ? path : `/${path}`);

function loadCss(path, keep) {
  const href = url(path);
  const old = document.querySelector(`link[data-sb-css="${href}"]`);
  if (old) {
    old.dataset.sbKeep = keep;
    return Promise.resolve();
  }
  return new Promise((resolve) => {
    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = href;
    link.dataset.sbCss = href;
    link.dataset.sbKeep = keep;
    link.onload = link.onerror = () => resolve();
    const last = document.head.querySelector('link[href="./meck/storybook.css"]');
    if (last) {
      last.before(link);
    }
    else {
      document.head.append(link);
    }
  });
}

function loadJs(path) {
  const src = url(path);
  if (scripts.has(src)) {
    return Promise.resolve();
  }
  scripts.add(src);
  return new Promise((resolve) => {
    const script = document.createElement('script');
    script.src = src;
    script.async = false;
    script.onload = script.onerror = () => resolve();
    document.head.append(script);
  });
}

function setSettings(settings) {
  const merged = { path: { baseUrl: '/', pathPrefix: '', currentPath: '', currentPathIsAdmin: false, isFront: false, currentLanguage: 'en' }, ...(settings || {}) };
  let el = document.querySelector('script[data-drupal-selector="drupal-settings-json"]');
  if (!el) {
    el = document.createElement('script');
    el.type = 'application/json';
    el.dataset.drupalSelector = 'drupal-settings-json';
    document.head.append(el);
  }
  const current = window.drupalSettings || JSON.parse(el.textContent || '{}');
  const next = { ...current, ...merged };
  el.textContent = JSON.stringify(next);
  if (window.drupalSettings) {
    Object.assign(window.drupalSettings, merged);
  }
}

export const loaders = [
  async ({ parameters }) => {
    const meck = parameters.meck || {};
    const css = [...base.css, ...(meck.css || [])];
    document.querySelectorAll('link[data-sb-css]').forEach((link) => { link.dataset.sbKeep = 'no'; });
    await Promise.all(css.map((path) => loadCss(path, 'yes')));
    document.querySelectorAll('link[data-sb-css][data-sb-keep="no"]').forEach((link) => link.remove());
    setSettings(meck.settings);
    for (const path of [...base.js, ...(meck.js || [])]) {
      // eslint-disable-next-line no-await-in-loop
      await loadJs(path);
    }
    return {};
  },
];

export const decorators = [
  (storyFn) => {
    useEffect(() => {
      const root = document.getElementById('storybook-root');
      if (root && window.Drupal && window.Drupal.attachBehaviors) {
        try {
          window.Drupal.attachBehaviors(root, window.drupalSettings);
        }
        catch (e) {
          // A behavior that needs the full page; the markup still shows.
        }
      }
    });
    return storyFn();
  },
];

export const parameters = {
  layout: 'fullscreen',
  controls: { disable: true },
  actions: { disable: true },
  a11y: { element: '#storybook-root' },
  options: {
    storySort: { order: ['Introduction', 'Foundations', ['Colors', 'Gradients', 'Typography', 'Buttons'], 'Components', 'Building blocks'] },
  },
  viewport: {
    viewports: {
      phone: { name: 'Phone 376', styles: { width: '376px', height: '812px' } },
      tablet: { name: 'Tablet 768', styles: { width: '768px', height: '1024px' } },
      desktop: { name: 'Desktop 1024', styles: { width: '1024px', height: '900px' } },
      wide: { name: 'Wide 1440', styles: { width: '1440px', height: '900px' } },
    },
  },
};
