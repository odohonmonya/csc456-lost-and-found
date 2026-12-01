<?php
$q = $_GET;
$sel = fn(string $k, string $v) => (($q[$k] ?? '') === $v) ? 'selected' : '';
?>
<section class="hero">
  <div class="wrap">
    <h1><?= e($heading) ?></h1>
    <p class="lede"><?= e($lede) ?></p>
    <form id="search-form" class="search" role="search" data-scope="<?= e($scope) ?>" action="" method="get">
      <label for="q" class="visually-hidden">Search items</label>
      <input id="q" name="q" type="search" placeholder="Try “charger”, “ID card” or “library”"
             value="<?= e($q['q'] ?? '') ?>" maxlength="80" autocomplete="off">
      <button type="submit" class="button button-red">Search</button>

      <div class="filters">
        <fieldset class="segmented">
          <legend class="visually-hidden">Report type</legend>
          <?php foreach (['' => 'All', 'found' => 'Found', 'lost' => 'Lost'] as $val => $label): ?>
            <label><input type="radio" name="type" value="<?= e($val) ?>" <?= (($q['type'] ?? '') === $val) ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <label class="filter">Category
          <select name="category">
            <option value="">Any category</option>
            <?php foreach ($lists['categories'] as $c): ?>
              <option value="<?= e($c['slug']) ?>" <?= $sel('category', $c['slug']) ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="filter">Campus zone
          <select name="zone" id="zone-filter">
            <option value="">Anywhere on campus</option>
            <?php foreach ($lists['zones'] as $z): ?>
              <option value="<?= e($z['slug']) ?>" data-id="<?= (int)$z['id'] ?>" <?= $sel('zone', $z['slug']) ?>><?= e($z['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="filter">Location
          <select name="location" id="location-filter">
            <option value="">Any location</option>
            <?php foreach ($lists['locations'] as $l): ?>
              <option value="<?= e($l['slug']) ?>" data-zone="<?= (int)$l['zone_id'] ?>" <?= $sel('location', $l['slug']) ?>><?= e($l['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
    </form>
  </div>
</section>

<section class="wrap results-section" aria-labelledby="results-heading">
  <div class="results-head">
    <h2 id="results-heading" class="visually-hidden">Results</h2>
    <p id="result-count" class="result-count" aria-live="polite"></p>
  </div>
  <div id="results" class="tag-grid" aria-busy="false"></div>
  <noscript><p class="notice">Turn on JavaScript to search the directory.</p></noscript>
</section>
