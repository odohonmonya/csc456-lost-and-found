'use strict';
(() => {
  const { api, h, state, fmtDate } = App;
  const form = document.getElementById('search-form');
  if (!form) return;
  const scope = form.dataset.scope;
  const results = document.getElementById('results');
  const count = document.getElementById('result-count');
  const zoneSel = document.getElementById('zone-filter');
  const locSel = document.getElementById('location-filter');
  let controller = null;
  let timer = null;

  function syncLocations() {
    const zoneId = zoneSel.selectedOptions[0]?.dataset.id ?? '';
    for (const opt of locSel.options) {
      if (!opt.value) continue;
      opt.hidden = zoneId !== '' && opt.dataset.zone !== zoneId;
    }
    if (locSel.selectedOptions[0]?.hidden) locSel.value = '';
  }

  function queryString() {
    const params = new URLSearchParams();
    for (const [k, v] of new FormData(form)) if (String(v).trim() !== '') params.set(k, String(v).trim());
    return params;
  }

  function card(item) {
    const where = `${item.location.name}, ${fmtDate(item.eventDate)}`;
    return h('a', { class: `tag tag-${item.type}`, href: `${App.base}/item.php?id=${item.id}` },
      h('div', { class: 'tag-stub' },
        h('span', { class: 'tag-hole', 'aria-hidden': 'true' }),
        h('span', { class: 'tag-type' }, item.type === 'found' ? 'Found' : 'Lost'),
        h('span', { class: 'tag-ref' }, item.reference)),
      h('div', { class: 'tag-body' },
        h('p', { class: `status status-${item.status}` }, item.statusLabel),
        h('h3', {}, item.title),
        h('p', { class: 'tag-desc' }, item.description),
        h('p', { class: 'tag-meta' }, scope === 'resolved' ? `Returned ${fmtDate(item.resolvedAt)}, ${item.location.name}` : where)));
  }

  async function load() {
    const params = queryString();
    history.replaceState(null, '', params.toString() ? `?${params}` : location.pathname);
    params.set('scope', scope);

    controller?.abort();
    controller = new AbortController();
    state(results, 'loading');
    count.textContent = 'Searching…';
    try {
      const { data, meta } = await api(`items?${params}`, { signal: controller.signal });
      results.setAttribute('aria-busy', 'false');
      if (data.length === 0) {
        count.textContent = 'No matches';
        const action = scope === 'active'
          ? h('a', { class: 'button', href: `${App.base}/report.php?type=lost` }, 'Report a lost item')
          : null;
        state(results, 'empty', scope === 'active'
          ? 'Nothing matches yet. Try fewer words or a wider zone, or report what you lost so the desk can match it.'
          : 'No returned items match these filters.', action);
        return;
      }
      count.textContent = `${meta.total} ${meta.total === 1 ? 'item' : 'items'}${meta.total > data.length ? `, showing ${data.length}` : ''}`;
      results.replaceChildren(...data.map(card));
    } catch (err) {
      if (err.name === 'AbortError') return;
      count.textContent = '';
      state(results, 'error', err.message, h('button', { type: 'button', class: 'button', onclick: load }, 'Try again'));
    }
  }

  form.addEventListener('submit', (e) => { e.preventDefault(); clearTimeout(timer); load(); });
  form.addEventListener('input', (e) => {
    if (e.target === zoneSel) syncLocations();
    clearTimeout(timer);
    timer = setTimeout(load, e.target.type === 'search' ? 300 : 0);
  });
  syncLocations();
  load();
})();
