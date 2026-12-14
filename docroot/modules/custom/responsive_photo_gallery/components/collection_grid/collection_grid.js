/**
 * @file
 * Photo collection grid (responsive_photo_gallery 1.7.0).
 *
 * A tile opens its collection in the gallery overlay
 * (Drupal.responsivePhotoGallery.createLightbox, gallery.js). The photos
 * come from the tile's <template>, so none loads before it opens. The
 * address follows the overlay: #<grid>-<collection> opens a collection and
 * #<grid>-<collection>-<n> a photo in it, so a link can open either.
 */
((Drupal, once) => {
  const hashFor = (id, key, n) => `#${id}-${key}${n > 1 ? `-${n}` : ''}`;

  const setHash = (hash) => {
    if (!window.history || !window.history.replaceState) {
      return;
    }
    const url = window.location.pathname + window.location.search + (hash || '');
    window.history.replaceState(window.history.state, '', url);
  };

  function initGrid(root) {
    const shared = Drupal.responsivePhotoGallery;
    const dialog = root.querySelector('.rpg-cg__lightbox');
    const id = root.dataset.rpgCgId;
    const tiles = Array.from(root.querySelectorAll('[data-rpg-cg-open]'));
    let openKey = null;
    const lightbox = shared && shared.createLightbox(dialog, {
      onShow: (index) => {
        if (openKey) {
          setHash(hashFor(id, openKey, index + 1));
        }
      },
      onClose: () => {
        openKey = null;
        setHash('');
      },
    });
    if (!lightbox) {
      // No <dialog> support: keep the plain lists of photo links.
      return;
    }
    root.classList.add('rpg-cg--js');

    const photos = (key) => {
      const template = root.querySelector(`template[data-rpg-cg-photos="${CSS.escape(key)}"]`);
      if (!template) {
        return { list: [], title: '' };
      }
      const list = Array.from(template.content.querySelectorAll('[data-rpg-full]')).map((el) => {
        const d = el.dataset;
        return {
          full: d.rpgFull,
          srcset: d.rpgSrcset || '',
          width: d.rpgWidth || '',
          height: d.rpgHeight || '',
          alt: d.rpgAlt || '',
          caption: d.rpgCaption || '',
          credit: d.rpgCredit || '',
          download: d.rpgDownload || '',
          downloadMeta: d.rpgDownloadMeta || '',
          thumb: d.rpgThumb || '',
        };
      });
      return { list, title: template.dataset.rpgCgTitle || '' };
    };

    const openCollection = (key, index, opener) => {
      const { list, title } = photos(key);
      if (!list.length) {
        return false;
      }
      openKey = key;
      lightbox.open(list, Math.min(Math.max(index, 0), list.length - 1), opener, title);
      return true;
    };

    tiles.forEach((tile) => {
      tile.hidden = false;
      tile.addEventListener('click', () => openCollection(tile.dataset.rpgCgOpen, 0, tile));
    });

    // Opened from the address (#<grid>-<collection>[-<n>]); focus returns
    // to the collection's tile when the overlay closes.
    const fromHash = () => {
      const hash = decodeURIComponent(window.location.hash.slice(1));
      if (!hash.startsWith(`${id}-`)) {
        return;
      }
      const rest = hash.slice(id.length + 1);
      const tile = tiles.find((t) => rest === t.dataset.rpgCgOpen || rest.startsWith(`${t.dataset.rpgCgOpen}-`));
      if (!tile || tile.disabled) {
        return;
      }
      const key = tile.dataset.rpgCgOpen;
      const n = parseInt(rest.slice(key.length + 1), 10);
      if (openKey === key && dialog.open) {
        lightbox.show((n || 1) - 1, true);
        return;
      }
      openCollection(key, (n || 1) - 1, tile);
    };
    fromHash();
    window.addEventListener('hashchange', fromHash);
  }

  Drupal.behaviors.responsivePhotoCollectionGrid = {
    attach(context) {
      once('rpg-cg', '[data-rpg-cg]', context).forEach(initGrid);
    },
  };
})(Drupal, once);
