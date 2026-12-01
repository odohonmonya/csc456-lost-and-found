<?php
$v = fn(string $k) => e((string)($values[$k] ?? ''));
$err = function (string $k) use ($errors) {
    return isset($errors[$k]) ? '<p class="field-error" id="' . e($k) . '-error">' . e($errors[$k]) . '</p>' : '';
};
$inv = fn(string $k) => isset($errors[$k]) ? 'aria-invalid="true" aria-describedby="' . e($k) . '-error"' : '';
?>
<section class="wrap page narrow">
  <h1><?= $editing ? 'Edit report ' . e(item_ref($itemId)) : 'Report an item' ?></h1>
  <p class="lede-dark">Public details appear in the directory. Private details stay with you and the security desk, who use them to check claims.</p>

  <?php if ($formError): ?><p class="flash flash-error" role="alert"><?= e($formError) ?></p><?php endif; ?>

  <form method="post" class="stack form-card" novalidate>
    <?= csrf_field() ?>
    <fieldset class="segmented segmented-light">
      <legend>I have</legend>
      <label><input type="radio" name="report_type" value="found" <?= ($values['report_type'] ?? '') === 'found' ? 'checked' : '' ?>><span>Found an item</span></label>
      <label><input type="radio" name="report_type" value="lost" <?= ($values['report_type'] ?? '') === 'lost' ? 'checked' : '' ?>><span>Lost an item</span></label>
    </fieldset>
    <?= $err('report_type') ?>

    <label for="title">What is it?</label>
    <input id="title" name="title" required minlength="3" maxlength="120" value="<?= $v('title') ?>" placeholder="Black laptop charger" <?= $inv('title') ?>>
    <?= $err('title') ?>

    <label for="public_description">Public description</label>
    <p class="hint">Colour, size, brand, where exactly. Leave out names, ID numbers and serial numbers.</p>
    <textarea id="public_description" name="public_description" rows="3" required minlength="10" maxlength="600" <?= $inv('public_description') ?>><?= $v('public_description') ?></textarea>
    <?= $err('public_description') ?>

    <label for="private_details">Private details <span class="muted">(optional)</span></label>
    <p class="hint">Identifying details only the owner would know. Never shown publicly.</p>
    <textarea id="private_details" name="private_details" rows="3" maxlength="600" <?= $inv('private_details') ?>><?= $v('private_details') ?></textarea>
    <?= $err('private_details') ?>

    <div class="grid-2">
      <div class="stack">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" required <?= $inv('category_id') ?>>
          <option value="">Choose a category</option>
          <?php foreach ($lists['categories'] as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (string)($values['category_id'] ?? '') === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $err('category_id') ?>
      </div>
      <div class="stack">
        <label for="location_id">Where</label>
        <select id="location_id" name="location_id" required <?= $inv('location_id') ?>>
          <option value="">Choose a location</option>
          <?php $zone = null; foreach ($lists['locations'] as $l): ?>
            <?php if ($zone !== $l['zone_name']): ?><?= $zone !== null ? '</optgroup>' : '' ?><optgroup label="<?= e($l['zone_name']) ?>"><?php $zone = $l['zone_name']; endif; ?>
            <option value="<?= (int)$l['id'] ?>" <?= (string)($values['location_id'] ?? '') === (string)$l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option>
          <?php endforeach; ?></optgroup>
        </select>
        <?= $err('location_id') ?>
      </div>
    </div>

    <label for="event_date">Date</label>
    <input id="event_date" name="event_date" type="date" required max="<?= date('Y-m-d') ?>" value="<?= $v('event_date') ?>" <?= $inv('event_date') ?>>
    <?= $err('event_date') ?>

    <div class="actions">
      <button type="submit" class="button button-red"><?= $editing ? 'Save changes' : 'File report' ?></button>
      <a class="button button-quiet" href="<?= e(url($editing ? 'item.php?id=' . $itemId : 'index.php')) ?>">Cancel</a>
    </div>
  </form>
</section>
