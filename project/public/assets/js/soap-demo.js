'use strict';
(() => {
  const { h } = App;
  const form = document.getElementById('soap-form');
  if (!form) return;
  const out = document.getElementById('soap-result');
  const reqPre = document.getElementById('soap-request');
  const resPre = document.getElementById('soap-response');
  const SOAP_NS = 'http://schemas.xmlsoap.org/soap/envelope/';
  const LF_NS = 'urn:aun:lostfound';
  const LABELS = {
    itemId: 'Item number', reference: 'Reference', title: 'Item', reportType: 'Report type', status: 'Status code',
    statusLabel: 'Status', category: 'Category', location: 'Location', campusZone: 'Campus zone',
    eventDate: 'Date lost or found', resolvedOn: 'Returned on',
  };

  const envelope = (id) => `<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope xmlns:soapenv="${SOAP_NS}" xmlns:lf="${LF_NS}">
  <soapenv:Body>
    <lf:GetPublicItemStatusRequest>
      <lf:itemId>${id}</lf:itemId>
    </lf:GetPublicItemStatusRequest>
  </soapenv:Body>
</soapenv:Envelope>`;

  function pretty(xml) {
    let depth = 0;
    return xml.replace(/>\s*</g, '>\n<').split('\n').map((line) => {
      if (/^<\//.test(line)) depth = Math.max(depth - 1, 0);
      const s = '  '.repeat(depth) + line;
      if (/^<[^!?/][^>]*[^/]>$/.test(line) && !/<\/.+>$/.test(line)) depth++;
      return s;
    }).join('\n');
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const raw = form.itemId.value.trim();
    if (!/^\d+$/.test(raw)) {
      out.replaceChildren(h('p', { class: 'form-message is-error', role: 'alert' }, 'Enter an item number, for example 3.'));
      return;
    }
    const body = envelope(raw);
    reqPre.textContent = body;
    resPre.textContent = '';
    out.replaceChildren(h('p', { class: 'muted' }, 'Calling the service…'));

    try {
      const res = await fetch(`${App.base}/soap/server.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'text/xml; charset=utf-8', SOAPAction: '"urn:aun:lostfound#GetPublicItemStatus"' },
        body,
      });
      const text = await res.text();
      resPre.textContent = pretty(text);
      const doc = new DOMParser().parseFromString(text, 'application/xml');
      if (doc.querySelector('parsererror')) throw new Error('The service sent XML that could not be read.');

      const fault = doc.getElementsByTagNameNS(SOAP_NS, 'Fault')[0];
      if (fault) {
        const code = fault.getElementsByTagName('faultcode')[0]?.textContent ?? 'Fault';
        const msg = fault.getElementsByTagName('faultstring')[0]?.textContent ?? '';
        out.replaceChildren(h('p', { class: 'form-message is-error', role: 'alert' }, `${msg} (${code}, HTTP ${res.status})`));
        return;
      }
      const resp = doc.getElementsByTagNameNS(LF_NS, 'GetPublicItemStatusResponse')[0];
      if (!resp) throw new Error('The response did not contain an item status.');
      const rows = Array.from(resp.children).map((el) =>
        h('tr', {}, h('th', { scope: 'row' }, LABELS[el.localName] ?? el.localName), h('td', {}, el.textContent)));
      out.replaceChildren(
        h('p', { class: 'muted' }, `HTTP ${res.status}. Parsed from XML:`),
        h('table', { class: 'kv' }, h('tbody', {}, rows)),
        h('a', { href: `${App.base}/item.php?id=${encodeURIComponent(raw)}` }, 'Open this item'));
    } catch (err) {
      out.replaceChildren(h('p', { class: 'form-message is-error', role: 'alert' }, err.message || 'The service could not be reached.'));
    }
  });
})();
