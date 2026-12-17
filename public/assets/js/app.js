/**
 * app.js — loaded on every page.
 * ------------------------------------------------------------------
 * Only user-experience behaviour lives here. Every rule and permission
 * is enforced again in PHP, so the app still works (and stays secure)
 * if JavaScript is turned off.
 *
 *   - sidebar open/close (mobile) and collapse (desktop)
 *   - dropdown menus (profile, notifications)
 *   - flash toasts: close button + auto-dismiss
 *   - <form data-confirm="..."> asks before submitting (NFR-3)
 *   - password show/hide buttons (FR-1.7)
 *   - live character counters: <span data-counter-for="fieldId">
 * ------------------------------------------------------------------
 */

import { icon, hydrateIcons, confirmDialog } from './ui.js';

/* ===================== Sidebar ===================== */

function initSidebar() {
  const shell = document.querySelector('.app-shell');
  const openBtn = document.getElementById('sidebar-open');
  if (!shell || !openBtn) return;

  const backdrop = document.createElement('div');
  backdrop.className = 'sidebar-backdrop';
  shell.appendChild(backdrop);

  const setMobileOpen = (open) => {
    shell.classList.toggle('sidebar-open', open);
    openBtn.setAttribute('aria-expanded', String(open));
    if (open) shell.querySelector('.sidebar .nav-link')?.focus();
  };
  openBtn.addEventListener('click', () => setMobileOpen(true));
  document.getElementById('sidebar-close')?.addEventListener('click', () => { setMobileOpen(false); openBtn.focus(); });
  backdrop.addEventListener('click', () => setMobileOpen(false));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && shell.classList.contains('sidebar-open')) { setMobileOpen(false); openBtn.focus(); }
  });

  // Desktop collapse. The saved default comes from Settings > Preferences (rendered by PHP).
  const collapseBtn = document.getElementById('sidebar-collapse');
  const setCollapsed = (collapsed) => {
    shell.classList.toggle('sidebar-collapsed', collapsed);
    collapseBtn.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
    collapseBtn.setAttribute('aria-expanded', String(!collapsed));
    collapseBtn.querySelector('.nav-link__label').textContent = collapsed ? 'Expand' : 'Collapse';
  };
  if (collapseBtn) {
    setCollapsed(shell.classList.contains('sidebar-collapsed'));
    collapseBtn.addEventListener('click', () => setCollapsed(!shell.classList.contains('sidebar-collapsed')));
  }
}

/* ===================== Dropdown menus ===================== */

function initDropdowns() {
  document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
    const button = dropdown.querySelector('[data-dropdown-button]');
    const menu = dropdown.querySelector('[role="menu"]');
    const items = () => [...menu.querySelectorAll('[role="menuitem"]')];

    const setOpen = (open, focusFirst = false) => {
      menu.hidden = !open;
      button.setAttribute('aria-expanded', String(open));
      dropdown.classList.toggle('is-open', open);
      if (open && focusFirst) items()[0]?.focus();
    };

    button.addEventListener('click', () => setOpen(menu.hidden, true));
    document.addEventListener('click', (event) => { if (!dropdown.contains(event.target)) setOpen(false); });
    dropdown.addEventListener('keydown', (event) => {
      if (menu.hidden) return;
      const list = items();
      const index = list.indexOf(document.activeElement);
      if (event.key === 'Escape') { setOpen(false); button.focus(); }
      if (event.key === 'ArrowDown') { event.preventDefault(); list[(index + 1) % list.length]?.focus(); }
      if (event.key === 'ArrowUp') { event.preventDefault(); list[(index - 1 + list.length) % list.length]?.focus(); }
    });
  });
}

/* ===================== Flash toasts ===================== */

function initToasts() {
  document.querySelectorAll('[data-flash]').forEach((toast) => {
    const remove = () => { toast.classList.add('is-leaving'); setTimeout(() => toast.remove(), 200); };
    toast.querySelector('.toast__close')?.addEventListener('click', remove);
    // Errors stay until dismissed; other messages disappear after a few seconds
    if (!toast.classList.contains('toast--error')) setTimeout(remove, 5000);
  });
}

/* ===================== Confirm before submit ===================== */
/*
 * <form method="post" data-confirm="This cannot be undone." data-confirm-title="Delete bug?"
 *       data-confirm-button="Delete" data-danger>
 */
function initConfirmForms() {
  document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed) return;
    event.preventDefault();
    const ok = await confirmDialog({
      title: form.dataset.confirmTitle || 'Are you sure?',
      message: form.dataset.confirm,
      confirmText: form.dataset.confirmButton || 'Confirm',
      danger: form.hasAttribute('data-danger'),
    });
    if (ok) {
      form.dataset.confirmed = 'true';
      form.requestSubmit(event.submitter || undefined);
    }
  });
}

/* ===================== Password show/hide (FR-1.7) ===================== */

function initPasswordToggles() {
  document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    const input = document.getElementById(button.dataset.togglePassword);
    if (!input) return;
    button.innerHTML = icon('eye', 18);
    button.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.innerHTML = icon(show ? 'eye-off' : 'eye', 18);
      button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      button.setAttribute('aria-pressed', String(show));
    });
  });
}

/* ===================== Character counters ===================== */

function initCounters() {
  document.querySelectorAll('[data-counter-for]').forEach((counter) => {
    const field = document.getElementById(counter.dataset.counterFor);
    if (!field) return;
    const max = Number(field.getAttribute('maxlength')) || 0;
    const update = () => { counter.textContent = max ? `${field.value.length} / ${max}` : String(field.value.length); };
    field.addEventListener('input', update);
    update();
  });
}

/* ===================== Auto-submitting filter forms ===================== */
/*
 * <form method="get" data-auto-submit>: filtering happens in SQL on the server.
 * Selects submit immediately; the search box submits after a short pause, and
 * the cursor is put back at the end of the search text after the reload.
 */
function initAutoSubmitForms() {
  document.querySelectorAll('form[data-auto-submit]').forEach((form) => {
    form.addEventListener('change', (event) => {
      if (event.target.matches('select')) form.requestSubmit();
    });
    const search = form.querySelector('input[type="search"]');
    if (!search) return;
    let timer;
    search.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        sessionStorage.setItem('refocus-search', search.id);
        form.requestSubmit();
      }, 450);
    });
    if (sessionStorage.getItem('refocus-search') === search.id) {
      sessionStorage.removeItem('refocus-search');
      search.focus();
      search.setSelectionRange(search.value.length, search.value.length);
    }
  });
}

hydrateIcons(document);
initAutoSubmitForms();
initSidebar();
initDropdowns();
initToasts();
initConfirmForms();
initPasswordToggles();
initCounters();
