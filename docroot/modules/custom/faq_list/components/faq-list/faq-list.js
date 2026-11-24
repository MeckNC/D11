/**
 * @file
 * FAQ list filter: shows only the questions that contain every typed word,
 * highlights the matches, updates the topic link counts and announces the
 * count (debounced) in a status message. Nothing is sent anywhere.
 *
 * Deep links (when on): each question heading has a stable id made from its
 * text. Opening page#that-id (on load or later) clears a filter that hides
 * it, scrolls to it, moves focus to it and marks it. "Copy link" copies
 * the question's address, updates the address bar with
 * history.replaceState() (no extra Back button entries) and says "Link
 * copied" in a polite status message.
 */
((Drupal, once) => {
  const DIACRITICS = /[\u0300-\u036f]/g;
  // Folds one character at a time, so folded and original offsets match.
  const fold = (s) => {
    let out = '';
    for (const ch of s) {
      const f = ch.normalize('NFD').replace(DIACRITICS, '').toLowerCase();
      out += f.length === ch.length ? f : ch;
    }
    return out;
  };
  // Text of an element with a space at block boundaries, so rich text
  // answers ("<p>one</p><p>two</p>", list items) never run words together.
  const BLOCKS = /^(ADDRESS|BLOCKQUOTE|BR|DD|DIV|DL|DT|FIGCAPTION|FIGURE|H[1-6]|HR|LI|OL|P|PRE|SECTION|TABLE|TBODY|TD|TH|THEAD|TR|UL)$/;
  const textOf = (root) => {
    let out = '';
    const walk = (node) => {
      node.childNodes.forEach((child) => {
        if (child.nodeType === 3) {
          out += child.nodeValue;
        } else if (child.nodeType === 1 && !/^(SCRIPT|STYLE|TEMPLATE)$/.test(child.tagName)) {
          const block = BLOCKS.test(child.tagName);
          if (block) {
            out += ' ';
          }
          walk(child);
          if (block) {
            out += ' ';
          }
        }
      });
    };
    walk(root);
    return out;
  };
  const unmark = (root) => {
    root.querySelectorAll('mark.faq__mark').forEach((m) => {
      const parent = m.parentNode;
      parent.replaceChild(document.createTextNode(m.textContent), m);
      parent.normalize();
    });
  };
  const mark = (root, words) => {
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (walker.nextNode()) {
      nodes.push(walker.currentNode);
    }
    nodes.forEach((node) => {
      const text = node.nodeValue;
      const folded = fold(text);
      const ranges = [];
      words.forEach((w) => {
        let i = folded.indexOf(w);
        while (i !== -1) {
          ranges.push([i, i + w.length]);
          i = folded.indexOf(w, i + w.length);
        }
      });
      if (!ranges.length) {
        return;
      }
      ranges.sort((a, b) => a[0] - b[0]);
      const merged = [];
      ranges.forEach((r) => {
        const last = merged[merged.length - 1];
        if (last && r[0] <= last[1]) {
          last[1] = Math.max(last[1], r[1]);
        } else {
          merged.push(r.slice());
        }
      });
      const frag = document.createDocumentFragment();
      let pos = 0;
      merged.forEach(([a, b]) => {
        if (a > pos) {
          frag.appendChild(document.createTextNode(text.slice(pos, a)));
        }
        const m = document.createElement('mark');
        m.className = 'faq__mark';
        m.textContent = text.slice(a, b);
        frag.appendChild(m);
        pos = b;
      });
      if (pos < text.length) {
        frag.appendChild(document.createTextNode(text.slice(pos)));
      }
      node.parentNode.replaceChild(frag, node);
    });
  };

  const copyText = async (text) => {
    if (navigator.clipboard && window.isSecureContext) {
      try {
        await navigator.clipboard.writeText(text);
        return true;
      } catch (e) {
        // Fall through to the textarea method.
      }
    }
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.setAttribute('aria-hidden', 'true');
    ta.style.position = 'fixed';
    ta.style.top = '0';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    let ok = false;
    try {
      ok = document.execCommand('copy');
    } catch (e) {
      ok = false;
    }
    ta.remove();
    return ok;
  };

  const hashId = () => {
    const raw = window.location.hash.slice(1);
    if (!raw) {
      return '';
    }
    try {
      return decodeURIComponent(raw);
    } catch (e) {
      return raw;
    }
  };

  const deepLinks = (faq) => {
    if (!faq.hasAttribute('data-faq-deep')) {
      return;
    }
    const anchors = [...faq.querySelectorAll('[data-faq-anchor]')];
    // Ids stay unique when cached copies of FAQ blocks share questions.
    anchors.forEach((h) => {
      if (document.getElementById(h.id) === h) {
        return;
      }
      const base = h.id;
      let i = 2;
      while (document.getElementById(`${base}-${i}`)) {
        i += 1;
      }
      h.id = `${base}-${i}`;
      const btn = h.closest('[data-faq-item]').querySelector('[data-faq-copy]');
      if (btn) {
        btn.setAttribute('aria-describedby', h.id);
      }
    });
    const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const mark = (item) => {
      faq.querySelectorAll('.faq__qa--target').forEach((el) => el.classList.remove('faq__qa--target'));
      item.classList.add('faq__qa--target');
    };
    const open = () => {
      const id = hashId();
      const h = id ? anchors.find((a) => a.id === id) : null;
      if (!h) {
        return;
      }
      const item = h.closest('[data-faq-item]');
      const group = h.closest('[data-faq-group]');
      if ((item.hidden || (group && group.hidden)) && faq.faqClearFilter) {
        faq.faqClearFilter();
      }
      mark(item);
      h.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' });
      h.focus({ preventScroll: true });
    };
    anchors.forEach((h) => {
      const item = h.closest('[data-faq-item]');
      const wrap = item.querySelector('[data-faq-copy-wrap]');
      const btn = item.querySelector('[data-faq-copy]');
      const msg = item.querySelector('[data-faq-copied]');
      if (!wrap || !btn || !msg) {
        return;
      }
      let timer = 0;
      wrap.hidden = false;
      btn.addEventListener('click', async () => {
        const url = `${window.location.href.split('#')[0]}#${encodeURIComponent(h.id)}`;
        // Update the address bar without adding a Back button entry.
        window.history.replaceState(window.history.state, '', `#${encodeURIComponent(h.id)}`);
        mark(item);
        const ok = await copyText(url);
        btn.focus();
        clearTimeout(timer);
        msg.textContent = '';
        // A fresh message is announced even when the text repeats.
        setTimeout(() => {
          msg.textContent = ok ? Drupal.t('Link copied') : Drupal.t('Could not copy. The link is in the address bar.');
          wrap.classList.toggle('is-copied', ok);
        }, 50);
        timer = setTimeout(() => {
          msg.textContent = '';
          wrap.classList.remove('is-copied');
        }, 4000);
      });
    });
    window.addEventListener('hashchange', open);
    // Wait for the filter set-up and the layout to settle.
    window.requestAnimationFrame(open);
  };

  Drupal.behaviors.faqList = {
    attach(context) {
      once('faq-list', '[data-faq]', context).forEach((faq) => {
        setupFilter(faq);
        deepLinks(faq);
      });
    },
  };

  function setupFilter(faq) {
    const tools = faq.querySelector('[data-faq-tools]');
    const input = faq.querySelector('[data-faq-q]');
    if (!tools || !input) {
      return;
    }
    const count = faq.querySelector('[data-faq-count]');
    const none = faq.querySelector('[data-faq-none]');
    const clear = faq.querySelector('[data-faq-clear]');
    const groups = [...faq.querySelectorAll('[data-faq-group]')];
    const total = Number(faq.dataset.faqTotal) || faq.querySelectorAll('[data-faq-item]').length;
    const items = [...faq.querySelectorAll('[data-faq-item]')].map((el) => {
      const group = el.closest('[data-faq-group]');
      const topic = group.querySelector('.faq__topic');
      return { el, group, text: fold(`${[...el.querySelectorAll('[data-faq-text]')].map((t) => textOf(t)).join(' ')} ${topic ? topic.textContent : ''}`) };
    });
    let timer = 0;
    const say = (shown, q) => {
      if (!q) {
        count.textContent = Drupal.formatPlural(total, 'Showing 1 question', 'Showing all @count questions');
      } else {
        count.textContent = Drupal.formatPlural(total, 'Showing @shown of 1 question matching “@q”', 'Showing @shown of @count questions matching “@q”', { '@shown': shown, '@q': q });
      }
    };
    const apply = () => {
      const q = input.value.trim().replace(/\s+/g, ' ');
      const words = fold(q).split(' ').filter(Boolean);
      let shown = 0;
      items.forEach((it) => {
        const show = words.every((w) => it.text.includes(w));
        it.el.hidden = !show;
        unmark(it.el);
        if (show) {
          shown += 1;
          if (words.length) {
            it.el.querySelectorAll('[data-faq-text]').forEach((t) => mark(t, words));
          }
        }
      });
      groups.forEach((g) => {
        const n = g.querySelectorAll('[data-faq-item]:not([hidden])').length;
        g.hidden = n === 0;
        const chip = faq.querySelector(`[data-faq-chip="${g.dataset.faqGroup}"]`);
        if (chip) {
          chip.hidden = n === 0;
          chip.querySelector('[data-faq-chip-n]').textContent = String(n);
          chip.querySelector('.faq-vh').textContent = ` ${Drupal.formatPlural(n, 'question', 'questions')}`;
        }
      });
      if (none) {
        none.hidden = shown > 0;
      }
      clearTimeout(timer);
      timer = setTimeout(() => say(shown, q), 250);
    };
    tools.hidden = false;
    // Used by deep links to show a question the filter hides.
    faq.faqClearFilter = () => {
      input.value = '';
      apply();
      clearTimeout(timer);
      say(total, '');
    };
    input.addEventListener('input', apply);
    if (clear) {
      clear.addEventListener('click', () => {
        input.value = '';
        apply();
        input.focus();
      });
    }
    // A value the browser restored (back button).
    if (input.value) {
      apply();
    }
  }
})(Drupal, once);
