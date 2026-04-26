<?php
/**
 * OLAP-style exploration: whitelist query builder + async Chart.js / tables.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'OLAP exploration';
$activeNav = 'analytics';

$opts = analytics_load_filter_options();
$metrics = analytics_metric_definitions();
$dbOk = db_is_available();

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <p class="eyebrow">Exploration</p>
        <h1>OLAP analytics explorer</h1>
        <p class="lead">
            Pick a whitelisted metric and dimension, optional filters, then render a chart, a table, or both.
            All SQL is built server-side from fixed maps — no raw SQL from the browser.
        </p>
        <?php if (!$dbOk): ?>
            <p class="alert alert-warn">
                Database unavailable. Set <code>DB_NAME</code> and credentials in <code>config/config.php</code>
                (under <code>public/config/</code> for this layout). Ensure <code>dim_supplier</code> and
                <code>fact_purchases_daily</code> exist for purchase analytics.
            </p>
        <?php endif; ?>
    </div>
</section>

<div class="container analytics-layout">
    <aside class="widgets-panel" aria-label="Preset analyses">
        <h2>Preset analyses</h2>
        <p class="small">Runs a saved query and fills the explanation panel. Adjust filters first if needed.</p>
        <div class="widget-list">
            <button type="button" class="widget-btn" data-widget="revenue_year">Revenue by year</button>
            <button type="button" class="widget-btn" data-widget="revenue_month">Revenue by month</button>
            <button type="button" class="widget-btn" data-widget="revenue_category">Revenue by category</button>
            <button type="button" class="widget-btn" data-widget="gpu_daily_2025" data-year="2025">GPU daily revenue (2025)</button>
            <button type="button" class="widget-btn" data-widget="revenue_fx">Revenue vs USD/EUR</button>
            <button type="button" class="widget-btn" data-widget="revenue_gold">Revenue vs gold</button>
            <button type="button" class="widget-btn" data-widget="purchase_cost_year">Purchase cost by year</button>
            <button type="button" class="widget-btn" data-widget="purchase_units_year">Purchase units by year</button>
            <button type="button" class="widget-btn" data-widget="purchase_supplier">Purchase cost by supplier</button>
            <button type="button" class="widget-btn" data-widget="purchase_supplier_vuc">Purchase cost by supplier &amp; VUC</button>
            <button type="button" class="widget-btn" data-widget="purchase_vuc_stacked">Purchase cost — VUC stacked by year</button>
            <button type="button" class="widget-btn" data-widget="okres_purchases" data-year="2025">Purchase cost by okres (2025)</button>
            <button type="button" class="widget-btn" data-widget="supplier_share">Supplier share (doughnut)</button>
            <button type="button" class="widget-btn" data-widget="economic_overview">Profit &amp; profitability by year</button>
            <button type="button" class="widget-btn" data-widget="costs_breakdown">Total costs breakdown (stacked)</button>
        </div>
    </aside>

    <div class="analytics-main">
        <form id="analyticsForm" class="analytics-form" novalidate>
            <input type="hidden" id="apiEndpoint" value="<?php echo h(PUBLIC_URL . '/api/analytics_data.php'); ?>">

            <div class="form-grid">
                <label class="field">
                    <span>Metric</span>
                    <select name="metric" id="metric" required>
                        <?php foreach ($metrics as $key => $def): ?>
                            <option value="<?php echo h($key); ?>"><?php echo h($def['label']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="field">
                    <span>Dimension</span>
                    <select name="dimension" id="dimension">
                        <option value="time">Time</option>
                        <option value="category">Product category</option>
                        <option value="brand">Brand</option>
                        <option value="commodity">Commodity</option>
                        <option value="keyword">Keyword</option>
                        <option value="position">Employee position</option>
                        <option value="source">News source</option>
                        <option value="supplier">Supplier</option>
                        <option value="vuc">VUC</option>
                        <option value="okres">Okres</option>
                        <option value="obec">Obec</option>
                        <option value="supplier_vuc">Supplier + VUC</option>
                    </select>
                </label>

                <label class="field" id="timeLevelWrap">
                    <span>Time level</span>
                    <select name="time_level" id="time_level">
                        <option value="year">Year</option>
                        <option value="quarter">Quarter</option>
                        <option value="month">Month</option>
                        <option value="day">Day</option>
                    </select>
                </label>

                <label class="field">
                    <span>Output</span>
                    <select name="output_type" id="output_type">
                        <option value="both" selected>Chart + table</option>
                        <option value="chart">Chart only</option>
                        <option value="table">Table only</option>
                    </select>
                </label>

                <label class="field">
                    <span>Chart type</span>
                    <select name="chart_type" id="chart_type">
                        <option value="auto">Auto (from data shape)</option>
                        <option value="line">Line</option>
                        <option value="bar">Vertical bar</option>
                        <option value="bar_horizontal">Horizontal bar</option>
                        <option value="doughnut">Doughnut</option>
                        <option value="bar_stacked">Stacked bar (multi-series)</option>
                    </select>
                </label>
            </div>

            <fieldset class="filters-fieldset">
                <legend>Filters</legend>
                <div class="form-grid">
                    <label class="field">
                        <span>Supplier</span>
                        <select name="supplier_id" id="supplier_id">
                            <option value="">— any —</option>
                            <?php foreach ($opts['suppliers'] as $s): ?>
                                <option value="<?php echo h((string) $s['supplier_id']); ?>">
                                    <?php echo h((string) $s['supplier_name']); ?>
                                    <?php if (!empty($s['supplier_focus'])): ?>
                                        (<?php echo h((string) $s['supplier_focus']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>VUC</span>
                        <select name="vuc_name" id="vuc_name">
                            <option value="">— any —</option>
                            <?php foreach ($opts['vucs'] as $v): ?>
                                <option value="<?php echo h((string) $v['vuc_name']); ?>"><?php echo h((string) $v['vuc_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Okres</span>
                        <select name="okres_name" id="okres_name">
                            <option value="">— any —</option>
                            <?php foreach ($opts['okreses'] as $o): ?>
                                <option value="<?php echo h((string) $o['okres_name']); ?>"><?php echo h((string) $o['okres_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Obec</span>
                        <select name="obec_name" id="obec_name">
                            <option value="">— any —</option>
                            <?php foreach ($opts['obecs'] as $o): ?>
                                <option value="<?php echo h((string) $o['obec_name']); ?>"><?php echo h((string) $o['obec_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Category</span>
                        <select name="category_key" id="category_key">
                            <option value="">— any —</option>
                            <?php foreach ($opts['categories'] as $c): ?>
                                <option value="<?php echo h((string) $c['category_key']); ?>"><?php echo h((string) $c['category_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Brand</span>
                        <select name="brand_key" id="brand_key">
                            <option value="">— any —</option>
                            <?php foreach ($opts['brands'] as $b): ?>
                                <option value="<?php echo h((string) $b['brand_key']); ?>"><?php echo h((string) $b['brand_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Purchase currency (id)</span>
                        <select name="currency_id" id="currency_id">
                            <option value="">— any —</option>
                            <?php foreach ($opts['currencies'] as $cur): ?>
                                <option value="<?php echo h((string) $cur['currency_key']); ?>"><?php echo h((string) $cur['currency_code']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Commodity</span>
                        <select name="commodity_key" id="commodity_key">
                            <option value="">— any —</option>
                            <?php foreach ($opts['commodities'] as $c): ?>
                                <option value="<?php echo h((string) $c['commodity_key']); ?>"><?php echo h((string) $c['commodity_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Keyword</span>
                        <select name="keyword_key" id="keyword_key">
                            <option value="">— any —</option>
                            <?php foreach ($opts['keywords'] as $k): ?>
                                <option value="<?php echo h((string) $k['keyword_key']); ?>"><?php echo h((string) $k['keyword_text']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>News source</span>
                        <select name="source_key" id="source_key">
                            <option value="">— any —</option>
                            <?php foreach ($opts['sources'] as $s): ?>
                                <option value="<?php echo h((string) $s['source_key']); ?>"><?php echo h((string) $s['source_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Employee position</span>
                        <select name="position_id" id="position_id">
                            <option value="">— any —</option>
                            <?php foreach ($opts['positions'] as $p): ?>
                                <option value="<?php echo h((string) $p['position_id']); ?>">
                                    <?php echo h((string) $p['position_name']); ?>
                                    <?php if (!empty($p['department_name'])): ?>
                                        (<?php echo h((string) $p['department_name']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Year</span>
                        <input type="number" name="year" id="year" placeholder="e.g. 2025" min="1990" max="2100" step="1">
                    </label>
                    <label class="field">
                        <span>Month (1–12)</span>
                        <input type="number" name="month" id="month" min="1" max="12" step="1" placeholder="optional">
                    </label>
                    <label class="field">
                        <span>Date from</span>
                        <input type="date" name="date_from" id="date_from">
                    </label>
                    <label class="field">
                        <span>Date to</span>
                        <input type="date" name="date_to" id="date_to">
                    </label>
                    <label class="field">
                        <span>FX quote currency (key)</span>
                        <select name="quote_currency_key" id="quote_currency_key">
                            <option value="">— auto USD/EUR —</option>
                            <?php foreach ($opts['currencies'] as $cur): ?>
                                <option value="<?php echo h((string) $cur['currency_key']); ?>"><?php echo h((string) $cur['currency_code']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>FX base currency (key)</span>
                        <select name="base_currency_key" id="base_currency_key">
                            <option value="">— auto USD/EUR —</option>
                            <?php foreach ($opts['currencies'] as $cur): ?>
                                <option value="<?php echo h((string) $cur['currency_key']); ?>"><?php echo h((string) $cur['currency_code']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="runBtn">Run analysis</button>
            </div>
        </form>

        <section class="card section explanation-block" id="explanationBlock" hidden>
            <h2>Documentation</h2>
            <ul class="info-list" id="explanationList"></ul>
            <details class="sql-details">
                <summary>SQL outline</summary>
                <pre id="sqlOutline" class="sql-pre"></pre>
            </details>
        </section>

        <section class="section" id="resultsSection" hidden>
            <h2>Results</h2>
            <div id="errorBox" class="alert alert-error" hidden></div>
            <div class="table-responsive" id="tableWrap" hidden>
                <table class="data-table" id="resultTable">
                    <thead><tr id="resultHead"></tr></thead>
                    <tbody id="resultBody"></tbody>
                </table>
            </div>
            <div class="chart-wrap" id="chartWrap" hidden>
                <p class="chart-hint muted">
                    For line and bar charts: mouse wheel zooms, drag pans the axes.
                </p>
                <div class="chart-toolbar">
                    <button type="button" class="btn btn-ghost btn-sm" id="chartResetZoom" hidden>Reset zoom</button>
                </div>
                <canvas id="analyticsChart" height="140" aria-label="Analytics chart"></canvas>
            </div>
        </section>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/hammerjs@2.0.8/hammer.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.2.0/dist/chartjs-plugin-zoom.min.js" crossorigin="anonymous"></script>
<script src="<?php echo h(ASSETS_URL . '/js/chart-interactions.js'); ?>"></script>
<script src="<?php echo h(ASSETS_URL . '/js/app.js'); ?>" defer></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
