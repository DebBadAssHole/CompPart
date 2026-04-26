/**
 * OLAP analytics page: fetch() → api/analytics_data.php, table / chart / both (Chart.js).
 */
(function () {
  'use strict';

  const form = document.getElementById('analyticsForm');
  if (!form) return;

  const apiInput = document.getElementById('apiEndpoint');
  const metricEl = document.getElementById('metric');
  const dimensionEl = document.getElementById('dimension');
  const timeLevelEl = document.getElementById('time_level');
  const timeLevelWrap = document.getElementById('timeLevelWrap');
  const outputTypeEl = document.getElementById('output_type');
  const chartTypeEl = document.getElementById('chart_type');
  const runBtn = document.getElementById('runBtn');

  const explanationBlock = document.getElementById('explanationBlock');
  const explanationList = document.getElementById('explanationList');
  const sqlOutline = document.getElementById('sqlOutline');
  const resultsSection = document.getElementById('resultsSection');
  const errorBox = document.getElementById('errorBox');
  const tableWrap = document.getElementById('tableWrap');
  const chartWrap = document.getElementById('chartWrap');
  const resultHead = document.getElementById('resultHead');
  const resultBody = document.getElementById('resultBody');
  const canvas = document.getElementById('analyticsChart');
  const chartResetZoomBtn = document.getElementById('chartResetZoom');

  /** @type {import('chart.js').Chart | null} */
  let chartInstance = null;

  function pluginsWithCartesianZoom(plugins) {
    if (window.CompPartsChart && typeof window.CompPartsChart.mergeCartesianZoom === 'function') {
      return window.CompPartsChart.mergeCartesianZoom(plugins, 'xy');
    }
    return plugins;
  }

  function syncChartZoomButton() {
    if (!chartResetZoomBtn) return;
    chartResetZoomBtn.hidden = !(chartInstance && typeof chartInstance.resetZoom === 'function');
  }

  const METRICS_EXCHANGE = ['exchange_rate'];
  const METRICS_OPERATING = ['total_operating_cost'];
  const METRICS_PURCHASE = [
    'total_purchase_cost',
    'units_purchased',
    'avg_purchase_price',
    'purchase_orders_count',
  ];
  const DIMENSIONS_PURCHASE_ONLY = ['supplier', 'vuc', 'okres', 'obec', 'supplier_vuc'];

  function toggleTimeLevelVisibility() {
    const isTime = dimensionEl.value === 'time';
    timeLevelWrap.hidden = !isTime;
  }

  function filterDimensionOptionsForMetric() {
    const m = metricEl.value;
    const isPurchase = METRICS_PURCHASE.includes(m);
    Array.from(dimensionEl.options).forEach(function (opt) {
      const v = opt.value;
      if (DIMENSIONS_PURCHASE_ONLY.includes(v)) {
        opt.hidden = !isPurchase;
      }
    });
    if (!isPurchase && DIMENSIONS_PURCHASE_ONLY.includes(dimensionEl.value)) {
      dimensionEl.value = 'time';
    }
    if (isPurchase && ['commodity', 'keyword', 'position', 'source'].includes(dimensionEl.value)) {
      dimensionEl.value = 'time';
    }
  }

  function applyMetricUiRules() {
    const m = metricEl.value;
    dimensionEl.disabled = false;
    timeLevelEl.disabled = false;

    if (METRICS_OPERATING.includes(m)) {
      dimensionEl.value = 'time';
      timeLevelEl.value = 'year';
      dimensionEl.disabled = true;
    } else if (METRICS_EXCHANGE.includes(m)) {
      dimensionEl.value = 'time';
      dimensionEl.disabled = true;
    }

    filterDimensionOptionsForMetric();
    toggleTimeLevelVisibility();
  }

  metricEl.addEventListener('change', applyMetricUiRules);
  dimensionEl.addEventListener('change', toggleTimeLevelVisibility);
  applyMetricUiRules();

  function collectFilters() {
    const ids = [
      'category_key',
      'brand_key',
      'commodity_key',
      'keyword_key',
      'source_key',
      'position_id',
      'year',
      'month',
      'date_from',
      'date_to',
      'quote_currency_key',
      'base_currency_key',
      'supplier_id',
      'vuc_name',
      'okres_name',
      'obec_name',
      'currency_id',
    ];
    const filters = {};
    ids.forEach(function (id) {
      const el = document.getElementById(id);
      if (!el) return;
      const v = el.value;
      if (v !== '' && v != null) {
        filters[id] = id === 'year' || id === 'month' || id === 'supplier_id' || id === 'currency_id'
          ? parseInt(v, 10)
          : v;
      }
    });
    return filters;
  }

  function showError(msg) {
    errorBox.textContent = msg;
    errorBox.hidden = false;
  }

  function clearError() {
    errorBox.hidden = true;
    errorBox.textContent = '';
  }

  function fillExplanation(payload, outputType) {
    explanationBlock.hidden = false;
    explanationList.innerHTML = '';

    const items = [
      ['Selected metric', payload.metric_label || payload.metric_key || '—'],
      ['Dimension', payload.dimension || '—'],
      ['Level / grouping', payload.level || '—'],
      ['Aggregation', payload.aggregation || '—'],
      [
        'Output',
        outputType === 'both'
          ? 'Chart + table'
          : outputType === 'chart'
            ? 'Chart.js (' + (payload.chart_type || 'bar') + ')'
            : 'HTML table',
      ],
      [
        'What this shows',
        payload.multi
          ? 'Multiple series (e.g. revenue vs external factor or stacked costs).'
          : 'Single aggregated measure per bucket from the analytical schema (whitelist SQL).',
      ],
    ];

    items.forEach(function (kv) {
      const li = document.createElement('li');
      li.innerHTML = '<strong>' + escapeHtml(kv[0]) + ':</strong> ' + escapeHtml(String(kv[1]));
      explanationList.appendChild(li);
    });

    sqlOutline.textContent = payload.sql_outline || '—';
  }

  function escapeHtml(s) {
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
  }

  function formatNumber(x) {
    if (typeof x !== 'number') return String(x);
    if (Math.abs(x) >= 1e6) return x.toLocaleString(undefined, { maximumFractionDigits: 2 });
    if (Math.abs(x) < 0.01 && x !== 0) return x.toExponential(2);
    return x.toLocaleString(undefined, { maximumFractionDigits: 2 });
  }

  function renderTable(payload) {
    resultHead.innerHTML = '';
    resultBody.innerHTML = '';

    if (payload.economic && Array.isArray(payload.labels) && Array.isArray(payload.revenue)) {
      const trh = document.createElement('tr');
      ['Year', 'Revenue', 'Purchase cost', 'Staff', 'Operating', 'Profit', 'Margin %'].forEach(function (h) {
        const th = document.createElement('th');
        th.textContent = h;
        trh.appendChild(th);
      });
      resultHead.appendChild(trh);
      const n = payload.labels.length;
      for (let i = 0; i < n; i++) {
        const tr = document.createElement('tr');
        [
          payload.labels[i],
          payload.revenue[i],
          payload.purchase_cost[i],
          payload.staff_cost[i],
          payload.operating_cost[i],
          payload.profit[i],
          payload.margin_pct[i],
        ].forEach(function (val) {
          const td = document.createElement('td');
          td.textContent = val == null ? '—' : formatNumber(val);
          tr.appendChild(td);
        });
        resultBody.appendChild(tr);
      }
      tableWrap.hidden = false;
      return;
    }

    if (payload.multi && Array.isArray(payload.datasets)) {
      const trh = document.createElement('tr');
      ['Period / label', payload.datasets[0].label || 'A', payload.datasets[1].label || 'B'].forEach(function (h) {
        const th = document.createElement('th');
        th.textContent = h;
        trh.appendChild(th);
      });
      resultHead.appendChild(trh);

      const n = payload.labels.length;
      for (let i = 0; i < n; i++) {
        const tr = document.createElement('tr');
        const t0 = document.createElement('td');
        t0.textContent = payload.labels[i];
        tr.appendChild(t0);
        payload.datasets.forEach(function (ds) {
          const td = document.createElement('td');
          const val = ds.data[i];
          td.textContent = val == null ? '—' : formatNumber(val);
          tr.appendChild(td);
        });
        resultBody.appendChild(tr);
      }
    } else if (payload.multi && payload.stacked && Array.isArray(payload.datasets)) {
      const trh = document.createElement('tr');
      const th0 = document.createElement('th');
      th0.textContent = 'Label';
      trh.appendChild(th0);
      payload.datasets.forEach(function (ds) {
        const th = document.createElement('th');
        th.textContent = ds.label || 'Series';
        trh.appendChild(th);
      });
      resultHead.appendChild(trh);
      const n = payload.labels.length;
      for (let i = 0; i < n; i++) {
        const tr = document.createElement('tr');
        const t0 = document.createElement('td');
        t0.textContent = payload.labels[i];
        tr.appendChild(t0);
        payload.datasets.forEach(function (ds) {
          const td = document.createElement('td');
          const val = ds.data[i];
          td.textContent = val == null ? '—' : formatNumber(val);
          tr.appendChild(td);
        });
        resultBody.appendChild(tr);
      }
    } else {
      const trh = document.createElement('tr');
      ['Label', 'Value'].forEach(function (h) {
        const th = document.createElement('th');
        th.textContent = h;
        trh.appendChild(th);
      });
      resultHead.appendChild(trh);

      payload.labels.forEach(function (lab, i) {
        const tr = document.createElement('tr');
        const t1 = document.createElement('td');
        t1.textContent = lab;
        const t2 = document.createElement('td');
        const v = payload.values[i];
        t2.textContent = v == null ? '—' : formatNumber(v);
        tr.appendChild(t1);
        tr.appendChild(t2);
        resultBody.appendChild(tr);
      });
    }

    tableWrap.hidden = false;
  }

  function destroyChart() {
    if (chartInstance) {
      chartInstance.destroy();
      chartInstance = null;
    }
  }

  function chartColors(n, alpha) {
    const base = [
      [107, 140, 255],
      [220, 120, 60],
      [52, 211, 153],
      [167, 139, 250],
      [251, 191, 36],
      [248, 113, 113],
    ];
    const out = [];
    for (let i = 0; i < n; i++) {
      const c = base[i % base.length];
      out.push('rgba(' + c[0] + ',' + c[1] + ',' + c[2] + ',' + alpha + ')');
    }
    return out;
  }

  function renderChart(payload) {
    chartWrap.hidden = false;
    destroyChart();
    if (chartResetZoomBtn) chartResetZoomBtn.hidden = true;
    const ctx = canvas.getContext('2d');
    const typeHint = payload.chart_type || 'bar';
    const stacked = Boolean(payload.stacked);

    if (payload.multi && Array.isArray(payload.datasets)) {
      const isLine = typeHint === 'line';
      const isDoughnut = typeHint === 'doughnut';

      if (isDoughnut && (!payload.datasets || payload.datasets.length === 0) && payload.values) {
        chartInstance = new Chart(ctx, {
          type: 'doughnut',
          data: {
            labels: payload.labels,
            datasets: [
              {
                data: payload.values,
                backgroundColor: chartColors(payload.labels.length, 0.75),
                borderColor: 'rgba(0,0,0,0.92)',
                borderWidth: 2,
              },
            ],
          },
          options: {
            responsive: true,
            plugins: {
              legend: { position: 'right', labels: { color: '#a3a3a3' } },
              title: {
                display: true,
                text: payload.metric_label || '',
                color: '#f5f5f5',
                font: { size: 15, weight: '600' },
              },
            },
          },
        });
        syncChartZoomButton();
        return;
      }

      chartInstance = new Chart(ctx, {
        type: isLine ? 'line' : 'bar',
        data: {
          labels: payload.labels,
          datasets: payload.datasets.map(function (ds, idx) {
            const lineColors = ['rgb(107, 140, 255)', 'rgb(52, 211, 153)', 'rgb(251, 191, 36)'];
            const border =
              ds.borderColor ||
              (isLine ? lineColors[idx % lineColors.length] : undefined);
            const bg =
              ds.backgroundColor ||
              (stacked
                ? ds.backgroundColor
                : isLine
                  ? 'transparent'
                  : 'rgba(107, 140, 255, 0.55)');
            return {
              label: ds.label,
              data: ds.data,
              yAxisID: ds.yAxisID || 'y',
              borderColor: border,
              backgroundColor: bg || chartColors(payload.datasets.length, 0.65)[idx],
              tension: isLine ? 0.25 : 0,
              fill: false,
              stack: stacked ? 's' : undefined,
            };
          }),
        },
        options: {
          responsive: true,
          interaction: { mode: 'index', intersect: false },
          scales: isLine
            ? {
                y: {
                  type: 'linear',
                  position: 'left',
                  ticks: { color: '#a3a3a3' },
                  grid: { color: 'rgba(255,255,255,0.08)' },
                  title: { display: true, text: 'Amount', color: '#a3a3a3' },
                },
                y1: {
                  type: 'linear',
                  position: 'right',
                  grid: { drawOnChartArea: false },
                  ticks: { color: '#a3a3a3' },
                  title: { display: true, text: '%', color: '#a3a3a3' },
                },
                x: { ticks: { color: '#a3a3a3' }, grid: { color: 'rgba(255,255,255,0.06)' } },
              }
            : {
                x: {
                  stacked: stacked,
                  ticks: { color: '#a3a3a3' },
                  grid: { color: 'rgba(255,255,255,0.06)' },
                },
                y: {
                  stacked: stacked,
                  beginAtZero: true,
                  ticks: { color: '#a3a3a3' },
                  grid: { color: 'rgba(255,255,255,0.08)' },
                },
              },
          plugins: pluginsWithCartesianZoom({
            legend: { labels: { color: '#a3a3a3' } },
            title: {
              display: true,
              text: payload.metric_label || '',
              color: '#f5f5f5',
              font: { size: 15, weight: '600' },
            },
          }),
        },
      });
      syncChartZoomButton();
      return;
    }

    const horizontal = typeHint === 'bar_horizontal';
    const baseType = typeHint === 'line' ? 'line' : 'bar';

    chartInstance = new Chart(ctx, {
      type: baseType,
      data: {
        labels: payload.labels,
        datasets: [
          {
            label: payload.metric_label || 'Value',
            data: payload.values,
            borderColor: 'rgb(107, 140, 255)',
            backgroundColor: baseType === 'bar' ? 'rgba(107, 140, 255, 0.55)' : 'rgba(107, 140, 255, 0.25)',
            tension: 0.25,
            fill: baseType === 'line',
          },
        ],
      },
      options: {
        indexAxis: horizontal ? 'y' : 'x',
        responsive: true,
        scales: {
          x: {
            beginAtZero: horizontal,
            ticks: { color: '#a3a3a3' },
            grid: { color: 'rgba(255,255,255,0.06)' },
          },
          y: {
            beginAtZero: !horizontal,
            ticks: { color: '#a3a3a3' },
            grid: { color: 'rgba(255,255,255,0.08)' },
          },
        },
        plugins: pluginsWithCartesianZoom({
          legend: { display: horizontal, labels: { color: '#a3a3a3' } },
          title: {
            display: true,
            text: payload.metric_label || '',
            color: '#f5f5f5',
            font: { size: 15, weight: '600' },
          },
        }),
      },
    });
    syncChartZoomButton();
  }

  async function postJson(body) {
    const url = apiInput.value;
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body),
    });
    const text = await res.text();
    let data;
    try {
      data = JSON.parse(text);
    } catch {
      throw new Error('Invalid JSON from server: ' + text.slice(0, 200));
    }
    return data;
  }

  async function runRequest(body) {
    clearError();
    resultsSection.hidden = false;
    runBtn.disabled = true;

    try {
      const payload = await postJson(body);
      if (!payload.ok) {
        showError(payload.error || 'Request failed');
        if (payload.debug) {
          showError((errorBox.textContent || '') + ' — ' + payload.debug);
        }
        tableWrap.hidden = true;
        chartWrap.hidden = true;
        if (chartResetZoomBtn) chartResetZoomBtn.hidden = true;
        return;
      }

      const out = outputTypeEl.value;
      fillExplanation(payload, out);

      if (out === 'table') {
        chartWrap.hidden = true;
        if (chartResetZoomBtn) chartResetZoomBtn.hidden = true;
        renderTable(payload);
      } else if (out === 'chart') {
        tableWrap.hidden = true;
        renderChart(payload);
      } else {
        renderTable(payload);
        renderChart(payload);
      }
    } catch (e) {
      showError(e.message || String(e));
      tableWrap.hidden = true;
      chartWrap.hidden = true;
      if (chartResetZoomBtn) chartResetZoomBtn.hidden = true;
    } finally {
      runBtn.disabled = false;
    }
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const ct = chartTypeEl && chartTypeEl.value !== 'auto' ? chartTypeEl.value : null;
    const body = {
      action: 'query',
      metric: metricEl.value,
      dimension: dimensionEl.value,
      time_level: timeLevelEl.value,
      filters: collectFilters(),
      chart_type: ct,
    };
    runRequest(body);
  });

  if (chartResetZoomBtn) {
    chartResetZoomBtn.addEventListener('click', function () {
      if (chartInstance && typeof chartInstance.resetZoom === 'function') {
        chartInstance.resetZoom();
      }
    });
  }

  document.querySelectorAll('.widget-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const widget = btn.getAttribute('data-widget');
      if (!widget) return;

      const dm = btn.getAttribute('data-metric');
      const dd = btn.getAttribute('data-dimension');
      const dt = btn.getAttribute('data-time-level');
      const dy = btn.getAttribute('data-year');
      if (dm) metricEl.value = dm;
      if (dd) dimensionEl.value = dd;
      if (dt) timeLevelEl.value = dt;
      if (dy) {
        const yEl = document.getElementById('year');
        if (yEl) yEl.value = dy;
      }

      applyMetricUiRules();
      toggleTimeLevelVisibility();

      runRequest({ action: 'widget', widget: widget, filters: collectFilters() });
    });
  });
})();

