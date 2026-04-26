<?php
/**
 * Site footer and closing tags.
 */

declare(strict_types=1);
?>
</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <strong>CompParts, s. r. o.</strong>
            <p class="footer-tagline">Business intelligence &amp; data warehouse coursework — PHP, MySQL, Chart.js.</p>
        </div>
        <div class="footer-meta">
            <p><strong>Course:</strong> DBS II / DT-II</p>
            <p><strong>Student:</strong> Oleksandr Lukanynets</p>
            <p><strong>Year:</strong> 2026 · <strong>Stack:</strong> PHP 8+, PDO, vanilla JS</p>
        </div>
    </div>
</footer>
<script>
(function () {
  var btn = document.getElementById('navToggle');
  var nav = document.getElementById('mainNav');
  if (!btn || !nav) return;
  btn.addEventListener('click', function () {
    var open = nav.classList.toggle('is-open');
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
})();
</script>
</body>
</html>
