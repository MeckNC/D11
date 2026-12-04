/**
 * @file
 * Moves the Navigation sidebar's Tools menu ("Front page": Index, Flush all
 * caches, Run cron…) behind the site logo.
 *
 * The logo still goes to the home page when clicked. Hovering it, or
 * tabbing onto it, opens a panel beside it with Home page and the Tools
 * links; Escape or leaving closes it. The separate "Front page" item is
 * hidden. Without this script the sidebar is unchanged.
 */
((Drupal, once) => {
  Drupal.behaviors.meckAdminNavLogoTools = {
    attach(context) {
      once('meck-logo-tools', '.admin-toolbar__logo', context).forEach((logo) => {
        const item = document.querySelector('li[id^="navigation-link--admin-toolbar-toolshelp"]');
        if (!item) {
          return;
        }
        const top = item.querySelector('ul');
        if (!top) {
          return;
        }
        const panel = document.createElement('div');
        panel.className = 'meck-logo-tools';
        panel.id = 'meck-logo-tools';
        panel.hidden = true;
        const link = (href, text) => {
          const li = document.createElement('li');
          const a = document.createElement('a');
          a.href = href;
          a.textContent = text;
          li.appendChild(a);
          return li;
        };
        const list = document.createElement('ul');
        list.appendChild(link(logo.getAttribute('href') || '/', Drupal.t('Home page')));
        // The Tools menu as it is: single links, and groups (Flush all
        // caches, Development, Run cron) as expandable lists. A group's
        // "Overview" link takes the group's name.
        [...top.children].forEach((li) => {
          const a = li.querySelector(':scope > a, :scope > * > a:not(.toolbar-popover__header)');
          const button = li.querySelector(':scope > button, :scope > * > button');
          const sub = li.querySelector(':scope ul');
          if (sub && button) {
            const name = button.textContent.replace(/\s+/g, ' ').replace(/^Extend /, '').trim();
            const details = document.createElement('details');
            const summary = document.createElement('summary');
            summary.textContent = name;
            details.appendChild(summary);
            const inner = document.createElement('ul');
            sub.querySelectorAll('a[href]').forEach((x) => {
              const text = x.textContent.trim();
              inner.appendChild(link(x.getAttribute('href'), text === 'Overview' ? name : text));
            });
            details.appendChild(inner);
            const holder = document.createElement('li');
            holder.appendChild(details);
            list.appendChild(holder);
          }
          else if (a) {
            list.appendChild(link(a.getAttribute('href'), a.textContent.trim()));
          }
        });
        panel.appendChild(list);
        logo.insertAdjacentElement('afterend', panel);
        logo.setAttribute('aria-describedby', 'meck-logo-tools-hint');
        const hint = document.createElement('span');
        hint.id = 'meck-logo-tools-hint';
        hint.className = 'visually-hidden';
        hint.textContent = Drupal.t('Tools menu follows');
        logo.appendChild(hint);
        item.hidden = true;

        const wrap = logo.parentElement;
        let timer = null;
        const place = () => {
          const r = logo.getBoundingClientRect();
          panel.style.top = `${Math.round(r.top)}px`;
          panel.style.left = `${Math.round(r.right + 8)}px`;
        };
        const open = () => {
          clearTimeout(timer);
          place();
          panel.hidden = false;
        };
        const close = () => {
          timer = setTimeout(() => { panel.hidden = true; }, 150);
        };
        [logo, panel].forEach((el) => {
          el.addEventListener('mouseenter', open);
          el.addEventListener('mouseleave', close);
        });
        logo.addEventListener('focus', open);
        wrap.addEventListener('focusout', (e) => {
          if (!wrap.contains(e.relatedTarget)) {
            panel.hidden = true;
          }
        });
        document.addEventListener('keydown', (e) => {
          if (e.key === 'Escape' && !panel.hidden) {
            panel.hidden = true;
            logo.focus();
          }
        });
      });
    },
  };
})(Drupal, once);
