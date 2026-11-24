/**
 * @file
 * Mobile disclosures for local contact details and shared footer menus.
 */
((Drupal, once) => {
  const DESKTOP = '(min-width: 1024px)';
  const CHEVRON =
    '<svg class="meck-footer-col__chevron" viewBox="0 0 12 12" aria-hidden="true" focusable="false"><path d="M2.2 4.2 6 8l3.8-3.8" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>';

  function disclosure(heading, label, panel, closeOthers) {
    let button = heading.querySelector('.meck-footer-col__button');
    if (!button) {
      button = document.createElement('button');
      button.type = 'button';
      button.className = 'meck-footer-col__button';
      button.textContent = label.textContent;
      button.setAttribute('aria-controls', panel.id);
      heading.appendChild(button);
    }
    button.insertAdjacentHTML('beforeend', CHEVRON);

    function setExpanded(expanded) {
      button.setAttribute('aria-expanded', String(expanded));
      panel.hidden = !expanded;
    }

    button.addEventListener('click', () => {
      const opening = button.getAttribute('aria-expanded') !== 'true';
      if (opening) {
        closeOthers(setExpanded);
      }
      setExpanded(opening);
    });

    function update(desktop) {
      const active = document.activeElement;
      const focusButton = !desktop && panel.contains(active);
      const focusHeading = desktop && active === button;
      label.hidden = !desktop;
      button.hidden = desktop;
      heading.classList.toggle('meck-footer__disclosure-heading', !desktop);
      setExpanded(desktop);

      if (focusButton) {
        button.focus();
      }
      if (focusHeading) {
        heading.tabIndex = -1;
        heading.focus();
      }
    }

    return { setExpanded, update };
  }

  function initFooter(footer) {
    const sections = [];
    const addDisclosure = (heading, label, panel) => {
      sections.push(disclosure(heading, label, panel, (active) => {
        sections.forEach(({ setExpanded }) => {
          if (setExpanded !== active) {
            setExpanded(false);
          }
        });
      }));
    };
    const contact = footer.querySelector('[data-meck-footer-contact]');

    if (contact) {
      const panel = contact.querySelector('[data-meck-footer-panel]');
      const heading = panel.querySelector('.meck-office-location__title') ||
        document.createElement('h2');
      const label = document.createElement('span');
      label.setAttribute('data-meck-footer-label', '');
      label.textContent = heading.textContent.trim() || Drupal.t('Contact Us');
      heading.replaceChildren(label);
      heading.classList.add('meck-office-location__title');
      contact.prepend(heading);
      addDisclosure(heading, label, panel);
    }

    footer.querySelectorAll('[data-meck-footer-col]').forEach((column) => {
      const heading = column.querySelector('.meck-footer-col__heading');
      const label = column.querySelector('[data-meck-footer-label]');
      // Department sites may still have cached shared markup with an ID on the list.
      const panel = column.querySelector('[data-meck-footer-panel], .meck-footer-col__list[id]');
      if (heading && label && panel) {
        addDisclosure(heading, label, panel);
      }
    });

    // Department sites can receive the base USWDS menus as already rendered HTML.
    footer.querySelectorAll('.meck-footer__menu .usa-footer__primary-content--collapsible').forEach((column) => {
      const heading = column.querySelector(':scope > h2.usa-footer__primary-link');
      const panel = heading?.nextElementSibling;
      if (panel?.matches('ul[id]')) {
        const label = document.createElement('span');
        label.setAttribute('data-meck-footer-label', '');
        label.append(...heading.childNodes);
        heading.appendChild(label);
        addDisclosure(heading, label, panel);
      }
    });

    const desktop = window.matchMedia(DESKTOP);
    const apply = () => sections.forEach((section) => section.update(desktop.matches));
    desktop.addEventListener('change', apply);
    apply();
  }

  Drupal.behaviors.meckFooter = {
    attach(context) {
      once('meck-footer', '[data-meck-footer]', context).forEach(initFooter);
    },
  };
})(Drupal, once);
