<?php
declare(strict_types=1);

$pageTitle = 'External factors';
$activeNav = 'external';
require_once __DIR__ . '/includes/header.php';

$api = PUBLIC_URL . '/api/analytics_data.php';
?>

<section class="page-head">
    <div class="container">
        <p class="eyebrow">Market context</p>
        <h1>External factors</h1>
        <p class="lead">
            Dual-axis line charts: revenue vs FX (USD/EUR) and revenue vs gold-linked commodity prices.
        </p>
    </div>
</section>

<div class="container section">
    <div id="xErr" class="alert alert-error" hidden></div>
    <p class="chart-hint muted">Dual-axis lines: wheel zoom, drag to pan.</p>
    <div class="chart-toolbar">
        <button type="button" class="btn btn-ghost btn-sm" id="extResetZoom">Reset zoom</button>
    </div>
    <div class="chart-grid-2">
        <div class="chart-panel"><canvas id="x1"></canvas></div>
        <div class="chart-panel"><canvas id="x2"></canvas></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/hammerjs@2.0.8/hammer.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.2.0/dist/chartjs-plugin-zoom.min.js" crossorigin="anonymous"></script>
<script src="<?php echo h(ASSETS_URL . '/js/chart-interactions.js'); ?>"></script>
<script src="<?php echo h(ASSETS_URL . '/js/charts.js'); ?>"></script>
<script>
(function () {
  var api = <?php echo json_encode($api, JSON_THROW_ON_ERROR); ?>;
  var err = document.getElementById('xErr');
  var charts = [];
  var resetBtn = document.getElementById('extResetZoom');

  function load(w, id) {
    return CompPartsBI.postJson(api, { action: 'widget', widget: w, filters: {} }).then(function (p) {
      if (!p.ok) throw new Error(p.error || w);
      var ch = CompPartsBI.mountChart(document.getElementById(id), p);
      if (ch) charts.push(ch);
    });
  }

  Promise.all([load('revenue_fx', 'x1'), load('revenue_gold', 'x2')]).catch(function (e) {
    err.hidden = false;
    err.textContent = e.message || String(e);
  });

  resetBtn.addEventListener('click', function () {
    charts.forEach(function (c) {
      if (c && typeof c.resetZoom === 'function') c.resetZoom();
    });
  });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
