/**
 * @file
 * Share on a news story: the phone's own share sheet where there is one,
 * otherwise a small menu (Facebook, X, LinkedIn, Email, Copy link).
 */
((Drupal, once) => {
  Drupal.behaviors.meckNewsShare = {
    attach(context) {
      once('meck-share', '[data-meck-share]', context).forEach((root) => {
        const toggle = root.querySelector('[data-meck-share-toggle]');
        const menu = root.querySelector('.meck-share__menu');
        const status = root.querySelector('[data-meck-share-status]');
        const copy = root.querySelector('[data-meck-share-copy]');
        const url = root.dataset.url || window.location.href;
        const title = root.dataset.title || document.title;
        if (!toggle || !menu) {
          return;
        }
        const close = (focus) => {
          menu.hidden = true;
          toggle.setAttribute('aria-expanded', 'false');
          if (focus) {
            toggle.focus();
          }
        };
        toggle.addEventListener('click', async () => {
          if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
            try {
              await navigator.share({title, url});
              return;
            }
            catch (e) {
              if (e && e.name === 'AbortError') {
                return;
              }
            }
          }
          const open = menu.hidden;
          menu.hidden = !open;
          toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
          if (open) {
            const first = menu.querySelector('a, button');
            if (first) {
              first.focus();
            }
          }
        });
        root.addEventListener('keydown', (event) => {
          if (event.key === 'Escape' && !menu.hidden) {
            close(true);
          }
        });
        document.addEventListener('click', (event) => {
          if (!menu.hidden && !root.contains(event.target)) {
            close(false);
          }
        });
        if (copy) {
          copy.addEventListener('click', async () => {
            let ok = false;
            try {
              await navigator.clipboard.writeText(url);
              ok = true;
            }
            catch (e) {
              ok = false;
            }
            if (status) {
              status.textContent = ok ? Drupal.t('Link copied.') : Drupal.t('Could not copy. The link is @url', {'@url': url});
            }
            close(true);
          });
        }
      });
    },
  };
})(Drupal, once);
