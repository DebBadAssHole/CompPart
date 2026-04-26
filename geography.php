<?php
declare(strict_types=1);

$pageTitle = 'Geographic analytics';
$activeNav = 'geography';
require_once __DIR__ . '/includes/header.php';

$api = PUBLIC_URL . '/api/analytics_data.php';
?>

<section class="page-head">
    <div class="container">
        <p class="eyebrow">Regional structure</p>
        <h1>Geographic purchase analysis</h1>
        <p class="lead">
            VUC / okres / obec attributes on suppliers, crossed with purchase amounts. Okres chart uses year
            <strong>2025</strong> by default — change the year in OLAP explorer for other periods.
        </p>
    </div>
</section>

<div class="container section">
    <div id="gErr" class="alert alert-error" hidden></div>
    <p class="chart-hint muted">Mouse wheel — zoom, drag — pan.</p>
    <div class="chart-toolbar">
        <button type="button" class="btn btn-ghost btn-sm" id="geoResetZoom">Reset chart zoom</button>
    </div>
    <div class="chart-grid-2">
        <div class="chart-panel"><canvas id="g1"></canvas></div>
        <div class="chart-panel"><canvas id="g2"></canvas></div>
        <div class="chart-panel"><canvas id="g3"></canvas></div>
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
  var err = document.getElementById('gErr');
  var charts = [];
  var resetBtn = document.getElementById('geoResetZoom');

  CompPartsBI.postJson(api, { action: 'widget', widget: 'purchase_vuc_stacked', filters: {} })
    .then(function (p) {
      if (!p.ok) throw new Error(p.error || 'vuc');
      var ch = CompPartsBI.mountChart(document.getElementById('g1'), p);
      if (ch) charts.push(ch);
    })
    .catch(function (e) {
      err.hidden = false;
      err.textContent = e.message || String(e);
    });

  CompPartsBI.postJson(api, { action: 'widget', widget: 'okres_purchases', filters: { year: 2025 } })
    .then(function (p) {
      if (!p.ok) return;
      var ch = CompPartsBI.mountChart(document.getElementById('g2'), p);
      if (ch) charts.push(ch);
    })
    .catch(function () {});

  CompPartsBI.postJson(api, {
    action: 'query',
    metric: 'total_purchase_cost',
    dimension: 'obec',
    time_level: 'year',
    filters: {},
  })
    .then(function (p) {
      if (!p.ok) return;
      var ch = CompPartsBI.mountChart(document.getElementById('g3'), p);
      if (ch) charts.push(ch);
    })
    .catch(function () {});

  resetBtn.addEventListener('click', function () {
    charts.forEach(function (c) {
      if (c && typeof c.resetZoom === 'function') c.resetZoom();
    });
  });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
