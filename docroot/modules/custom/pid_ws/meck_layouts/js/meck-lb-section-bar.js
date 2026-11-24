/**
 * @file
 * The Meck section bar: Move section up/down and Duplicate section.
 *
 * Each button calls its signed link with Drupal Ajax; the server saves the
 * unsaved layout and answers with Layout Builder Plus's own rebuild. After
 * the rebuild, focus goes back to the same button on the moved section (or
 * the other move button when the section reached the top or bottom), and a
 * status message is announced.
 */
((Drupal, drupalSettings, once) => {
  let pending = null;

  const ajaxUrl = (href) => {
    const url = new URL(href, window.location.origin);
    url.searchParams.set('_wrapper_format', 'drupal_ajax');
    return url.pathname + url.search;
  };

  Drupal.behaviors.meckLayoutsSectionIndicators = {
    attach(context) {
      const selector = '.layout-builder.active .lb-plus-section';
      const sections = Array.from(context.querySelectorAll(selector));
      // An Ajax replacement can attach behaviors to a section itself.
      if (context.matches?.(selector)) {
        sections.unshift(context);
      }
      if (!sections.length) {
        return;
      }

      // Give Navigation Plus its normal attach pass before filling any gaps.
      queueMicrotask(() => {
        const indicators = Drupal.behaviors.addIndicatorWrappers;
        if (!indicators?.addWrapper) {
          return;
        }

        const wrappers = [];
        sections.forEach((section) => {
          if (!section.isConnected || !section.matches(selector)
            || section.querySelector(':scope > .section-indicator')) {
            return;
          }
          // A once marker can survive without the wrapper. Keep the marker
          // after repair so Navigation Plus won't add a duplicate later.
          once('section-indicator-wrapper', section);
          indicators.addWrapper(section, 'section');
          wrappers.push(indicators.indicatorWrappers.pop());
        });

        if (wrappers.length) {
          document.dispatchEvent(new CustomEvent('indicatorWrappersAdded', { detail: wrappers }));
        }
      });
    },
  };

  Drupal.behaviors.meckLayoutsSectionBar = {
    attach(context) {
      once('meck-lb-secbar', '[data-meck-lb-secbar] [data-meck-lb-url]', context).forEach((button) => {
        button.addEventListener('click', (event) => {
          event.preventDefault();
          if (button.disabled) {
            return;
          }
          const section = button.closest('.layout-builder__section');
          const action = button.dataset.meckLbAction;
          const delta = Number(button.closest('[data-meck-lb-secbar]').dataset.meckLbDelta);
          // Sections are rebuilt with new markup; find them again by place.
          const target = { up: delta - 1, down: delta + 1, duplicate: delta }[action];
          pending = { action, delta: target, uuid: section ? section.id : null };
          Drupal.ajax({
            url: ajaxUrl(button.dataset.meckLbUrl),
            progress: { type: 'fullscreen', message: Drupal.t('Updating the layout...') },
          }).execute();
        });
      });

      // Put focus back after a rebuild.
      if (pending && document.querySelector('[data-meck-lb-secbar]')) {
        const { action, delta, uuid } = pending;
        let bar = uuid ? document.querySelector(`[id="${CSS.escape(uuid)}"] > [data-meck-lb-secbar]`) : null;
        if (!bar || Number(bar.dataset.meckLbDelta) !== delta) {
          bar = document.querySelector(`[data-meck-lb-secbar][data-meck-lb-delta="${delta}"]`);
        }
        if (bar) {
          pending = null;
          let button = bar.querySelector(`[data-meck-lb-action="${action}"]`);
          if (button && button.disabled) {
            button = bar.querySelector(`[data-meck-lb-action="${action === 'up' ? 'down' : 'up'}"]`);
          }
          (button || bar.querySelector('button:not([disabled])'))?.focus();
        }
      }
    },
  };
})(Drupal, drupalSettings, once);
