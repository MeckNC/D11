/**
 * @file
 * Question-and-answer blocks carried over from the old site (#346).
 *
 * The migrated text holds `<h3><button>Question</button></h3><div>Answer</div>`
 * with no script, so every answer showed and the buttons did nothing. Each
 * such heading now opens and closes the block after it. Without script the
 * answers simply stay visible.
 */
(function (Drupal, once) {
  'use strict';

  let count = 0;

  Drupal.behaviors.meckTextAccordion = {
    attach(context) {
      const buttons = once('meck-text-accordion', 'main :is(h2, h3, h4, h5, h6) > button:only-child', context);
      buttons.forEach((button) => {
        const heading = button.parentElement;
        const panel = heading.nextElementSibling;
        if (!panel || panel.tagName !== 'DIV' || button.closest('.usa-accordion, form, [data-meck-nav-home]')) {
          return;
        }
        count += 1;
        panel.id = panel.id || `meck-text-accordion-${count}`;
        heading.classList.add('meck-text-accordion__heading');
        panel.classList.add('meck-text-accordion__panel');
        button.type = 'button';
        button.classList.add('meck-text-accordion__button');
        button.setAttribute('aria-controls', panel.id);
        button.setAttribute('aria-expanded', 'false');
        panel.hidden = true;
        button.addEventListener('click', () => {
          const open = button.getAttribute('aria-expanded') !== 'true';
          button.setAttribute('aria-expanded', open ? 'true' : 'false');
          panel.hidden = !open;
        });
      });
    },
  };
})(Drupal, once);
