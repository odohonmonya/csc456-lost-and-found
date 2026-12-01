<section class="wrap page">
  <h1>Item status service</h1>
  <p class="lede-dark">A read-only SOAP operation, <code>GetPublicItemStatus(itemId)</code>, for campus systems that need an item's public status. It returns the same public fields as the REST API and never private details. The service contract is at <a href="<?= e(url('soap/server.php?wsdl')) ?>">soap/server.php?wsdl</a>.</p>

  <form id="soap-form" class="search search-light" novalidate>
    <label for="soap-id">Item number</label>
    <input id="soap-id" name="itemId" inputmode="numeric" value="3" required>
    <button type="submit" class="button button-red">Look up status</button>
  </form>

  <div id="soap-result" class="panel" aria-live="polite"></div>

  <div class="two-col">
    <section><h2>XML request sent</h2><pre id="soap-request" class="xml"></pre></section>
    <section><h2>XML response received</h2><pre id="soap-response" class="xml"></pre></section>
  </div>
</section>
