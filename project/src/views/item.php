<?php
$isMine = $item['isMine'] ?? false;
$admin = is_admin($user);
$canClaim = $item['claimable'] && $user && !$isMine && !$admin && (!$myClaim || $myClaim['status'] !== 'pending');
?>
<section class="wrap page item-page" data-item-id="<?= (int)$item['id'] ?>">
  <p class="crumb"><a href="<?= e(url($item['status'] === 'resolved' ? 'history.php' : 'index.php')) ?>">Back to <?= $item['status'] === 'resolved' ? 'returned items' : 'the directory' ?></a></p>

  <article class="tag tag-large tag-<?= e($item['type']) ?>">
    <div class="tag-stub">
      <span class="tag-hole" aria-hidden="true"></span>
      <span class="tag-type"><?= $item['type'] === 'found' ? 'Found' : 'Lost' ?></span>
      <span class="tag-ref"><?= e($item['reference']) ?></span>
    </div>
    <div class="tag-body">
      <p class="status status-<?= e($item['status']) ?>" id="item-status"><?= e($item['statusLabel']) ?></p>
      <h1><?= e($item['title']) ?></h1>
      <p class="tag-desc"><?= e($item['description']) ?></p>
      <dl class="facts">
        <div><dt>Category</dt><dd><?= e($item['category']['name']) ?></dd></div>
        <div><dt><?= $item['type'] === 'found' ? 'Found at' : 'Last seen at' ?></dt><dd><?= e($item['location']['name']) ?> <span class="muted">(<?= e($item['zone']['name']) ?>)</span></dd></div>
        <div><dt><?= $item['type'] === 'found' ? 'Found on' : 'Lost on' ?></dt><dd><time datetime="<?= e($item['eventDate']) ?>"><?= e(date('j M Y', strtotime($item['eventDate']))) ?></time></dd></div>
        <?php if ($item['resolvedAt']): ?>
          <div><dt>Returned on</dt><dd><?= e(date('j M Y', strtotime($item['resolvedAt']))) ?></dd></div>
        <?php endif; ?>
      </dl>
    </div>
  </article>

  <div class="item-columns">
    <div class="item-main">
      <?php if (array_key_exists('privateDetails', $item)): ?>
        <section class="panel panel-private" aria-labelledby="private-h">
          <h2 id="private-h">Private details</h2>
          <p class="muted">Only <?= $admin ? 'you, as security desk staff, and the reporter' : 'you and the security desk' ?> can see this. The desk compares claims against it.</p>
          <p><?= $item['privateDetails'] ? e($item['privateDetails']) : '<span class="muted">None recorded.</span>' ?></p>
          <?php if ($admin && isset($item['reporter'])): ?>
            <p class="muted">Reported by <?= e($item['reporter']['name']) ?>, <?= e($item['reporter']['email']) ?></p>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <?php if ($isMine && $item['status'] === 'open'): ?>
        <section class="panel" aria-labelledby="manage-h">
          <h2 id="manage-h">Your report</h2>
          <div class="actions">
            <a class="button" href="<?= e(url('report.php?id=' . $item['id'])) ?>">Edit report</a>
            <button type="button" class="button button-quiet" data-action="withdraw">Withdraw report</button>
          </div>
          <p class="form-message" id="manage-message" role="status"></p>
        </section>
      <?php endif; ?>

      <?php if ($admin && $item['status'] === 'open'): ?>
        <section class="panel" aria-labelledby="close-h">
          <h2 id="close-h">Close this item</h2>
          <p class="muted">Use this when an item is resolved without a claim, for example a lost item the owner collected at the desk.</p>
          <form id="close-form" class="stack" novalidate>
            <label for="close-note">Note for the record</label>
            <input id="close-note" name="note" maxlength="300" placeholder="Collected at the desk on presentation of ID">
            <button type="submit" class="button">Close item</button>
            <p class="form-message" role="status"></p>
          </form>
        </section>
      <?php endif; ?>

      <section class="panel" id="claim-panel" aria-labelledby="claim-h">
        <h2 id="claim-h">Is this yours?</h2>
        <?php if ($item['type'] === 'lost'): ?>
          <p>This is a lost-item report. If you found it, hand it to the security desk and mention reference <?= e($item['reference']) ?>.</p>
        <?php elseif ($item['status'] === 'resolved'): ?>
          <p>This item has been returned to its owner.</p>
        <?php elseif (!$user): ?>
          <p><a href="<?= e(url('login.php?next=' . urlencode('item.php?id=' . $item['id']))) ?>">Sign in</a> to claim it. You will describe something only the owner would know.</p>
        <?php elseif ($isMine): ?>
          <p>You reported this item. The security desk will contact the owner once a claim is approved.</p>
        <?php elseif ($admin): ?>
          <p>Claims on this item appear in <a href="<?= e(url('admin.php')) ?>">Review claims</a>.</p>
        <?php elseif ($myClaim && $myClaim['status'] === 'pending'): ?>
          <p class="notice">Your claim is with the security desk. Track it in <a href="<?= e(url('my.php')) ?>">My activity</a>.</p>
        <?php endif; ?>

        <?php if ($canClaim): ?>
          <form id="claim-form" class="stack" novalidate>
            <label for="evidence">Describe what proves it is yours</label>
            <p class="hint" id="evidence-hint">Mention details that are not in the public description: marks, contents, a lock-screen photo, a serial number. Only the security desk sees this.</p>
            <textarea id="evidence" name="evidence" rows="5" minlength="20" maxlength="2000" required aria-describedby="evidence-hint evidence-error"></textarea>
            <p class="field-error" id="evidence-error"></p>
            <button type="submit" class="button button-red">Submit claim</button>
            <p class="form-message" role="status"></p>
          </form>
        <?php endif; ?>
      </section>
    </div>

    <aside class="item-side" aria-labelledby="history-h">
      <h2 id="history-h">History</h2>
      <ol class="timeline">
        <?php foreach ($history as $h): ?>
          <li class="timeline-<?= e($h['entity']) ?>">
            <time datetime="<?= e($h['changed_at']) ?>"><?= e(date('j M Y, H:i', strtotime($h['changed_at']))) ?></time>
            <span><?= e($h['entity'] === 'claim' ? 'Claim ' . strtolower(status_label($h['to_status'])) : status_label($h['to_status'])) ?></span>
            <?php if ($h['note']): ?><small><?= e($h['note']) ?></small><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
    </aside>
  </div>
</section>
