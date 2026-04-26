<?php
declare(strict_types=1);

$pageTitle = 'Purchase analytics';
$activeNav = 'purchases';
require_once __DIR__ . '/includes/header.php';

$api = PUBLIC_URL . '/api/analytics_data.php';
?>

<section class="page-head">
    <div class="container">
        <p class="eyebrow">Procurement</p>
        <h1>Purchase analytics</h1>
        <p class="lead">
            Visuals from <code>fact_purchases_daily</code> joined to <code>dim_time</code>, <code>dim_supplier</code>,
            <code>dim_category</code>, <code>dim_brand</code>, <code>dim_currency</code>.
        </p>
    </div>
</section>

<div class="container section">
    <div id="pErr" class="alert alert-error" hidden></div>
    <p class="chart-hint muted">Mouse wheel — zoom, drag — pan on bar charts.</p>
    <div class="chart-toolbar">
        <button type="button" class="btn btn-ghost btn-sm" id="purResetZoom">Reset zoom on all charts</button>
    </div>
    <div class="chart-grid-2">
        <div class="chart-panel"><canvas id="pc1"></canvas></div>
        <div class="chart-panel"><canvas id="pc2"></canvas></div>
        <div class="chart-panel"><canvas id="pc3"></canvas></div>
        <div class="chart-panel"><canvas id="pc4"></canvas></div>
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
  var err = document.getElementById('pErr');
  var charts = [];
  var resetBtn = document.getElementById('purResetZoom');

  function run(widget, canvasId) {
    return CompPartsBI.postJson(api, { action: 'widget', widget: widget, filters: {} }).then(function (p) {
      if (!p.ok) throw new Error(p.error || widget);
      var cv = document.getElementById(canvasId);
      var ch = CompPartsBI.mountChart(cv, p);
      if (ch) charts.push(ch);
    });
  }

  Promise.all([
    run('purchase_cost_year', 'pc1'),
    run('purchase_units_year', 'pc2'),
    run('purchase_vuc_stacked', 'pc3'),
    run('purchase_supplier', 'pc4'),
  ]).catch(function (e) {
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
