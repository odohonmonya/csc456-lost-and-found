<section class="wrap page">
  <h1>Review claims</h1>
  <p class="lede-dark">Compare each claimant's evidence with the private details the reporter recorded. Approving returns the item and closes any other claims on it.</p>
  <div class="tabs" role="tablist" aria-label="Claim status">
    <?php foreach (['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Not approved', 'all' => 'All'] as $k => $label): ?>
      <button type="button" role="tab" data-status="<?= e($k) ?>" aria-selected="<?= $k === 'pending' ? 'true' : 'false' ?>"><?= e($label) ?></button>
    <?php endforeach; ?>
  </div>
  <div id="queue" class="stack-list" aria-live="polite" aria-busy="true"></div>
</section>
