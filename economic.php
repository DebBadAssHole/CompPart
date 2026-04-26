<?php
declare(strict_types=1);

$pageTitle = 'Economic overview';
$activeNav = 'economic';
require_once __DIR__ . '/includes/header.php';

$api = PUBLIC_URL . '/api/analytics_data.php';
?>

<section class="page-head">
    <div class="container">
        <p class="eyebrow">Consolidated P&amp;L view</p>
        <h1>Economic overview</h1>
        <p class="lead">
            Net sales (<code>fact_sales_daily</code>), purchase spend (<code>fact_purchases_daily</code>),
            staff (<code>fact_employee_costs_yearly</code>) and operating costs (<code>fact_operating_costs_yearly</code>)
            rolled to calendar year. Profit = revenue − all three cost buckets; profitability = profit ÷ revenue.
        </p>
    </div>
</section>

<div class="container section">
    <div id="econError" class="alert alert-error" hidden></div>
    <p class="chart-hint muted">
        Charts: mouse wheel zooms, drag pans. The button below resets both charts.
    </p>
    <div class="chart-toolbar">
        <button type="button" class="btn btn-ghost btn-sm" id="econResetZoom">Reset chart zoom</button>
    </div>
    <div id="kpiRow" class="kpi-grid">
        <div class="kpi-card"><div class="kpi-label">Latest year</div><div class="kpi-value" id="kpiYear">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Revenue</div><div class="kpi-value" id="kpiRev">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Total costs</div><div class="kpi-value" id="kpiCost">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Profit</div><div class="kpi-value" id="kpiProfit">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Profitability</div><div class="kpi-value" id="kpiMargin">—</div></div>
    </div>

    <div class="chart-grid-2">
        <div class="chart-panel">
            <canvas id="chartEconLines" aria-label="Revenue profit chart"></canvas>
        </div>
        <div class="chart-panel">
            <canvas id="chartCostsStack" aria-label="Costs breakdown chart"></canvas>
        </div>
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
  var err = document.getElementById('econError');
  var c1 = null;
  var c2 = null;
  var resetBtn = document.getElementById('econResetZoom');

  function fmt(n) {
    if (typeof n !== 'number' || isNaN(n)) return '—';
    return n.toLocaleString(undefined, { maximumFractionDigits: 0 });
  }

  CompPartsBI.postJson(api, { action: 'widget', widget: 'economic_overview', filters: {} })
    .then(function (p) {
      if (!p.ok) throw new Error(p.error || 'Failed');
      var i = p.labels.length - 1;
      if (i < 0) return;
      document.getElementById('kpiYear').textContent = p.labels[i];
      document.getElementById('kpiRev').textContent = fmt(p.revenue[i]);
      var tc = (p.purchase_cost[i] || 0) + (p.staff_cost[i] || 0) + (p.operating_cost[i] || 0);
      document.getElementById('kpiCost').textContent = fmt(tc);
      document.getElementById('kpiProfit').textContent = fmt(p.profit[i]);
      document.getElementById('kpiMargin').textContent =
        p.margin_pct[i] != null ? p.margin_pct[i].toFixed(1) + '%' : '—';
      CompPartsBI.destroyIfChart(c1);
      c1 = CompPartsBI.mountChart(document.getElementById('chartEconLines'), p);
    })
    .catch(function (e) {
      err.hidden = false;
      err.textContent = e.message || String(e);
    });

  CompPartsBI.postJson(api, { action: 'widget', widget: 'costs_breakdown', filters: {} })
    .then(function (p) {
      if (!p.ok) return;
      CompPartsBI.destroyIfChart(c2);
      c2 = CompPartsBI.mountChart(document.getElementById('chartCostsStack'), p);
    })
    .catch(function () { /* optional second chart */ });

  resetBtn.addEventListener('click', function () {
    [c1, c2].forEach(function (c) {
      if (c && typeof c.resetZoom === 'function') c.resetZoom();
    });
  });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
