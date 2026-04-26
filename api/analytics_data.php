<?php
/**
 * JSON API for analytics (POST JSON). Whitelist-only query building in includes/functions.php.
 * Actions: query | widget | report
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed. Use POST with JSON body.']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: 'null', true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON body']);
    exit;
}

$action = isset($data['action']) && is_string($data['action']) ? $data['action'] : 'query';

/**
 * Normalize optional filter values from client (only known keys).
 *
 * @param array<string, mixed> $src
 * @return array<string, mixed>
 */
function analytics_normalize_filters(array $src): array
{
    $keys = [
        'category_key', 'brand_key', 'commodity_key', 'keyword_key', 'source_key',
        'position_id', 'year', 'month', 'date_from', 'date_to',
        'quote_currency_key', 'base_currency_key',
        'supplier_id', 'vuc_name', 'okres_name', 'obec_name', 'currency_id',
    ];
    $out = [];
    foreach ($keys as $k) {
        if (!array_key_exists($k, $src)) {
            continue;
        }
        $v = $src[$k];
        if ($v === null || $v === '') {
            continue;
        }
        $out[$k] = $v;
    }

    return $out;
}

/** @param array<string, mixed> $result */
function analytics_apply_chart_override(array $result, ?string $chartType): array
{
    if ($chartType === null || $chartType === '') {
        return $result;
    }
    $allowed = ['line', 'bar', 'bar_horizontal', 'doughnut', 'bar_stacked'];
    if (!in_array($chartType, $allowed, true)) {
        return $result;
    }
    if (empty($result['ok'])) {
        return $result;
    }
    $result['chart_type'] = $chartType;

    return $result;
}

try {
    $pdo = db();
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode([
        'ok'    => false,
        'error' => 'Database connection failed. Check config/config.php.',
        'debug' => $e->getMessage(),
    ]);
    exit;
}

// --- Special reports (multi-series / economic) ---
if ($action === 'report') {
    $report = isset($data['report']) && is_string($data['report']) ? $data['report'] : '';
    $filters = isset($data['filters']) && is_array($data['filters']) ? analytics_normalize_filters($data['filters']) : [];
    $year = isset($filters['year']) ? (int) $filters['year'] : null;

    $result = match ($report) {
        'economic_overview' => analytics_report_economic_overview($pdo),
        'purchase_vuc_stacked' => analytics_report_purchase_vuc_stacked_years($pdo, 10),
        'supplier_share' => analytics_report_supplier_purchase_share($pdo, $year > 0 ? $year : null),
        'costs_breakdown' => analytics_report_costs_breakdown_stacked($pdo),
        'okres_purchases_year' => ($year !== null && $year > 0)
            ? analytics_report_okres_purchases_year($pdo, $year)
            : ['ok' => false, 'error' => 'Valid year filter required for okres report'],
        default => ['ok' => false, 'error' => 'Unknown report key'],
    };

    echo json_encode($result);
    exit;
}

// --- Preset widgets (shortcuts) ---
if ($action === 'widget') {
    $widget = isset($data['widget']) && is_string($data['widget']) ? $data['widget'] : '';
    $filters = isset($data['filters']) && is_array($data['filters']) ? analytics_normalize_filters($data['filters']) : [];

    $result = match ($widget) {
        'revenue_year' => analytics_widget_revenue_by_year(),
        'revenue_month' => analytics_widget_revenue_by_month(),
        'revenue_category' => analytics_widget_revenue_by_category(),
        'gpu_daily_2025' => analytics_widget_gpu_daily_2025($pdo),
        'revenue_fx' => analytics_widget_revenue_vs_fx(
            $pdo,
            isset($filters['quote_currency_key']) ? (int) $filters['quote_currency_key'] : null,
            isset($filters['base_currency_key']) ? (int) $filters['base_currency_key'] : null
        ),
        'revenue_gold' => analytics_widget_revenue_vs_gold(
            $pdo,
            isset($filters['commodity_key']) ? (int) $filters['commodity_key'] : null
        ),
        'purchase_cost_year' => analytics_widget_purchase_cost_by_year(),
        'purchase_units_year' => analytics_widget_purchase_units_by_year(),
        'purchase_supplier' => analytics_widget_purchase_cost_by_supplier(),
        'purchase_supplier_vuc' => analytics_widget_purchase_cost_supplier_vuc(),
        'economic_overview' => analytics_report_economic_overview($pdo),
        'purchase_vuc_stacked' => analytics_report_purchase_vuc_stacked_years($pdo, 10),
        'supplier_share' => analytics_report_supplier_purchase_share(
            $pdo,
            isset($filters['year']) ? (int) $filters['year'] : null
        ),
        'okres_purchases' => (isset($filters['year']) && (int) $filters['year'] > 0)
            ? analytics_report_okres_purchases_year($pdo, (int) $filters['year'])
            : analytics_report_okres_purchases_year($pdo, 2025),
        'costs_breakdown' => analytics_report_costs_breakdown_stacked($pdo),
        default => ['ok' => false, 'error' => 'Unknown widget preset'],
    };

    echo json_encode($result);
    exit;
}

// --- Ad-hoc query ---
if ($action !== 'query') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Unknown action']);
    exit;
}

$metric = isset($data['metric']) && is_string($data['metric']) ? $data['metric'] : '';
$dimension = isset($data['dimension']) && is_string($data['dimension']) ? $data['dimension'] : 'time';
$timeLevel = isset($data['time_level']) && is_string($data['time_level']) ? $data['time_level'] : 'year';
$filters = isset($data['filters']) && is_array($data['filters']) ? analytics_normalize_filters($data['filters']) : [];
$chartOverride = isset($data['chart_type']) && is_string($data['chart_type']) ? $data['chart_type'] : null;

// Operating cost fact is only defined at calendar year granularity in the schema.
if ($metric === 'total_operating_cost') {
    $dimension = 'time';
    $timeLevel = 'year';
}

$result = analytics_run_query($metric, $dimension, $timeLevel, $filters);
$result = analytics_apply_chart_override($result, $chartOverride);

echo json_encode($result);
