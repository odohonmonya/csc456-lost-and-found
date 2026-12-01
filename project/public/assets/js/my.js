'use strict';
(() => {
  const { api, h, state, fmtDate } = App;
  const list = document.getElementById('my-claims');
  if (!list) return;

  function claimRow(c) {
    const row = h('article', { class: 'row-card' },
      h('div', {},
        h('a', { href: `${App.base}/item.php?id=${c.item.id}` }, h('strong', {}, c.item.reference), ` ${c.item.title}`),
        h('p', { class: 'muted' }, `Claimed ${fmtDate(c.submittedAt)}${c.decidedAt ? `, decided ${fmtDate(c.decidedAt)}` : ''}`),
        c.decisionNote ? h('p', { class: 'note' }, c.decisionNote) : null),
      h('div', { class: 'row-actions' },
        h('span', { class: `status status-${c.status}` }, c.statusLabel)));
    if (c.status === 'pending') {
      const btn = h('button', { type: 'button', class: 'button button-small button-quiet' }, 'Withdraw');
      btn.addEventListener('click', async () => {
        if (!confirm('Withdraw this claim?')) return;
        btn.disabled = true;
        try {
          const { data } = await api(`claims/${c.id}`, { method: 'PATCH', body: { action: 'withdraw' } });
          row.replaceWith(claimRow(data));
        } catch (err) {
          btn.disabled = false;
          row.append(h('p', { class: 'form-message is-error', role: 'alert' }, err.message));
        }
      });
      row.querySelector('.row-actions').append(btn);
    }
    return row;
  }

  async function load() {
    state(list, 'loading');
    try {
      const { data } = await api('claims?mine=1');
      if (!data.length) {
        state(list, 'empty', 'You have not claimed anything. Browse found items to look for yours.',
          h('a', { class: 'button', href: `${App.base}/index.php?type=found` }, 'Browse found items'));
        return;
      }
      list.setAttribute('aria-busy', 'false');
      list.replaceChildren(...data.map(claimRow));
    } catch (err) {
      state(list, 'error', err.message, h('button', { type: 'button', class: 'button', onclick: load }, 'Try again'));
    }
  }

  // Withdraw a report from "My reports"
  document.getElementById('my-reports')?.addEventListener('click', async (e) => {
    const id = e.target.dataset?.withdraw;
    if (!id || !confirm('Withdraw this report? It will disappear from the directory.')) return;
    e.target.disabled = true;
    try {
      const { data } = await api(`items/${id}`, { method: 'PATCH', body: { action: 'withdraw' } });
      const status = e.target.closest('.row-actions').querySelector('.status');
      status.className = `status status-${data.status}`;
      status.textContent = data.statusLabel;
      e.target.remove();
    } catch (err) {
      e.target.disabled = false;
      alert(err.message);
    }
  });

  load();
})();
