<?php
declare(strict_types=1);

$pageTitle = 'Supplier analytics';
$activeNav = 'suppliers';
require_once __DIR__ . '/includes/header.php';

$api = PUBLIC_URL . '/api/analytics_data.php';
?>

<section class="page-head">
    <div class="container">
        <p class="eyebrow">Supplier network</p>
        <h1>Supplier analytics</h1>
        <p class="lead">
            Concentration, supplier+VUC combinations, and share of purchase spend — all from
            <code>dim_supplier</code> keys on purchase facts.
        </p>
    </div>
</section>

<div class="container section">
    <div id="sErr" class="alert alert-error" hidden></div>
    <p class="chart-hint muted">Mouse wheel — zoom, drag — pan on bar charts.</p>
    <div class="chart-toolbar">
        <button type="button" class="btn btn-ghost btn-sm" id="supResetZoom">Reset chart zoom</button>
    </div>
    <div class="chart-grid-2">
        <div class="chart-panel"><canvas id="s1"></canvas></div>
        <div class="chart-panel"><canvas id="s2"></canvas></div>
        <div class="chart-panel"><canvas id="s3"></canvas></div>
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
  var err = document.getElementById('sErr');
  var charts = [];
  var resetBtn = document.getElementById('supResetZoom');

  function go(w, id) {
    return CompPartsBI.postJson(api, { action: 'widget', widget: w, filters: {} }).then(function (p) {
      if (!p.ok) throw new Error(p.error || w);
      var ch = CompPartsBI.mountChart(document.getElementById(id), p);
      if (ch) charts.push(ch);
    });
  }

  Promise.all([go('supplier_share', 's1'), go('purchase_supplier', 's2'), go('purchase_supplier_vuc', 's3')]).catch(
    function (e) {
      err.hidden = false;
      err.textContent = e.message || String(e);
    }
  );

  resetBtn.addEventListener('click', function () {
    charts.forEach(function (c) {
      if (c && typeof c.resetZoom === 'function') c.resetZoom();
    });
  });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
