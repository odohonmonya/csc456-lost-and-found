<?php?>
<section class="wrap page">
  <h1>My activity</h1>
  <div class="two-col">
    <section aria-labelledby="claims-h">
      <h2 id="claims-h">My claims</h2>
      <div id="my-claims" class="stack-list" aria-live="polite" aria-busy="true"></div>
    </section>

    <section aria-labelledby="reports-h">
      <h2 id="reports-h">My reports</h2>
      <?php if (!$reports): ?>
        <div class="empty">
          <p>You have not reported anything yet.</p>
          <a class="button" href="<?= e(url('report.php')) ?>">Report an item</a>
        </div>
      <?php else: ?>
        <ul class="stack-list" id="my-reports">
          <?php foreach ($reports as $r): ?>
            <li class="row-card" data-item-id="<?= (int)$r['id'] ?>">
              <div>
                <a href="<?= e(url('item.php?id=' . $r['id'])) ?>"><strong><?= e($r['reference']) ?></strong> <?= e($r['title']) ?></a>
                <p class="muted"><?= $r['type'] === 'found' ? 'Found' : 'Lost' ?> at <?= e($r['location']['name']) ?>, <?= e(date('j M Y', strtotime($r['eventDate']))) ?></p>
              </div>
              <div class="row-actions">
                <span class="status status-<?= e($r['status']) ?>"><?= e($r['statusLabel']) ?></span>
                <?php if ($r['status'] === 'open'): ?>
                  <button type="button" class="button button-small button-quiet" data-withdraw="<?= (int)$r['id'] ?>">Withdraw</button>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
</section>
