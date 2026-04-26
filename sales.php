<?php
/**
 * Sales-focused dashboard (revenue, category, GPU, FX vs revenue).
 */

declare(strict_types=1);

$pageTitle = 'Sales analytics';
$activeNav = 'sales';
require_once __DIR__ . '/includes/header.php';

$api = PUBLIC_URL . '/api/analytics_data.php';
?>

<section class="page-head">
    <div class="container">
        <p class="eyebrow">Revenue &amp; mix</p>
        <h1>Sales analytics</h1>
        <p class="lead">
            Key slices of <code>fact_sales_daily</code>: year, month, category, GPU 2025, FX vs revenue.
            Charts: mouse wheel to zoom, drag to pan, button to reset.
        </p>
    </div>
</section>

<div class="container section">
    <div id="salesErr" class="alert alert-error" hidden></div>
    <p class="chart-hint muted">Mouse wheel — zoom in/out · drag chart — pan · button — reset zoom.</p>
    <div class="chart-toolbar">
        <button type="button" class="btn btn-ghost btn-sm" id="salesResetZoom" hidden>Reset zoom on all charts</button>
    </div>
    <div class="chart-grid-2">
        <div class="chart-panel"><canvas id="s1"></canvas></div>
        <div class="chart-panel"><canvas id="s2"></canvas></div>
        <div class="chart-panel"><canvas id="s3"></canvas></div>
        <div class="chart-panel"><canvas id="s4"></canvas></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/hammerjs@2.0.8/hammer.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.2.0/dist/chartjs-plugin-zoom.min.js" crossorigin="anonymous"></script>
<script src="<?php echo h(ASSETS_URL . '/js/chart-interactions.js'); ?>"></script>
<script src="<?php echo h(ASSETS_URL . '/js/charts.js'); ?>"></script>
<script>
(function () {
  var api = <?php echo json_encode($api); ?>;
  var err = document.getElementById('salesErr');
  var charts = [];
  var btn = document.getElementById('salesResetZoom');

  function run(w, id) {
    return CompPartsBI.postJson(api, { action: 'widget', widget: w, filters: {} }).then(function (p) {
      if (!p.ok) throw new Error(p.error || w);
      var ch = CompPartsBI.mountChart(document.getElementById(id), p);
      if (ch) charts.push(ch);
    });
  }

  Promise.all([
    run('revenue_year', 's1'),
    run('revenue_month', 's2'),
    run('revenue_category', 's3'),
    run('gpu_daily_2025', 's4'),
  ])
    .then(function () {
      if (charts.length) btn.hidden = false;
    })
    .catch(function (e) {
      err.hidden = false;
      err.textContent = e.message || String(e);
    });

  btn.addEventListener('click', function () {
    charts.forEach(function (c) {
      if (c && typeof c.resetZoom === 'function') c.resetZoom();
    });
  });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
