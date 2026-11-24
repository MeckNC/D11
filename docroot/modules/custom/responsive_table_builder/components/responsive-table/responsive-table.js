/**
 * @file
 * Progressive enhancement for the responsive table component.
 *
 * - Custom breakpoints: toggles .rtb--narrow from the container width
 *   (preset breakpoints are handled by CSS container queries alone).
 * - Scroll mode: shows the scroll hint and keeps the region in the tab order
 *   only while the table actually overflows. Without JavaScript the region is
 *   always focusable and the hint shows below the breakpoint.
 */
((Drupal, once) => {
  Drupal.behaviors.responsiveTableBuilder = {
    attach(context) {
      once('rtb', '[data-rtb]', context).forEach((el) => {
        const breakpoint = parseInt(el.dataset.rtbBreakpoint, 10) || 640;
        const custom = el.classList.contains('rtb--bp-custom');
        const scroller = el.querySelector('.rtb__scroll');
        el.classList.add('rtb--js');
        const update = () => {
          if (custom) {
            el.classList.toggle('rtb--narrow', el.clientWidth < breakpoint);
          }
          if (scroller) {
            const overflow = scroller.scrollWidth > scroller.clientWidth + 1;
            el.classList.toggle('rtb--overflow', overflow);
            if (overflow) {
              scroller.setAttribute('tabindex', '0');
            } else if (document.activeElement !== scroller) {
              scroller.removeAttribute('tabindex');
            }
          }
        };
        update();
        let frame = 0;
        const schedule = () => {
          cancelAnimationFrame(frame);
          frame = requestAnimationFrame(update);
        };
        if ('ResizeObserver' in window) {
          new ResizeObserver(schedule).observe(el);
        } else {
          window.addEventListener('resize', schedule);
        }
      });
    },
  };
})(Drupal, once);
