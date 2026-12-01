'use strict';
(() => {
  const { api, h, state, fmtDate } = App;
  const queue = document.getElementById('queue');
  const tabs = document.querySelectorAll('.tabs [role="tab"]');
  if (!queue) return;
  let current = 'pending';

  function decisionForm(c, card) {
    const noteId = `note-${c.id}`;
    const checkId = `verified-${c.id}`;
    const msg = h('p', { class: 'form-message', role: 'status' });
    const noteErr = h('p', { class: 'field-error', 'data-for': 'note' });
    const checkErr = h('p', { class: 'field-error', 'data-for': 'verified' });
    const form = h('form', { class: 'decision', novalidate: true },
      h('label', { class: 'check' }, h('input', { type: 'checkbox', name: 'verified', id: checkId }), ' The evidence matches the private details'),
      checkErr,
      h('label', { for: noteId }, 'Note for the record and the claimant'),
      h('input', { id: noteId, name: 'note', maxlength: '300', placeholder: 'Owner described the sticker and unlocked the phone' }),
      noteErr,
      h('div', { class: 'actions' },
        h('button', { type: 'submit', class: 'button button-red', value: 'approve' }, 'Approve and return item'),
        h('button', { type: 'submit', class: 'button button-quiet', value: 'reject' }, 'Reject claim')),
      msg);

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const action = e.submitter?.value ?? 'approve';
      noteErr.textContent = checkErr.textContent = msg.textContent = '';
      msg.className = 'form-message';
      form.querySelectorAll('button').forEach((b) => { b.disabled = true; });
      try {
        const { data } = await api(`claims/${c.id}`, {
          method: 'PATCH',
          body: { action, note: form.note.value, verified: form.verified.checked },
        });
        card.replaceWith(h('div', { class: `notice ${data.status === 'approved' ? 'notice-success' : ''}`, role: 'status' },
          `${data.item.reference} ${data.item.title}: claim ${data.statusLabel.toLowerCase()}. Item is now ${data.item.statusLabel.toLowerCase()}.`));
        if (data.status === 'approved') setTimeout(load, 1200);   // competing claims were closed too
      } catch (err) {
        if (err.fields?.note) noteErr.textContent = err.fields.note;
        if (err.fields?.verified) checkErr.textContent = err.fields.verified;
        msg.textContent = err.message;
        msg.classList.add('is-error');
        form.querySelectorAll('button').forEach((b) => { b.disabled = false; });
      }
    });
    return form;
  }

  function claimCard(c) {
    const card = h('article', { class: 'claim-card' },
      h('header', {},
        h('a', { href: `${App.base}/item.php?id=${c.item.id}` }, h('strong', {}, c.item.reference), ` ${c.item.title}`),
        h('span', { class: `status status-${c.status}` }, c.statusLabel)),
      h('p', { class: 'muted' }, `${c.claimant.name} (${c.claimant.email}) claimed on ${fmtDate(c.submittedAt)}. ${c.item.category}, ${c.item.location}.`),
      h('div', { class: 'compare' },
        h('div', {}, h('h3', {}, 'Claimant says'), h('p', {}, c.evidence)),
        h('div', {}, h('h3', {}, 'Reporter recorded'), h('p', {}, c.item.privateDetails || 'No private details were recorded.'))),
      c.decisionNote ? h('p', { class: 'note' }, `Decision: ${c.decisionNote}`) : null);
    if (c.status === 'pending') card.append(decisionForm(c, card));
    return card;
  }

  async function load() {
    state(queue, 'loading');
    try {
      const { data } = await api(`claims?status=${encodeURIComponent(current)}`);
      if (!data.length) {
        state(queue, 'empty', current === 'pending' ? 'No claims are waiting. New ones appear here.' : 'No claims in this list.');
        return;
      }
      queue.setAttribute('aria-busy', 'false');
      queue.replaceChildren(...data.map(claimCard));
    } catch (err) {
      state(queue, 'error', err.message, h('button', { type: 'button', class: 'button', onclick: load }, 'Try again'));
    }
  }

  tabs.forEach((t) => t.addEventListener('click', () => {
    tabs.forEach((x) => x.setAttribute('aria-selected', String(x === t)));
    current = t.dataset.status;
    load();
  }));
  load();
})();
