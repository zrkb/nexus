//
// search.js
// Search bar of the top bar: asks while the admin writes, and Ctrl/⌘ + K focuses it
//

const MIN_LENGTH = 2;
const DELAY = 200;

const form = document.querySelector('[data-global-search]');

function init(form) {
  const input = form.querySelector('[role="combobox"]');
  const menu = form.querySelector('.dropdown-menu');
  const list = form.querySelector('[role="listbox"]');

  let timer;
  let request;
  // The text the results on the screen belong to
  let shown = '';

  const term = () => input.value.trim();
  const options = () => [...list.querySelectorAll('[role="option"]')];
  const selected = () => list.querySelector('[aria-selected="true"]');

  function toggle(open) {
    menu.classList.toggle('show', open);
    input.setAttribute('aria-expanded', open);
  }

  function select(option) {
    const previous = selected();

    previous?.setAttribute('aria-selected', 'false');
    previous?.classList.remove('bg-primary-subtle');
    option?.setAttribute('aria-selected', 'true');
    option?.classList.add('bg-primary-subtle');
    option?.scrollIntoView({ block: 'nearest' });

    if (option) {
      input.setAttribute('aria-activedescendant', option.id);
    } else {
      input.removeAttribute('aria-activedescendant');
    }
  }

  function showError() {
    const message = document.createElement('p');

    message.className = 'small text-danger text-center px-4 py-4 mb-0';
    message.textContent = form.dataset.error;
    list.replaceChildren(message);
  }

  async function search(text) {
    request = new AbortController();

    const { signal } = request;

    try {
      const response = await fetch(`${form.dataset.globalSearch}?${new URLSearchParams({ q: text })}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        signal,
      });

      // The session expired: the page itself has to go to the login
      if (response.redirected) {
        window.location.reload();
        return;
      }

      if (!response.ok) throw new Error(`HTTP ${response.status}`);

      const html = await response.text();

      if (signal.aborted) return;

      list.innerHTML = html;
    } catch (error) {
      if (signal.aborted) return;

      console.error('Global search:', error);
      showError();
    }

    shown = text;
    select(null);
    list.scrollTop = 0;
    toggle(document.activeElement === input);
  }

  input.addEventListener('input', () => {
    const text = term();

    clearTimeout(timer);
    request?.abort();

    if (text.length < MIN_LENGTH) {
      shown = '';
      toggle(false);
      return;
    }

    timer = setTimeout(() => search(text), DELAY);
  });

  input.addEventListener('focus', () => toggle(shown !== '' && shown === term()));

  input.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu.classList.contains('show')) {
      // Otherwise the browser clears the field too
      event.preventDefault();
      toggle(false);
    }

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      const all = options();

      if (!all.length || shown !== term()) return;

      event.preventDefault();
      toggle(true);

      const step = event.key === 'ArrowDown' ? 1 : -1;
      const current = all.indexOf(selected());
      const next = current === -1 && step === -1 ? all.length - 1 : current + step;

      select(all[(next + all.length) % all.length]);
    }
  });

  // Enter opens the chosen result, or the first one
  form.addEventListener('submit', (event) => {
    event.preventDefault();

    if (shown === term() && menu.classList.contains('show')) {
      (selected() ?? options()[0])?.click();
    }
  });

  form.addEventListener('focusout', (event) => {
    if (!form.contains(event.relatedTarget)) toggle(false);
  });

  // Pressing on a title or on the scrollbar must not take the focus away
  menu.addEventListener('mousedown', (event) => event.preventDefault());

  document.addEventListener('keydown', (event) => {
    // Text editors use the same keys to add a link
    if (event.key?.toLowerCase() !== 'k' || !(event.ctrlKey || event.metaKey) || event.target.isContentEditable) return;

    event.preventDefault();
    input.focus();
    input.select();
  });
}

if (form) init(form);
