'use strict';
(() => {
  const { api, h, showFieldErrors } = App;
  const page = document.querySelector('.item-page');
  if (!page) return;
  const itemId = Number(page.dataset.itemId);
  const statusEl = document.getElementById('item-status');

  function setStatus(status, label) {
    statusEl.className = `status status-${status}`;
    statusEl.textContent = label;
  }

  const claimForm = document.getElementById('claim-form');
  claimForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const msg = claimForm.querySelector('.form-message');
    const button = claimForm.querySelector('button[type="submit"]');
    const evidence = claimForm.evidence.value.trim();
    msg.textContent = '';
    msg.className = 'form-message';

    if (evidence.length < 20) {   // quick check; the server validates again
      showFieldErrors(claimForm, { evidence: 'Describe something only the owner would know, in at least 20 characters.' });
      return;
    }
    showFieldErrors(claimForm, {});
    button.disabled = true;
    button.textContent = 'Sending…';
    try {
      const { data } = await api('claims', { method: 'POST', body: { itemId, evidence } });
      setStatus(data.item.status, data.item.statusLabel);
      claimForm.replaceWith(h('div', { class: 'notice notice-success', role: 'status', tabindex: '-1' },
        h('p', {}, h('strong', {}, 'Claim sent to the security desk.'), ` They will compare your description with the private details and decide. Reference ${data.item.reference}.`),
        h('a', { href: `${App.base}/my.php` }, 'Track it in My activity')));
      document.querySelector('.notice-success')?.focus();
    } catch (err) {
      const fields = { ...err.fields };
      if (fields.ownership_evidence) { fields.evidence = fields.ownership_evidence; delete fields.ownership_evidence; }
      showFieldErrors(claimForm, fields);
      msg.textContent = err.message;
      msg.classList.add('is-error');
      button.disabled = false;
      button.textContent = 'Submit claim';
    }
  });

  page.querySelector('[data-action="withdraw"]')?.addEventListener('click', async (e) => {
    if (!confirm('Withdraw this report? It will disappear from the directory.')) return;
    const msg = document.getElementById('manage-message');
    e.target.disabled = true;
    try {
      const { data } = await api(`items/${itemId}`, { method: 'PATCH', body: { action: 'withdraw' } });
      setStatus(data.status, data.statusLabel);
      e.target.closest('.panel').replaceChildren(h('p', { class: 'notice' }, 'Report withdrawn. It is no longer listed.'));
    } catch (err) {
      msg.textContent = err.message;
      msg.classList.add('is-error');
      e.target.disabled = false;
    }
  });

  const closeForm = document.getElementById('close-form');
  closeForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const msg = closeForm.querySelector('.form-message');
    try {
      const { data } = await api(`items/${itemId}`, { method: 'PATCH', body: { action: 'close', note: closeForm.note.value } });
      setStatus(data.status, data.statusLabel);
      closeForm.closest('.panel').replaceChildren(h('p', { class: 'notice notice-success' }, 'Item closed and moved to Returned.'));
    } catch (err) {
      msg.textContent = err.message;
      msg.classList.add('is-error');
    }
  });
})();
