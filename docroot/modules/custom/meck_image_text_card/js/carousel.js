/**
 * @file
 * Image text cards: the swipe-through carousel on phones (Figma).
 *
 * On phones the card list scrolls sideways (CSS scroll snap); this adds
 * Previous and Next buttons and a "1 of N" status. Wider screens keep the
 * grid, and without JavaScript the list still swipes.
 */
((Drupal, once) => {
  const phone = window.matchMedia('(max-width: 39.99em)');

  Drupal.behaviors.meckImageTextCardCarousel = {
    attach(context) {
      once('mitc-carousel', '.mitc--phone-carousel', context).forEach((section) => {
        const list = section.querySelector('.mitc__grid');
        const cards = list ? [...list.children] : [];
        if (cards.length < 2) {
          return;
        }
        const nav = document.createElement('div');
        nav.className = 'mitc__nav';
        nav.innerHTML =
          '<button type="button" class="mitc__navbtn mitc__navbtn--prev"><span aria-hidden="true">&lsaquo;</span><span class="visually-hidden">' + Drupal.t('Previous card') + '</span></button>' +
          '<p class="mitc__count" aria-live="polite"></p>' +
          '<button type="button" class="mitc__navbtn mitc__navbtn--next"><span aria-hidden="true">&rsaquo;</span><span class="visually-hidden">' + Drupal.t('Next card') + '</span></button>';
        list.after(nav);
        const prev = nav.querySelector('.mitc__navbtn--prev');
        const next = nav.querySelector('.mitc__navbtn--next');
        const count = nav.querySelector('.mitc__count');
        [prev, next].forEach((b) => b.setAttribute('aria-controls', list.id));

        const current = () => {
          const left = list.getBoundingClientRect().left;
          let best = 0;
          let distance = Infinity;
          cards.forEach((card, i) => {
            const d = Math.abs(card.getBoundingClientRect().left - left);
            if (d < distance) {
              distance = d;
              best = i;
            }
          });
          return best;
        };
        const update = () => {
          const i = current();
          count.textContent = Drupal.t('@n of @total', { '@n': i + 1, '@total': cards.length });
          prev.disabled = i === 0;
          next.disabled = i === cards.length - 1;
        };
        const go = (step) => {
          const i = Math.max(0, Math.min(cards.length - 1, current() + step));
          const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
          list.scrollTo({ left: cards[i].offsetLeft - list.offsetLeft, behavior: reduce ? 'auto' : 'smooth' });
        };
        prev.addEventListener('click', () => go(-1));
        next.addEventListener('click', () => go(1));
        let timer;
        list.addEventListener('scroll', () => {
          clearTimeout(timer);
          timer = setTimeout(update, 80);
        }, { passive: true });
        const layout = () => {
          nav.hidden = !phone.matches;
          update();
        };
        phone.addEventListener('change', layout);
        layout();
      });
    },
  };
})(Drupal, once);
