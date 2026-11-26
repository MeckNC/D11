(function accessibilityBehavior(Drupal, once) {
  'use strict';

  const announceNewWindow = (link) => {
    const targetLink = link;
    if (
      targetLink.target !== '_blank' ||
      targetLink.dataset.newWindowNoticeAdded
    ) {
      return;
    }

    // Components (LinkField, Quick links, Tabs...) often print their own
    // "(opens in a new tab)" already: adding a second notice made screen
    // readers announce it twice.
    const already = /opens in a new (tab|window)/i;
    if (
      already.test(targetLink.textContent) ||
      already.test(targetLink.getAttribute('aria-label') || '') ||
      already.test(targetLink.getAttribute('title') || '')
    ) {
      targetLink.dataset.newWindowNoticeAdded = 'true';
      return;
    }

    const notice = ' (opens in a new tab or window)';
    if (targetLink.hasAttribute('aria-label')) {
      targetLink.setAttribute(
        'aria-label',
        `${targetLink.getAttribute('aria-label')}${notice}`,
      );
    } else {
      const screenReaderNotice = document.createElement('span');
      screenReaderNotice.className = 'usa-sr-only';
      screenReaderNotice.textContent = notice;
      targetLink.append(screenReaderNotice);
    }

    targetLink.dataset.newWindowNoticeAdded = 'true';
  };

  const { behaviors } = Drupal;
  behaviors.newWindowLinkNotice = {
    attach(context) {
      once('new-window-link-notice', 'a[target="_blank"]', context).forEach(
        announceNewWindow,
      );

      once('new-window-link-notice-focus', 'body', context).forEach((body) => {
        body.addEventListener('focusin', (event) => {
          const { target } = event;
          const link = target.closest('a[target="_blank"]');
          if (link) {
            announceNewWindow(link);
          }
        });
      });
    },
  };
})(Drupal, window.once);
