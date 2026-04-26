/**
 * Dashboard pages: shared Chart.js mounting (uses global Chart from CDN).
 */
(function (w) {
  'use strict';

  /**
   * @param {string} url
   * @param {object} body
   */
  function postJson(url, body) {
    return fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body),
    }).then(function (r) {
      return r.text().then(function (t) {
        try {
          return JSON.parse(t);
        } catch {
          throw new Error(t.slice(0, 200));
        }
      });
    });
  }

  function destroyIfChart(inst) {
    if (inst && typeof inst.destroy === 'function') {
      inst.destroy();
    }
  }

  /** Pan + wheel zoom when chartjs-plugin-zoom + chart-interactions.js are on the page. */
  function mergeCartesianZoomPlugins(plugins) {
    if (w.CompPartsChart && typeof w.CompPartsChart.mergeCartesianZoom === 'function') {
      return w.CompPartsChart.mergeCartesianZoom(plugins, 'xy');
    }
    return plugins || {};
  }

  /**
   * @param {HTMLCanvasElement} canvas
   * @param {object} payload
   * @returns {import('chart.js').Chart|null}
   */
  function mountChart(canvas, payload) {
    if (!payload || !payload.ok || typeof Chart === 'undefined') {
      return null;
    }
    const ctx = canvas.getContext('2d');
    const typeHint = payload.chart_type || 'bar';
    const stacked = Boolean(payload.stacked);

    if (payload.multi && Array.isArray(payload.datasets)) {
      if (typeHint === 'doughnut' && payload.values && (!payload.datasets || !payload.datasets.length)) {
        const n = payload.labels.length;
        const colors = [];
        for (let i = 0; i < n; i++) {
          colors.push('hsla(' + ((i * 47) % 360) + ', 65%, 58%, 0.85)');
        }
        return new Chart(ctx, {
          type: 'doughnut',
          data: {
            labels: payload.labels,
            datasets: [{ data: payload.values, backgroundColor: colors, borderWidth: 2, borderColor: '#0a0a0a' }],
          },
          options: {
            responsive: true,
            plugins: {
              legend: { position: 'right', labels: { color: '#a3a3a3' } },
              title: {
                display: true,
                text: payload.metric_label || '',
                color: '#f5f5f5',
                font: { size: 14, weight: '600' },
              },
            },
          },
        });
      }

      const isLine = typeHint === 'line';
      return new Chart(ctx, {
        type: isLine ? 'line' : 'bar',
        data: {
          labels: payload.labels,
          datasets: payload.datasets.map(function (ds, idx) {
            const cols = ['rgb(107, 140, 255)', 'rgb(52, 211, 153)', 'rgb(251, 191, 36)', 'rgb(248, 113, 113)'];
            return {
              label: ds.label,
              data: ds.data,
              yAxisID: ds.yAxisID || 'y',
              borderColor: ds.borderColor || cols[idx % cols.length],
              backgroundColor: ds.backgroundColor || (isLine ? 'transparent' : cols[idx % cols.length].replace('rgb', 'rgba').replace(')', ',0.55)')),
              tension: isLine ? 0.25 : 0,
              fill: false,
              stack: stacked ? 'stack1' : undefined,
            };
          }),
        },
        options: {
          responsive: true,
          interaction: { mode: 'index', intersect: false },
          scales: isLine
            ? {
                y: {
                  position: 'left',
                  ticks: { color: '#a3a3a3' },
                  grid: { color: 'rgba(255,255,255,0.08)' },
                  title: { display: true, text: 'Amount', color: '#a3a3a3' },
                },
                y1: {
                  position: 'right',
                  grid: { drawOnChartArea: false },
                  ticks: { color: '#a3a3a3' },
                  title: { display: true, text: '%', color: '#a3a3a3' },
                },
                x: { ticks: { color: '#a3a3a3' }, grid: { color: 'rgba(255,255,255,0.06)' } },
              }
            : {
                x: { stacked: stacked, ticks: { color: '#a3a3a3' } },
                y: { stacked: stacked, beginAtZero: true, ticks: { color: '#a3a3a3' } },
              },
          plugins: mergeCartesianZoomPlugins({
            legend: { labels: { color: '#a3a3a3' } },
            title: {
              display: true,
              text: payload.metric_label || '',
              color: '#f5f5f5',
              font: { size: 14, weight: '600' },
            },
          }),
        },
      });
    }

    const horizontal = typeHint === 'bar_horizontal';
    const baseType = typeHint === 'line' ? 'line' : 'bar';
    return new Chart(ctx, {
      type: baseType,
      data: {
        labels: payload.labels,
        datasets: [
          {
            label: payload.metric_label || 'Value',
            data: payload.values,
            borderColor: 'rgb(107, 140, 255)',
            backgroundColor: baseType === 'bar' ? 'rgba(107, 140, 255, 0.55)' : 'rgba(107, 140, 255, 0.2)',
            tension: 0.25,
            fill: baseType === 'line',
          },
        ],
      },
      options: {
        indexAxis: horizontal ? 'y' : 'x',
        responsive: true,
        scales: {
          x: { beginAtZero: horizontal, ticks: { color: '#a3a3a3' } },
          y: { beginAtZero: !horizontal, ticks: { color: '#a3a3a3' } },
        },
        plugins: mergeCartesianZoomPlugins({
          title: {
            display: true,
            text: payload.metric_label || '',
            color: '#f5f5f5',
            font: { size: 14, weight: '600' },
          },
          legend: { display: horizontal, labels: { color: '#a3a3a3' } },
        }),
      },
    });
  }

  w.CompPartsBI = {
    postJson: postJson,
    mountChart: mountChart,
    destroyIfChart: destroyIfChart,
  };
})(window);
