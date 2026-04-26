/**
 * Helpers for Chart.js + chartjs-plugin-zoom (loaded after zoom plugin on the page).
 * Plugin auto-registers when chartjs-plugin-zoom.min.js runs (needs Chart + Hammer globals).
 */
(function (w) {
  'use strict';

  /**
   * @param {Record<string, unknown>|undefined} plugins
   * @param {'x'|'y'|'xy'} mode  — Cartesian zoom/pan mode
   */
  function mergeCartesianZoom(plugins, mode) {
    plugins = plugins || {};
    plugins.zoom = Object.assign({}, plugins.zoom, {
      pan: {
        enabled: true,
        mode: mode,
      },
      zoom: {
        wheel: {
          enabled: true,
          speed: 0.065,
        },
        pinch: {
          enabled: true,
        },
        mode: mode,
      },
    });
    return plugins;
  }

  w.CompPartsChart = {
    mergeCartesianZoom: mergeCartesianZoom,
  };
})(window);
