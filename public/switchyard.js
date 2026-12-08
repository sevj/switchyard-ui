// switchyard-ui: behaviour shared by every back office page. No build step, no dependency.

const storage = {
  get(key) { try { return localStorage.getItem(key); } catch { return null; } },
  set(key, value) { try { if (value === null) localStorage.removeItem(key); else localStorage.setItem(key, value); } catch {} },
};

// Page filter: rows with data-search-text are dimmed when they do not match every typed term.
// "/" focuses it; Ctrl K (or ⌘ K) too, as long as the page has no suite-wide search.
// The rows are looked up on each pass, and again after a live refresh, which replaces them.
const search = document.querySelector('[data-search]');
if (search) {
  const filter = () => {
    const terms = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
    for (const row of document.querySelectorAll('[data-search-text]')) {
      const text = row.dataset.searchText.toLowerCase();
      row.classList.toggle('dim', terms.length > 0 && !terms.every((term) => text.includes(term)));
    }
  };
  search.addEventListener('input', filter);
  document.addEventListener('sy:refreshed', filter);
  document.addEventListener('keydown', (event) => {
    const typing = event.target instanceof HTMLElement && event.target.closest('input, textarea, select, [contenteditable]');
    const suite = document.querySelector('[data-suite-search]');
    if ((event.key === '/' && !typing) || (!suite && (event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k')) {
      event.preventDefault();
      search.focus();
      search.select();
    } else if (event.key === 'Escape' && document.activeElement === search) {
      search.value = '';
      search.dispatchEvent(new Event('input'));
      search.blur();
    }
  });
}

// Tabs: [data-tabs] holding [role=tab] buttons with aria-controls; data-tabs-hash keeps the tab in the URL.
// Clicks are delegated, so tabs, copy buttons and kept hashes in HTML a page inserts later work too.
const selectTab = (tabs, button) => {
  for (const other of tabs.querySelectorAll('[role=tab]')) {
    const selected = other === button;
    other.setAttribute('aria-selected', String(selected));
    const panel = document.getElementById(other.getAttribute('aria-controls'));
    if (panel) panel.hidden = !selected;
  }
};
for (const tabs of document.querySelectorAll('[data-tabs][data-tabs-hash]')) {
  const wanted = [...tabs.querySelectorAll('[role=tab]')].find((button) => `#${button.dataset.hash}` === location.hash);
  if (wanted) selectTab(tabs, wanted);
}

// Copy to clipboard: [data-copy] holds the text, an optional [data-copy-label] shows data-done for a moment.
const copy = async (button) => {
  const label = button.querySelector('[data-copy-label]');
  try {
    await navigator.clipboard.writeText(button.dataset.copy);
  } catch {
    return;
  }
  if (label) {
    const text = label.textContent;
    label.textContent = label.dataset.done;
    setTimeout(() => { label.textContent = text; }, 1500);
  }
};

document.addEventListener('click', (event) => {
  const target = event.target instanceof Element ? event.target : null;
  const tab = target?.closest('[data-tabs] [role=tab]');
  if (tab) {
    const tabs = tab.closest('[data-tabs]');
    selectTab(tabs, tab);
    if ('tabsHash' in tabs.dataset) history.replaceState(null, '', `#${tab.dataset.hash}`);
  }
  const kept = target?.closest('a[data-keep-hash]');
  if (kept) kept.hash = location.hash;
  const copyButton = target?.closest('[data-copy]');
  if (copyButton) copy(copyButton);
});

// Menus built on <details data-menu> close when the user clicks elsewhere.
for (const menu of document.querySelectorAll('details[data-menu]')) {
  document.addEventListener('click', (event) => {
    if (menu.open && !menu.contains(event.target)) menu.open = false;
  });
}

// Confirmation before a form that changes something is sent, in the suite's own dialog (catalogue
// "Confirmations"), never the browser's. Delegated, so forms a page loads later (a tab fetched over
// HTTP) are covered too. On the form: data-confirm is the question; data-confirm-text explains what
// happens; data-confirm-what names the object; data-confirm-action labels the confirming button (the
// submit button's own label by default: never "OK"); data-confirm-cancel labels the other one;
// data-confirm-ack asks to tick a box first (the strong level). A destructive submit button (.dng)
// makes the confirming button red.
const confirmDialog = (() => {
  let dialog = null;
  let pending = null;
  const node = (tag, className, text) => {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;
    return element;
  };
  const cancelLabel = () => (document.documentElement.lang || navigator.language || 'en').toLowerCase().startsWith('fr') ? 'Annuler' : 'Cancel';

  const build = () => {
    dialog = node('dialog', 'sy-dialog sy-confirm');
    dialog.addEventListener('close', () => {
      const done = pending;
      pending = null;
      if (done) done(dialog.returnValue === 'confirm');
    });
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) dialog.close('cancel');
    });
    document.body.append(dialog);
  };

  return (form, submitter) => new Promise((resolve) => {
    if (!dialog) build();
    const data = form.dataset;
    const danger = submitter?.classList.contains('dng') ?? false;
    dialog.replaceChildren();
    dialog.setAttribute('aria-labelledby', 'sy-confirm-title');

    const header = node('header');
    header.insertAdjacentHTML('afterbegin', '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke-width="1.5" aria-hidden="true" style="flex: none; margin-top: 2px; stroke: var(' + (danger ? '--sy-bad' : '--sy-warn') + ')"><path d="M8 1.5 15 14H1z"></path><path d="M8 6v4M8 11.8v.4"></path></svg>');
    const titles = node('div');
    const title = node('h3', '', data.confirm || submitter?.textContent?.trim() || '');
    title.id = 'sy-confirm-title';
    titles.append(title);
    if (data.confirmText) titles.append(node('p', '', data.confirmText));
    header.append(titles);
    dialog.append(header);

    const body = node('div', 'body');
    if (data.confirmWhat) body.append(node('div', 'what', data.confirmWhat));
    let ack = null;
    if (data.confirmAck) {
      const label = node('label', 'sy-check');
      ack = node('input');
      ack.type = 'checkbox';
      label.append(ack, document.createTextNode(' ' + data.confirmAck));
      body.append(label);
    }
    if (body.childElementCount > 0) dialog.append(body);

    const footer = node('footer');
    const cancel = node('button', 'sy-btn', data.confirmCancel || cancelLabel());
    cancel.type = 'button';
    cancel.addEventListener('click', () => dialog.close('cancel'));
    const confirm = node('button', danger ? 'sy-btn dng solid' : 'sy-btn pri', data.confirmAction || submitter?.textContent?.trim() || title.textContent);
    confirm.type = 'button';
    confirm.addEventListener('click', () => dialog.close('confirm'));
    if (ack) {
      confirm.disabled = true;
      ack.addEventListener('change', () => { confirm.disabled = !ack.checked; });
    }
    footer.append(cancel, confirm);
    dialog.append(footer);

    pending = resolve;
    dialog.returnValue = '';
    dialog.showModal();
    (ack ?? cancel).focus();
  });
})();

document.addEventListener('submit', (event) => {
  const form = event.target instanceof HTMLFormElement ? event.target : null;
  if (form?.dataset.confirm === undefined || form.dataset.confirmed === '1') return;
  event.preventDefault();
  const submitter = event.submitter instanceof HTMLElement ? event.submitter : form.querySelector('[type=submit]');
  confirmDialog(form, submitter).then((confirmed) => {
    if (!confirmed) return;
    form.dataset.confirmed = '1';
    if (submitter && submitter.form === form) form.requestSubmit(submitter); else form.requestSubmit();
    delete form.dataset.confirmed;
  });
});

// Strong confirmation: the submit button stays disabled until the acknowledgement box is ticked.
const syncAck = (box) => {
  const target = box.form?.querySelector('[data-ack-target]');
  if (target) target.disabled = !box.checked;
};
for (const box of document.querySelectorAll('[data-ack]')) syncAck(box);
document.addEventListener('change', (event) => {
  if (event.target instanceof HTMLInputElement && event.target.matches('[data-ack]')) syncAck(event.target);
});

// Theme: auto, light or dark, kept for every product of the suite.
const themeButtons = [...document.querySelectorAll('[data-theme-choice]')];
const showTheme = () => {
  const current = document.documentElement.dataset.theme ?? 'auto';
  for (const button of themeButtons) button.setAttribute('aria-pressed', String(button.dataset.themeChoice === current));
};
for (const button of themeButtons) {
  button.addEventListener('click', () => {
    const choice = button.dataset.themeChoice;
    if (choice === 'auto') delete document.documentElement.dataset.theme;
    else document.documentElement.dataset.theme = choice;
    storage.set('switchyard.theme', choice === 'auto' ? null : choice);
    showTheme();
  });
}
showTheme();

// Palette: the colour of the accent (amber by default), kept for every product like the theme.
// Status colours never change with it.
const showPalette = () => {
  const current = document.documentElement.dataset.palette ?? 'amber';
  for (const button of document.querySelectorAll('[data-palette-choice]')) {
    button.setAttribute('aria-pressed', String(button.dataset.paletteChoice === current));
  }
};
document.addEventListener('click', (event) => {
  const button = event.target instanceof Element ? event.target.closest('[data-palette-choice]') : null;
  if (!button) return;
  const choice = button.dataset.paletteChoice;
  if (choice === 'amber') delete document.documentElement.dataset.palette;
  else document.documentElement.dataset.palette = choice;
  storage.set('switchyard.palette', choice === 'amber' ? null : choice);
  showPalette();
});
showPalette();

// Contrast: low, normal or high, on top of any palette and theme.
const showContrast = () => {
  const current = document.documentElement.dataset.contrast ?? 'normal';
  for (const button of document.querySelectorAll('[data-contrast-choice]')) {
    button.setAttribute('aria-pressed', String(button.dataset.contrastChoice === current));
  }
};
document.addEventListener('click', (event) => {
  const button = event.target instanceof Element ? event.target.closest('[data-contrast-choice]') : null;
  if (!button) return;
  const choice = button.dataset.contrastChoice;
  if (choice === 'normal') delete document.documentElement.dataset.contrast;
  else document.documentElement.dataset.contrast = choice;
  storage.set('switchyard.contrast', choice === 'normal' ? null : choice);
  showContrast();
});
showContrast();

// A field with data-autosubmit submits its form as soon as its value changes (a filter select).
document.addEventListener('change', (event) => {
  const field = event.target instanceof Element ? event.target.closest('[data-autosubmit]') : null;
  field?.form?.requestSubmit();
});

// Suite search (Ctrl K): [data-suite-search=url] on a link, button or form opens a dialog that asks
// url?q=…&format=json as the user types and lists the results by product and type. Without the script
// the element still leads to the full search page. data-suite-search-text holds the dialog's text as
// JSON (keys below), already translated; %query%, %count%, %products%, %ms% and %product% are filled in.
const suiteTrigger = document.querySelector('[data-suite-search]');
if (suiteTrigger && typeof HTMLDialogElement === 'function') {
  const url = suiteTrigger.dataset.suiteSearch || suiteTrigger.getAttribute('href') || suiteTrigger.getAttribute('action');
  let text = {};
  try { text = JSON.parse(suiteTrigger.dataset.suiteSearchText || '{}'); } catch {}
  const defaults = {
    label: 'Search the suite',
    placeholder: 'Search every product…',
    all: 'every product',
    short: 'Type at least 2 characters.',
    none: 'Nothing found for “%query%”.',
    error: 'The search did not answer. Try again, or press Shift Enter for the full search page.',
    late: '%product% did not answer in time',
    failed: '%product% could not search',
    summary: '%count% results · %products% products answered in %ms% ms',
    summary_one: '%count% result · %products% product answered in %ms% ms',
    hint: '↑ ↓ move · ↵ open · esc close',
  };
  const t = (key, values = {}) => String(text[key] ?? defaults[key] ?? key)
    .replace(/%(\w+)%/g, (match, name) => (name in values ? String(values[name]) : match));

  const el = (tag, className, content) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (content !== undefined) node.textContent = content;
    return node;
  };
  // Only web links become results: a provider's URL never runs script.
  const safeHref = (href) => {
    try {
      const target = new URL(href, location.href);
      return target.protocol === 'http:' || target.protocol === 'https:' ? target.href : null;
    } catch { return null; }
  };
  // A product's mark, sent as markup in answer.marks: kept only when it is a plain drawing (an <svg> of
  // shapes, or an <img> of a web image), without scripts, event handlers or links.
  const SHAPES = new Set(['svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'defs', 'lineargradient', 'radialgradient', 'stop', 'title']);
  const markCache = new Map();
  const mark = (markup) => {
    if (typeof markup !== 'string' || markup === '') return null;
    if (!markCache.has(markup)) {
      const root = new DOMParser().parseFromString(markup, 'text/html').body.firstElementChild;
      let safe = null;
      if (root?.localName === 'img') {
        const src = safeHref(root.getAttribute('src') ?? '');
        if (src) {
          safe = document.createElement('img');
          safe.src = src;
          safe.alt = '';
        }
      } else if (root?.localName === 'svg' && [root, ...root.querySelectorAll('*')].every((node) => SHAPES.has(node.localName.toLowerCase()))) {
        for (const node of [root, ...root.querySelectorAll('*')]) {
          for (const attribute of [...node.attributes]) {
            if (/^on|href$/i.test(attribute.name)) node.removeAttribute(attribute.name);
          }
        }
        safe = document.importNode(root, true);
      }
      if (safe) {
        safe.setAttribute('width', '16');
        safe.setAttribute('height', '16');
        safe.setAttribute('aria-hidden', 'true');
        safe.classList.add('sy-palette-mark');
      }
      markCache.set(markup, safe);
    }
    return markCache.get(markup)?.cloneNode(true) ?? null;
  };
  const searchUrl = (query, json) => {
    const target = new URL(url, location.href);
    if (query) target.searchParams.set('q', query);
    if (json) target.searchParams.set('format', 'json');
    return target;
  };

  const dialog = el('dialog', 'sy-dialog sy-palette');
  dialog.setAttribute('aria-label', t('label'));
  const body = el('div', 'body');
  const field = el('label', 'sy-search');
  field.insertAdjacentHTML('afterbegin', '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" style="stroke: var(--sy-faint)" stroke-width="1.4" aria-hidden="true"><circle cx="6" cy="6" r="4.5"></circle><path d="m9.5 9.5 3 3"></path></svg>');
  field.append(el('span', 'sy-sr', t('label')));
  const input = el('input');
  Object.assign(input, { type: 'search', placeholder: t('placeholder'), autocomplete: 'off', spellcheck: false });
  input.setAttribute('role', 'combobox');
  input.setAttribute('aria-autocomplete', 'list');
  input.setAttribute('aria-controls', 'sy-palette-results');
  input.setAttribute('aria-expanded', 'false');
  field.append(input, el('kbd', '', 'esc'));
  const chips = el('div', 'sy-filters');
  chips.setAttribute('role', 'group');
  body.append(field, chips);
  const list = el('div', 'sy-table-wrap');
  const table = el('div', 'sy-table');
  table.id = 'sy-palette-results';
  table.setAttribute('role', 'listbox');
  table.setAttribute('aria-label', t('label'));
  list.append(table);
  const message = el('div', 'sy-empty');
  message.setAttribute('aria-live', 'polite');
  const foot = el('div', 'sy-foot');
  const status = el('span');
  foot.append(el('span', '', t('hint')), status);
  dialog.append(body, message, list, foot);
  document.body.append(dialog);

  let answer = null;
  let product = null;
  let options = [];
  let selected = -1;
  let pending = null;
  let timer = 0;

  const select = (index) => {
    if (options.length === 0) {
      selected = -1;
      input.removeAttribute('aria-activedescendant');
      return;
    }
    selected = (index + options.length) % options.length;
    options.forEach((option, i) => {
      option.classList.toggle('sel', i === selected);
      option.setAttribute('aria-selected', String(i === selected));
    });
    input.setAttribute('aria-activedescendant', options[selected].id);
    options[selected].scrollIntoView({ block: 'nearest' });
  };

  const say = (line) => {
    message.textContent = line;
    message.hidden = line === '';
  };

  const render = () => {
    table.replaceChildren();
    chips.replaceChildren();
    options = [];
    const groups = answer?.groups ?? [];
    const products = [...new Set(groups.map((group) => group.product))];
    if (product !== null && !products.includes(product)) product = null;
    // One chip per product that answered, to narrow the list without asking again.
    if (products.length > 1) {
      for (const choice of [null, ...products]) {
        const chip = el('button', 'sy-flt' + (choice === product ? ' on' : ''));
        chip.type = 'button';
        chip.setAttribute('aria-pressed', String(choice === product));
        const chipMark = choice === null ? null : mark(answer?.marks?.[choice]);
        if (chipMark) chip.append(chipMark);
        chip.append(choice === product ? el('b', '', choice ?? t('all')) : (choice ?? t('all')));
        chip.addEventListener('click', () => { product = choice; render(); input.focus(); });
        chips.append(chip);
      }
    }
    chips.hidden = products.length < 2;
    for (const group of groups) {
      if (product !== null && group.product !== product) continue;
      const heading = el('div', 'sy-group', `${group.product} · ${String(group.type).toLowerCase()}`);
      const productMark = mark(answer?.marks?.[group.product]);
      if (productMark) heading.prepend(productMark);
      heading.setAttribute('role', 'presentation');
      heading.append(el('span', 'n', String(group.results.length)));
      table.append(heading);
      for (const result of group.results) {
        const href = safeHref(result.url);
        if (href === null) continue;
        const row = el('a', 'sy-tr' + (result.tone === 'bad' ? ' bad' : result.tone === 'warning' ? ' warn' : ''));
        row.href = href;
        row.id = `sy-palette-${options.length}`;
        row.tabIndex = -1;
        row.setAttribute('role', 'option');
        const dot = el('span');
        dot.append(el('span', `sy-dot ${result.tone ?? 'neutral'}`));
        const label = el('span', 'cell-stack');
        label.append(el('span', 'strong', result.label));
        if (result.secondary) label.append(el('small', '', result.secondary));
        row.append(dot, label);
        const index = options.length;
        row.addEventListener('mousemove', () => { if (selected !== index) select(index); });
        table.append(row);
        options.push(row);
      }
    }
    list.hidden = options.length === 0;
    input.setAttribute('aria-expanded', String(options.length > 0));
    select(0);
    const left = [
      ...(answer?.late ?? []).map((name) => t('late', { product: name })),
      ...(answer?.failed ?? []).map((name) => t('failed', { product: name })),
    ];
    // summary_one, when given, is used where the page's language says the count is singular.
    let plural = answer?.count === 1 ? 'one' : 'other';
    try { plural = new Intl.PluralRules(document.documentElement.lang || undefined).select(answer?.count ?? 0); } catch {}
    const summaryKey = plural === 'one' && ('summary_one' in text || !('summary' in text)) ? 'summary_one' : 'summary';
    const summary = answer && answer.count > 0 ? [t(summaryKey, { count: answer.count, products: products.length, ms: answer.took_ms })] : [];
    status.textContent = [...summary, ...left].join(' · ');
  };

  const run = () => {
    const query = input.value.trim();
    pending?.abort();
    pending = null;
    dialog.removeAttribute('aria-busy');
    if (query.length < 2) {
      answer = null;
      render();
      say(query === '' ? '' : t('short'));
      return;
    }
    const controller = new AbortController();
    pending = controller;
    dialog.setAttribute('aria-busy', 'true');
    fetch(searchUrl(query, true), { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: controller.signal })
      .then((response) => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
      })
      .then((data) => {
        if (pending !== controller) return;
        answer = data;
        render();
        say(data.count > 0 ? '' : t('none', { query }));
      })
      .catch((error) => {
        if (error.name === 'AbortError' || pending !== controller) return;
        answer = null;
        render();
        say(t('error'));
      })
      .finally(() => {
        if (pending !== controller) return;
        pending = null;
        dialog.removeAttribute('aria-busy');
      });
  };

  const open = (query = '') => {
    if (dialog.open) {
      input.focus();
      input.select();
      return;
    }
    input.value = query;
    answer = null;
    product = null;
    render();
    say('');
    dialog.showModal();
    input.focus();
    input.select();
    if (query.trim().length >= 2) run();
  };

  input.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(run, 150);
  });
  input.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      // A search field would spend the first Escape on clearing itself: close at once instead.
      event.preventDefault();
      dialog.close();
    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault();
      select(selected + (event.key === 'ArrowDown' ? 1 : -1));
    } else if (event.key === 'Enter' && !event.isComposing) {
      // Enter opens the selected result; Shift Enter, or Enter without results, the full search page.
      event.preventDefault();
      const query = input.value.trim();
      const href = selected >= 0 && !event.shiftKey ? options[selected].href : (query.length >= 2 ? searchUrl(query, false).href : null);
      if (href === null) return;
      if (event.ctrlKey || event.metaKey) window.open(href, '_blank', 'noopener');
      else location.assign(href);
    }
  });
  // A click on the backdrop, outside the dialog's box, closes it.
  dialog.addEventListener('click', (event) => {
    if (event.target !== dialog) return;
    const box = dialog.getBoundingClientRect();
    if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) dialog.close();
  });
  dialog.addEventListener('close', () => {
    pending?.abort();
    pending = null;
    clearTimeout(timer);
  });

  document.addEventListener('keydown', (event) => {
    if ((event.ctrlKey || event.metaKey) && !event.altKey && !event.shiftKey && event.key.toLowerCase() === 'k') {
      event.preventDefault();
      open();
    }
  });
  if (suiteTrigger instanceof HTMLFormElement) {
    const typed = suiteTrigger.querySelector('input');
    suiteTrigger.addEventListener('submit', (event) => { event.preventDefault(); open(typed?.value ?? ''); });
    typed?.addEventListener('focus', () => { const value = typed.value; typed.blur(); open(value); });
  } else {
    suiteTrigger.addEventListener('click', (event) => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) return;
      event.preventDefault();
      open();
    });
  }
}

// Live refresh (catalogue "Live"): sy_live() draws a .sy-live[data-refresh] indicator in the page header.
// data-refresh is the mode ("standard" every 5 s with a bar that fills up to the next refresh, "follow" every
// second with a pulsing dot); data-refresh-every overrides the seconds. Each refresh dispatches a cancelable
// "sy:refresh" event: a page that renders its own data calls event.detail.wait(promise) and the indicator
// follows that promise (preventDefault() alone: nothing to load this time). Otherwise every [data-refresh-region] of the page is replaced by the same region of
// data-refresh-url (the page itself by default), matched by its value or its position. After a refresh,
// "sy:refreshed" is dispatched; dispatch "sy:refresh-now" on the document to refresh at once (after an
// action). A <details data-refresh-keep="key"> keeps the user's open or closed state across refreshes. Times are told in data-refresh-zone, the server's zone (the browser's when absent). No refresh while the tab is hidden or the previous one is running; failures are retried after
// 5, 10, 20 then 30 s. The pause is kept for the tab (sessionStorage) under data-refresh-key or the path.
const session = {
  get(key) { try { return sessionStorage.getItem(key); } catch { return null; } },
  set(key, value) { try { sessionStorage.setItem(key, value); } catch {} },
};

for (const root of document.querySelectorAll('.sy-live[data-refresh]')) {
  let text = {};
  try { text = JSON.parse(root.dataset.refreshText || '{}'); } catch {}
  const follow = root.dataset.refresh === 'follow';
  const every = Math.max(1, Number(root.dataset.refreshEvery) || (follow ? 1 : 5)) * 1000;
  const key = `switchyard.live.${root.dataset.refreshKey || location.pathname}`;
  const chip = root.querySelector('.sy-live-chip');
  const label = root.querySelector('[data-refresh-label]');
  const time = root.querySelector('[data-refresh-time]');
  const bar = root.querySelector('.sy-live-bar');
  const toggle = root.querySelector('[data-refresh-toggle]');
  const status = root.querySelector('[data-refresh-status]');
  const lang = document.documentElement.lang || undefined;
  // The page's times are the server's: the last refresh is told in the same zone, not the browser's.
  const zone = root.dataset.refreshZone || undefined;
  const clock = (date) => {
    try { return date.toLocaleTimeString(lang, { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, timeZone: zone }); } catch { return date.toLocaleTimeString(lang, { hour12: false }); }
  };
  const kept = session.get(key);
  let paused = kept === 'paused' || (kept === null && root.hasAttribute('data-refresh-paused'));
  let state = root.dataset.state;
  let last = root.hasAttribute('data-refresh-now') ? null : new Date();
  let timer = null;
  let ticker = null;
  let busy = false;
  let failures = 0;
  let retryAt = 0;

  const gauge = (ms) => {
    if (!bar) return;
    bar.style.transition = 'none';
    bar.style.width = '0';
    if (ms <= 0) return;
    void bar.offsetWidth;
    bar.style.transition = `width ${ms}ms linear`;
    bar.style.width = '100%';
  };

  const show = (next) => {
    const changed = next !== state;
    state = next;
    root.dataset.state = next;
    if (label) label.textContent = text[next] ?? next;
    let detail = last ? clock(last) : '';
    if (next === 'error') detail = (text.retry_in ?? '%seconds%').replace('%seconds%', String(Math.max(1, Math.ceil((retryAt - Date.now()) / 1000))));
    else if (next === 'offline') detail = last ? (text.last ?? '%time%').replace('%time%', clock(last)) : '';
    if (time) time.textContent = detail ? ` ${detail}` : '';
    if (chip) chip.title = last ? (text.updated ?? '%time%').replace('%time%', clock(last)) : '';
    const action = next === 'paused' ? text.resume : (next === 'error' || next === 'offline') ? text.retry : text.pause;
    if (toggle && action) { toggle.setAttribute('aria-label', action); toggle.title = action; }
    if (changed && status && next !== 'loading') status.textContent = text[next] ?? '';
    if (next === 'error' && !ticker) ticker = setInterval(() => show('error'), 1000);
    if (next !== 'error' && ticker) { clearInterval(ticker); ticker = null; }
  };

  const schedule = (ms) => {
    clearTimeout(timer);
    timer = setTimeout(run, ms);
    gauge(state === 'live' || state === 'error' ? ms : 0);
  };

  const regions = async () => {
    const url = new URL(root.dataset.refreshUrl || location.href, location.href);
    const response = await fetch(url, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin', cache: 'no-store' });
    // A redirect elsewhere (the login page once the session has expired) is a failure, not a page to show.
    if (!response.ok || (response.redirected && new URL(response.url).pathname !== url.pathname)) throw new Error(`refresh ${response.status}`);
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    const named = (list) => new Map([...list].map((region, index) => [region.dataset.refreshRegion || String(index), region]));
    const fresh = named(page.querySelectorAll('[data-refresh-region]'));
    // A group the user unfolded stays unfolded, and one they folded stays folded.
    const kept = new Map([...document.querySelectorAll('details[data-refresh-keep]')].map((details) => [details.dataset.refreshKeep, details.open]));
    for (const [name, region] of named(document.querySelectorAll('[data-refresh-region]'))) {
      const replacement = fresh.get(name);
      if (replacement) region.replaceChildren(...replacement.childNodes);
    }
    for (const details of document.querySelectorAll('details[data-refresh-keep]')) {
      const open = kept.get(details.dataset.refreshKeep);
      if (open !== undefined) details.open = open;
    }
  };

  const load = () => {
    const waits = [];
    const event = new CustomEvent('sy:refresh', { bubbles: true, cancelable: true, detail: { wait: (promise) => { waits.push(promise); } } });
    root.dispatchEvent(event);
    if (waits.length) return Promise.all(waits);
    return event.defaultPrevented ? Promise.resolve() : regions();
  };

  async function run() {
    clearTimeout(timer);
    timer = null;
    // A page removes the indicator once nothing will change anymore (a finished run): refreshing stops.
    if (!root.isConnected) { gauge(0); return; }
    if (paused || busy || document.hidden) return;
    busy = true;
    let outcome = 'live';
    try {
      await load();
    } catch (error) {
      outcome = navigator.onLine === false || error instanceof TypeError ? 'offline' : 'error';
    }
    busy = false;
    if (paused) return;
    if (outcome === 'live') {
      failures = 0;
      last = new Date();
      show('live');
      root.dispatchEvent(new CustomEvent('sy:refreshed', { bubbles: true }));
      schedule(every);
    } else {
      failures += 1;
      const wait = Math.min(30000, 5000 * 2 ** (failures - 1));
      retryAt = Date.now() + wait;
      show(outcome);
      schedule(wait);
    }
  }

  toggle?.addEventListener('click', () => {
    if (state === 'live' || state === 'loading') {
      paused = true;
      clearTimeout(timer);
      session.set(key, 'paused');
      show('paused');
      gauge(0);
    } else {
      paused = false;
      failures = 0;
      session.set(key, 'live');
      if (state === 'paused') show(last ? 'live' : 'loading');
      run();
    }
  });

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) { clearTimeout(timer); gauge(0); } else if (!paused) run();
  });
  document.addEventListener('sy:refresh-now', () => { if (!paused) run(); });

  // A page that only fills itself in the browser, opened paused, still loads once so it is not empty.
  const once = async () => {
    try {
      await load();
      last = new Date();
      root.dispatchEvent(new CustomEvent('sy:refreshed', { bubbles: true }));
    } catch {}
    if (paused) show('paused');
  };

  root.hidden = false;
  // Let the page's own scripts listen to "sy:refresh" before the first load.
  const soon = (callback) => {
    const start = () => setTimeout(callback, 0);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
    else start();
  };
  if (paused) {
    show('paused');
    if (!last) soon(once);
  } else if (last) {
    show('live');
    schedule(every);
  } else {
    show('loading');
    soon(run);
  }
}

// Menu on a phone: [data-nav-toggle] (aria-controls = the sidebar's id) opens and closes the sidebar under
// the bar; Escape closes it. Wider screens never see the toggle, and without the script the sidebar stays.
for (const toggle of document.querySelectorAll('[data-nav-toggle]')) {
  const side = document.getElementById(toggle.getAttribute('aria-controls') || '');
  if (!side) continue;
  const set = (open) => {
    side.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', String(open));
  };
  toggle.addEventListener('click', () => {
    const open = !side.classList.contains('open');
    set(open);
    if (open) (side.querySelector('.sy-nav.on') ?? side.querySelector('.sy-nav'))?.focus();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && side.classList.contains('open')) { set(false); toggle.focus(); }
  });
}

// Rows that open their item: a .sy-tr with data-href goes there on a click (Ctrl, ⌘ or a middle click: a new
// tab) or on Enter, unless the click was on a link, a button or a field inside the row. Delegated, so rows a
// live refresh inserts work too.
const rowTarget = (event) => {
  const row = event.target.closest?.('.sy-tr[data-href]');
  if (!row || event.target.closest('a, button, input, select, textarea, label, summary, form')) return null;
  return row;
};
document.addEventListener('click', (event) => {
  const row = rowTarget(event);
  if (!row || (window.getSelection?.()?.toString() ?? '') !== '') return;
  if (event.ctrlKey || event.metaKey) window.open(row.dataset.href, '_blank', 'noopener');
  else location.assign(row.dataset.href);
});
document.addEventListener('auxclick', (event) => {
  const row = event.button === 1 ? rowTarget(event) : null;
  if (row) window.open(row.dataset.href, '_blank', 'noopener');
});
document.addEventListener('keydown', (event) => {
  if (event.key === 'Enter' && event.target instanceof Element && event.target.matches('.sy-tr[data-href]')) location.assign(event.target.dataset.href);
});

// Fields that depend on a choice: an element with data-show-for (the id of a select or of a radio group's
// name) and data-show-value is shown only while that choice holds the value; its fields are disabled while
// hidden, so a hidden block is never sent. Without the script, every block shows.
const dependents = [...document.querySelectorAll('[data-show-for]')];
const syncDependents = () => {
  for (const block of dependents) {
    const by = block.dataset.showFor;
    const select = document.getElementById(by);
    const value = select instanceof HTMLSelectElement ? select.value : document.querySelector(`input[name="${CSS.escape(by)}"]:checked`)?.value;
    const shown = (block.dataset.showValue ?? '').split('|').includes(value ?? '');
    block.hidden = !shown;
    for (const field of block.querySelectorAll('input, select, textarea')) field.disabled = !shown;
  }
};
if (dependents.length) {
  document.addEventListener('change', (event) => {
    if (event.target instanceof Element && event.target.matches('select, input[type=radio]')) syncDependents();
  });
  syncDependents();
}

// Side menu sections that fold (<details data-nav-group="key">): the browser remembers which ones the user left
// open; the one holding the current page (data-nav-current) always opens.
for (const group of document.querySelectorAll('details[data-nav-group]')) {
  const key = 'switchyard.nav.' + group.dataset.navGroup;
  const saved = storage.get(key);
  if (!group.hasAttribute('data-nav-current') && saved !== null) group.open = saved === 'open';
  group.addEventListener('toggle', () => {
    if (!group.closest('.sy-side')?.hasAttribute('data-nav-filtering')) storage.set(key, group.open ? 'open' : 'closed');
  });
}

// Side menu filter ([data-nav-filter]): keeps the entries whose text, or the label of a section they are in,
// holds every typed term, and opens the sections they are in. Cleared, the menu folds back as it was.
for (const filter of document.querySelectorAll('[data-nav-filter]')) {
  const side = filter.closest('.sy-side');
  if (!side) continue;
  const empty = side.querySelector('[data-nav-empty]');
  const groups = [...side.querySelectorAll('details[data-nav-group]')];
  const wasOpen = new Map();
  const labelOf = (node) => (node.matches('details') ? node.querySelector(':scope > summary .label') : node.querySelector(':scope > .sy-side-label'))?.textContent ?? '';
  const run = () => {
    const terms = filter.value.toLowerCase().split(/\s+/).filter(Boolean);
    const on = terms.length > 0;
    if (on && !side.hasAttribute('data-nav-filtering')) {
      side.setAttribute('data-nav-filtering', '');
      for (const group of groups) wasOpen.set(group, group.open);
    }
    let shown = 0;
    for (const item of side.querySelectorAll('.sy-side-section .sy-nav')) {
      let text = item.textContent;
      for (let node = item.parentElement; node && node !== side; node = node.parentElement) {
        if (node.matches('details[data-nav-group], .sy-side-section')) text += ' ' + labelOf(node);
      }
      text = text.toLowerCase();
      const match = terms.every((term) => text.includes(term));
      item.hidden = !match;
      if (match) shown++;
    }
    for (const group of groups) group.hidden = !group.querySelector('.sy-nav:not([hidden])');
    for (const section of side.querySelectorAll('.sy-side-section')) section.hidden = !section.querySelector('.sy-nav:not([hidden])');
    if (on) {
      for (const group of groups) group.open = true;
    } else if (side.hasAttribute('data-nav-filtering')) {
      for (const group of groups) group.open = wasOpen.get(group) ?? group.open;
      side.removeAttribute('data-nav-filtering');
    }
    if (empty) empty.hidden = !on || shown > 0;
  };
  filter.addEventListener('input', run);
  filter.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && filter.value !== '') { event.stopPropagation(); filter.value = ''; run(); }
  });
}
