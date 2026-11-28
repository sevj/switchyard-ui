// switchyard-ui: behaviour shared by every back office page. No build step, no dependency.

const storage = {
  get(key) { try { return localStorage.getItem(key); } catch { return null; } },
  set(key, value) { try { if (value === null) localStorage.removeItem(key); else localStorage.setItem(key, value); } catch {} },
};

// Page filter: rows with data-search-text are dimmed when they do not match every typed term.
// "/" focuses it; Ctrl K (or ⌘ K) too, as long as the page has no suite-wide search.
const search = document.querySelector('[data-search]');
if (search) {
  const rows = [...document.querySelectorAll('[data-search-text]')];
  search.addEventListener('input', () => {
    const terms = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
    for (const row of rows) {
      const text = row.dataset.searchText;
      row.classList.toggle('dim', terms.length > 0 && !terms.every((term) => text.includes(term)));
    }
  });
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
for (const tabs of document.querySelectorAll('[data-tabs]')) {
  const buttons = [...tabs.querySelectorAll('[role=tab]')];
  const select = (button) => {
    for (const other of buttons) {
      const selected = other === button;
      other.setAttribute('aria-selected', String(selected));
      document.getElementById(other.getAttribute('aria-controls')).hidden = !selected;
    }
  };
  for (const button of buttons) {
    button.addEventListener('click', () => {
      select(button);
      if ('tabsHash' in tabs.dataset) history.replaceState(null, '', `#${button.dataset.hash}`);
    });
  }
  if ('tabsHash' in tabs.dataset) {
    const wanted = buttons.find((button) => `#${button.dataset.hash}` === location.hash);
    if (wanted) select(wanted);
  }
}

for (const link of document.querySelectorAll('a[data-keep-hash]')) {
  link.addEventListener('click', () => { link.hash = location.hash; });
}

// Copy to clipboard: [data-copy] holds the text, an optional [data-copy-label] shows data-done for a moment.
for (const button of document.querySelectorAll('[data-copy]')) {
  button.addEventListener('click', async () => {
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
  });
}

// Menus built on <details data-menu> close when the user clicks elsewhere.
for (const menu of document.querySelectorAll('details[data-menu]')) {
  document.addEventListener('click', (event) => {
    if (menu.open && !menu.contains(event.target)) menu.open = false;
  });
}

// Confirmation before a form that changes something is sent. Delegated, so forms a page loads later
// (a tab fetched over HTTP) are covered too.
document.addEventListener('submit', (event) => {
  const form = event.target instanceof HTMLFormElement ? event.target : null;
  if (form?.dataset.confirm !== undefined && !window.confirm(form.dataset.confirm)) event.preventDefault();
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

// A field with data-autosubmit submits its form as soon as its value changes (a filter select).
document.addEventListener('change', (event) => {
  const field = event.target instanceof Element ? event.target.closest('[data-autosubmit]') : null;
  field?.form?.requestSubmit();
});
