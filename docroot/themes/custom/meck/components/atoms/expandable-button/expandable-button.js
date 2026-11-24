/* eslint-disable */
Drupal.behaviors.meckHiddenItems = {
  attach: function (context, settings) {
    let showMoreContainerCollections = document.querySelectorAll('.meckco-show-more-wrapper');
    if (window.matchMedia('(max-width: 1024px)').matches) {
      showMoreContainerCollections?.forEach(showMoreContainer => {
        let showItems = showMoreContainer.dataset.drupalCollapseShow;
        let items = showMoreContainer.querySelectorAll('.meckco-show-more-wrapper .meckco-show-more-item, .meckco-show-more-wrapper .meckco-card');

        if (items?.length > showItems) {
          items[showItems].tabIndex = -1;
          items.forEach((el, index) => {
            if (index >= showItems) {
              el.hidden = true;
            }
          });

          let btn = showMoreContainer.querySelector('.meckco-show-more-button');
          btn.parentElement.style.display = 'flex';
        }
      });
    }
  },
};

Drupal.behaviors.meckShowMoreButton = {
  attach: function (context, settings) {
    let showMoreContainerCollections = document.querySelectorAll('.meckco-show-more-wrapper');
    showMoreContainerCollections?.forEach(showMoreContainer => {
      let btn = showMoreContainer.querySelector('.meckco-show-more-button');
      let hiddenItems = btn.parentElement.previousElementSibling.querySelectorAll('.meckco-show-more-wrapper .meckco-show-more-item[hidden], .meckco-show-more-wrapper .meckco-card[hidden]');

      btn.addEventListener('click', () => {
        showMoreContainer.toggleAttribute('data-drupal-collapsed');

        let text = showMoreContainer.querySelector('.text-with-readmore__header-subtext');
        if (text) {
          let id = text.id;
          let clamp = window?.meckco?.readMores[id];

          if (clamp && !showMoreContainer.hasAttribute('data-drupal-collapsed')) {
            clamp.reload(
              {
                clamp: 'auto',
                useOriginalText: true,
                disableCssClamp: true
              });
          } else if(clamp) {
            clamp.reload({
              clamp: showMoreContainer.getAttribute('data-drupal-collapse-show'),
              useOriginalText: true,
              disableCssClamp: true
            });
          }
        }


        hiddenItems.forEach(el => {
          el.toggleAttribute('hidden');
        });

        if (btn.classList.contains('collapsed')) {
          btn.innerHTML = btn.dataset.collapseText;
          btn.classList.remove('collapsed');
          btn.classList.add('expanded');
          hiddenItems[0]?.focus();
        } else {
          btn.innerHTML = btn.dataset.expandText;
          btn.classList.remove('expanded');
          btn.classList.add('collapsed');
        }
      });
    });
  },
};

Drupal.behaviors.meckMobileExpandableButton = {
  attach: function (context, settings) {
    //another type of mobile expandable btn, e.g. search filter btn on mobile, site menu btn on mobile
    let btns = document.querySelectorAll('button.meckco-mobile-expandable-btn');

    btns?.forEach((btn) => {
      let btnControlDivId = btn.getAttribute('aria-controls');
      let btnControlDiv = document.getElementById(btnControlDivId);
      if (window.matchMedia('(max-width: 1024px)').matches) {
        btnControlDiv.tabIndex = -1;
        btnControlDiv.setAttribute('hidden', '');
      }

      btn.addEventListener('click', () => {
        if(btn.getAttribute('aria-expanded') === 'true') {
          btn.setAttribute('aria-expanded', 'false');
          btnControlDiv.setAttribute('hidden', '');
          btnControlDiv.setAttribute('aria-hidden', '');
        }
        else {
          btn.setAttribute('aria-expanded', 'true');
          btnControlDiv.removeAttribute('hidden');
          btnControlDiv.removeAttribute('aria-hidden');
        }
      });
    })
  },
};
