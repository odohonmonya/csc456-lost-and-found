</main>
<footer class="site-footer">
  <div class="wrap footer-row">
    <p>Campus Lost &amp; Found, American University of Nigeria, Yola. Hand found items to the security desk.</p>
    <p><a href="<?= e(url('service-demo.php')) ?>">Item status service (SOAP)</a></p>
    <p class="credit">CSC 456 project, Fall 2026, by Abel Onmonya Odoh (A00024091)</p>
  </div>
</footer>
<script src="<?= e(url('assets/js/common.js')) ?>"></script>
<?php foreach ($scripts as $s): ?>
<script src="<?= e(url('assets/js/' . $s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
