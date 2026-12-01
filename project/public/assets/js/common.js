'use strict';
const App = (() => {
  const base = document.querySelector('meta[name="app-base"]')?.content ?? '';
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

  class ApiError extends Error {
    constructor(status, code, message, fields = {}) {
      super(message);
      Object.assign(this, { status, code, fields });
    }
  }

  async function api(path, { method = 'GET', body, signal } = {}) {
    const opts = { method, signal, credentials: 'same-origin', headers: { Accept: 'application/json' } };
    if (body !== undefined) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    if (method !== 'GET') opts.headers['X-CSRF-Token'] = csrf();

    let res;
    try {
      res = await fetch(`${base}/api/${path}`, opts);
    } catch (e) {
      if (e.name === 'AbortError') throw e;
      throw new ApiError(0, 'network', 'Could not reach the server. Check your connection and try again.');
    }
    let data = null;
    try { data = await res.json(); } catch { /* non-JSON body */ }
    if (!res.ok) {
      const err = data?.error ?? {};
      if (res.status === 401) err.message = err.message ?? 'Sign in to do this.';
      throw new ApiError(res.status, err.code ?? `http_${res.status}`, err.message ?? `Request failed (${res.status}).`, err.fields ?? {});
    }
    return data;
  }

  function h(tag, attrs = {}, ...children) {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (v === null || v === undefined || v === false) continue;
      if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
      else if (k === 'dataset') Object.assign(el.dataset, v);
      else el.setAttribute(k, v === true ? '' : v);
    }
    for (const c of children.flat()) {
      if (c === null || c === undefined || c === false) continue;
      el.append(c instanceof Node ? c : document.createTextNode(String(c)));
    }
    return el;
  }

  function state(container, kind, message, action) {
    container.setAttribute('aria-busy', kind === 'loading' ? 'true' : 'false');
    if (kind === 'loading') {
      container.replaceChildren(...Array.from({ length: 3 }, () => h('div', { class: 'skeleton', 'aria-hidden': 'true' })),
        h('p', { class: 'visually-hidden' }, 'Loading'));
      return;
    }
    const box = h('div', { class: kind === 'error' ? 'empty empty-error' : 'empty', role: kind === 'error' ? 'alert' : null }, h('p', {}, message));
    if (action) box.append(action);
    container.replaceChildren(box);
  }

  function fmtDate(iso) {
    if (!iso) return '';
    const d = new Date(iso.length === 10 ? `${iso}T00:00:00` : iso.replace(' ', 'T'));
    return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
  }

  function showFieldErrors(form, fields = {}) {
    form.querySelectorAll('.field-error[data-for], .field-error[id$="-error"]').forEach((p) => { p.textContent = ''; });
    form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
    for (const [name, msg] of Object.entries(fields)) {
      const input = form.querySelector(`[name="${CSS.escape(name)}"]`);
      const slot = form.querySelector(`#${CSS.escape(name)}-error`) || form.querySelector(`.field-error[data-for="${CSS.escape(name)}"]`);
      if (input) input.setAttribute('aria-invalid', 'true');
      if (slot) slot.textContent = msg;
    }
    const first = form.querySelector('[aria-invalid="true"]');
    if (first) first.focus();
  }

  return { api, h, state, fmtDate, showFieldErrors, ApiError, base };
})();
