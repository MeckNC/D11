/**
 * @file
 * Data stat cards: Font Awesome detection and the optional count-up.
 *
 * Font Awesome: icons and trend arrows use the meck theme's icon-fa markup.
 * When Font Awesome is found on the page the section gets "dsc--fa"; when
 * it is still missing after the page has loaded it gets "dsc--no-fa", and
 * CSS hides the card icons and shows the built-in SVG arrows instead.
 *
 * Count-up (on for new blocks since 1.3.0):
 *
 * Runs only when the editor turned it on (data-dsc-countup) and the visitor
 * has not asked for reduced motion. The server always prints the final
 * number, so with reduced motion nothing moves; if the setting turns on while
 * a number is counting (1.5.0), it jumps straight to the final value. The animated number is aria-hidden; the
 * final value is always in the DOM as visually hidden text, and the visible
 * number is reset to the exact original text when the animation ends (about
 * one second, so WCAG 2.2.2 does not require a pause control).
 */
((Drupal, once) => {
  const DURATION = 1000;
  // Prefix (e.g. "$"), number (e.g. "1,250.5"), suffix (e.g. "B", "%").
  const PATTERN = /^(\D*?)(\d[\d,]*(?:\.\d+)?)(.*)$/s;

  function parse(text) {
    const m = PATTERN.exec(text);
    if (!m) {
      return null;
    }
    const raw = m[2];
    const decimals = raw.includes('.') ? raw.split('.')[1].length : 0;
    const target = parseFloat(raw.replace(/,/g, ''));
    if (!Number.isFinite(target)) {
      return null;
    }
    return {
      prefix: m[1],
      suffix: m[3],
      target,
      decimals,
      grouping: raw.includes(','),
    };
  }

  function format(n, p) {
    const fixed = n.toFixed(p.decimals);
    if (!p.grouping) {
      return fixed;
    }
    const [int, dec] = fixed.split('.');
    return int.replace(/\B(?=(\d{3})+(?!\d))/g, ',') + (dec ? `.${dec}` : '');
  }

  function run(el, reduce) {
    const original = el.getAttribute('data-dsc-value') || el.textContent;
    const p = parse(original.trim());
    if (!p || p.target === 0) {
      return;
    }
    const start = performance.now();
    const step = (now) => {
      if (reduce && reduce.matches) {
        el.textContent = original;
        return;
      }
      const t = Math.min(1, (now - start) / DURATION);
      // Ease out.
      const eased = 1 - (1 - t) ** 3;
      el.textContent = p.prefix + format(p.target * eased, p) + p.suffix;
      if (t < 1) {
        window.requestAnimationFrame(step);
      } else {
        el.textContent = original;
      }
    };
    el.textContent = p.prefix + format(0, p) + p.suffix;
    window.requestAnimationFrame(step);
  }

  function hasFontAwesome(section) {
    if (
      window.FontAwesome ||
      window.___FONT_AWESOME___ ||
      document.documentElement.classList.contains('fontawesome-i2svg-active') ||
      section.querySelector('svg.svg-inline--fa')
    ) {
      return true;
    }
    // Web font version: the ::before of an icon uses a Font Awesome font.
    const i = section.querySelector('i.meckco-fa-icon');
    if (!i) {
      return false;
    }
    const before = window.getComputedStyle(i, '::before');
    const content = before.getPropertyValue('content');
    return (
      /font awesome/i.test(before.getPropertyValue('font-family')) &&
      content !== 'none' &&
      content !== ''
    );
  }

  function detect(section) {
    const check = (final) => {
      if (section.classList.contains('dsc--fa')) {
        return;
      }
      if (hasFontAwesome(section)) {
        section.classList.add('dsc--fa');
        section.classList.remove('dsc--no-fa');
      } else if (final) {
        section.classList.add('dsc--no-fa');
      }
    };
    check(false);
    window.setTimeout(() => check(false), 300);
    const late = () => window.setTimeout(() => check(true), 1500);
    if (document.readyState === 'complete') {
      late();
    } else {
      window.addEventListener('load', late, { once: true });
    }
  }

  Drupal.behaviors.dataStatCards = {
    attach(context) {
      once('dsc-fa', '[data-dsc]', context).forEach((section) => {
        if (section.querySelector('.meckco-fa-icon')) {
          detect(section);
        }
      });
      const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
      once('dsc-countup', '[data-dsc-countup]', context).forEach((section) => {
        if (reduce.matches || !('IntersectionObserver' in window)) {
          return;
        }
        const numbers = section.querySelectorAll('[data-dsc-value]');
        const observer = new IntersectionObserver(
          (entries) => {
            entries.forEach((entry) => {
              if (entry.isIntersecting) {
                observer.unobserve(entry.target);
                if (!reduce.matches) {
                  run(entry.target, reduce);
                }
              }
            });
          },
          { threshold: 0.6 },
        );
        numbers.forEach((n) => observer.observe(n));
      });
    },
  };
})(Drupal, once);
