<?php
/**
 * Shared helpers: escaping, metric/dimension whitelists, analytics query builder.
 * SQL fragments below are built only from whitelisted maps — never from raw user input.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * HTML escape for output.
 */
function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Whitelist of metrics → SQL aggregate expression on alias `f` (fact table) and allowed fact families.
 *
 * SQL logic (sales family, alias f = fact_sales_daily):
 * - total_revenue: SUM(net_sales_amount)
 * - gross_revenue: SUM(gross_sales_amount)
 * - discount_amount: SUM(discount_amount)
 * - orders_count: SUM(orders_count)
 * - units_sold: SUM(units_sold)
 * - avg_unit_price: SUM(net_sales_amount) / NULLIF(SUM(units_sold), 0)
 * - avg_discount_percent: AVG(avg_discount_percent)
 *
 * Other fact tables use expressions on their own alias `f`.
 */
function analytics_metric_definitions(): array
{
    return [
        'total_revenue' => [
            'label'    => 'Total revenue (net)',
            'fact'     => 'sales',
            'sql_expr' => 'SUM(f.net_sales_amount)',
            'agg_desc' => 'SUM of net_sales_amount per group',
        ],
        'gross_revenue' => [
            'label'    => 'Gross revenue',
            'fact'     => 'sales',
            'sql_expr' => 'SUM(f.gross_sales_amount)',
            'agg_desc' => 'SUM of gross_sales_amount per group',
        ],
        'discount_amount' => [
            'label'    => 'Discount amount',
            'fact'     => 'sales',
            'sql_expr' => 'SUM(f.discount_amount)',
            'agg_desc' => 'SUM of discount_amount per group',
        ],
        'orders_count' => [
            'label'    => 'Orders count',
            'fact'     => 'sales',
            'sql_expr' => 'SUM(f.orders_count)',
            'agg_desc' => 'SUM of orders_count per group',
        ],
        'units_sold' => [
            'label'    => 'Units sold',
            'fact'     => 'sales',
            'sql_expr' => 'SUM(f.units_sold)',
            'agg_desc' => 'SUM of units_sold per group',
        ],
        'avg_unit_price' => [
            'label'    => 'Average unit price (weighted)',
            'fact'     => 'sales',
            // Weighted by units across the group
            'sql_expr' => 'CASE WHEN SUM(f.units_sold) > 0 THEN SUM(f.net_sales_amount) / SUM(f.units_sold) ELSE NULL END',
            'agg_desc'   => 'SUM(net_sales_amount) / SUM(units_sold) per group',
        ],
        'avg_discount_percent' => [
            'label'    => 'Average discount percent',
            'fact'     => 'sales',
            'sql_expr' => 'AVG(f.avg_discount_percent)',
            'agg_desc' => 'AVG of avg_discount_percent per group',
        ],
        'exchange_rate' => [
            'label'    => 'Exchange rate (average)',
            'fact'     => 'exchange',
            'sql_expr' => 'AVG(f.exchange_rate)',
            'agg_desc' => 'AVG of exchange_rate per group',
        ],
        'commodity_price' => [
            'label'    => 'Commodity price (average)',
            'fact'     => 'commodity',
            'sql_expr' => 'AVG(f.price_value)',
            'agg_desc' => 'AVG of price_value per group',
        ],
        'keyword_count' => [
            'label'    => 'Keyword count (sum)',
            'fact'     => 'news',
            'sql_expr' => 'SUM(f.keyword_count)',
            'agg_desc' => 'SUM of keyword_count per group',
        ],
        'annual_total_staff_cost' => [
            'label'    => 'Annual total staff cost',
            'fact'     => 'employee',
            'sql_expr' => 'SUM(f.annual_total_staff_cost)',
            'agg_desc' => 'SUM of annual_total_staff_cost per group',
        ],
        'total_operating_cost' => [
            'label'    => 'Total operating cost',
            'fact'     => 'operating',
            'sql_expr' => 'SUM(f.total_operating_cost)',
            'agg_desc' => 'SUM of total_operating_cost per group',
        ],
        // --- Purchases (fact_purchases_daily + dim_supplier) ---
        'total_purchase_cost' => [
            'label'    => 'Total purchase cost (gross)',
            'fact'     => 'purchases',
            'sql_expr' => 'SUM(f.gross_purchase_amount)',
            'agg_desc' => 'SUM of gross_purchase_amount per group',
        ],
        'units_purchased' => [
            'label'    => 'Units purchased',
            'fact'     => 'purchases',
            'sql_expr' => 'SUM(f.units_purchased)',
            'agg_desc' => 'SUM of units_purchased per group',
        ],
        'avg_purchase_price' => [
            'label'    => 'Average purchase price (weighted)',
            'fact'     => 'purchases',
            'sql_expr' => 'CASE WHEN SUM(f.units_purchased) > 0 THEN SUM(f.gross_purchase_amount) / SUM(f.units_purchased) ELSE NULL END',
            'agg_desc' => 'SUM(gross_purchase_amount) / SUM(units_purchased) per group',
        ],
        'purchase_orders_count' => [
            'label'    => 'Purchase orders count',
            'fact'     => 'purchases',
            'sql_expr' => 'SUM(f.purchase_orders_count)',
            'agg_desc' => 'SUM of purchase_orders_count per group',
        ],
    ];
}

/**
 * Allowed dimension keys (single grouping dimension per request).
 */
function analytics_dimensions(): array
{
    return [
        'time', 'category', 'brand', 'commodity', 'keyword', 'position', 'source',
        'supplier', 'vuc', 'okres', 'obec', 'supplier_vuc',
    ];
}

/**
 * Time levels for dimension "time".
 */
function analytics_time_levels(): array
{
    return ['year', 'quarter', 'month', 'day'];
}

/**
 * Validate metric key.
 */
function analytics_valid_metric(string $m): bool
{
    return array_key_exists($m, analytics_metric_definitions());
}

/**
 * Refined: non-time dimensions per fact.
 */
function analytics_non_time_dimension_allowed(string $fact, string $dimension): bool
{
    if ($dimension === 'time') {
        return true;
    }

    return match ($fact) {
        'sales'     => in_array($dimension, ['category', 'brand'], true),
        'exchange'  => false, // exchange: only time + optional currency filters (no category group in v1)
        'commodity' => $dimension === 'commodity',
        'news'      => in_array($dimension, ['keyword', 'source'], true),
        'employee'  => $dimension === 'position',
        'operating' => false,
        'purchases' => in_array(
            $dimension,
            ['category', 'brand', 'supplier', 'vuc', 'okres', 'obec', 'supplier_vuc'],
            true
        ),
        default     => false,
    };
}

/**
 * For exchange_rate metric, only time dimension is supported for grouping (plus filters).
 */
function analytics_resolve_fact(string $metric): ?string
{
    $defs = analytics_metric_definitions();
    return $defs[$metric]['fact'] ?? null;
}

/**
 * Build main analytics query. Returns [ 'ok' => true, 'sql' => comment, 'rows' => [...], ... ] or [ 'ok' => false, 'error' => ... ].
 *
 * @param array<string, mixed> $filters
 * @return array<string, mixed>
 */
function analytics_run_query(
    string $metric,
    string $dimension,
    string $timeLevel,
    array $filters
): array {
    $defs = analytics_metric_definitions();
    if (!analytics_valid_metric($metric)) {
        return ['ok' => false, 'error' => 'Invalid metric'];
    }

    $fact = analytics_resolve_fact($metric);
    if ($fact === null) {
        return ['ok' => false, 'error' => 'Unknown fact for metric'];
    }

    if (!in_array($dimension, analytics_dimensions(), true)) {
        return ['ok' => false, 'error' => 'Invalid dimension'];
    }

    if ($dimension === 'time') {
        if (!in_array($timeLevel, analytics_time_levels(), true)) {
            return ['ok' => false, 'error' => 'Invalid time level'];
        }
        if (in_array($fact, ['employee', 'operating'], true) && $timeLevel !== 'year') {
            return ['ok' => false, 'error' => 'This metric only supports time level: year'];
        }
    } else {
        if (!analytics_non_time_dimension_allowed($fact, $dimension)) {
            return ['ok' => false, 'error' => 'This dimension is not available for the selected metric'];
        }
    }

    $expr = $defs[$metric]['sql_expr'];
    $params = [];
    $where = ['1=1'];

    try {
        $pdo = db();
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Database connection failed'];
    }

    // Optional filters (prepared) — applied per fact family
    $categoryKey = isset($filters['category_key']) && $filters['category_key'] !== '' ? (int) $filters['category_key'] : null;
    $brandKey    = isset($filters['brand_key']) && $filters['brand_key'] !== '' ? (int) $filters['brand_key'] : null;
    $commodityKey = isset($filters['commodity_key']) && $filters['commodity_key'] !== '' ? (int) $filters['commodity_key'] : null;
    $keywordKey  = isset($filters['keyword_key']) && $filters['keyword_key'] !== '' ? (int) $filters['keyword_key'] : null;
    $sourceKey   = isset($filters['source_key']) && $filters['source_key'] !== '' ? (int) $filters['source_key'] : null;
    $year        = isset($filters['year']) && $filters['year'] !== '' ? (int) $filters['year'] : null;
    $dateFrom    = isset($filters['date_from']) && $filters['date_from'] !== '' ? (string) $filters['date_from'] : null;
    $dateTo      = isset($filters['date_to']) && $filters['date_to'] !== '' ? (string) $filters['date_to'] : null;
    $quoteCur    = isset($filters['quote_currency_key']) && $filters['quote_currency_key'] !== '' ? (int) $filters['quote_currency_key'] : null;
    $baseCur     = isset($filters['base_currency_key']) && $filters['base_currency_key'] !== '' ? (int) $filters['base_currency_key'] : null;

    $supplierId = isset($filters['supplier_id']) && $filters['supplier_id'] !== '' ? (int) $filters['supplier_id'] : null;
    $vucName    = isset($filters['vuc_name']) && $filters['vuc_name'] !== '' ? (string) $filters['vuc_name'] : null;
    $okresName  = isset($filters['okres_name']) && $filters['okres_name'] !== '' ? (string) $filters['okres_name'] : null;
    $obecName   = isset($filters['obec_name']) && $filters['obec_name'] !== '' ? (string) $filters['obec_name'] : null;
    $monthNum   = isset($filters['month']) && $filters['month'] !== '' ? (int) $filters['month'] : null;
    if ($monthNum !== null && ($monthNum < 1 || $monthNum > 12)) {
        $monthNum = null;
    }
    $purchaseCurrencyId = isset($filters['currency_id']) && $filters['currency_id'] !== '' ? (int) $filters['currency_id'] : null;

    // ---------- SALES ----------
    if ($fact === 'sales') {
        $selectLabel = '';
        $groupBy = '';
        $orderBy = '';

        if ($dimension === 'time') {
            switch ($timeLevel) {
                case 'year':
                    $selectLabel = 'CAST(dt.year AS CHAR) AS label_text, dt.year AS label_sort';
                    $groupBy = 'dt.year';
                    $orderBy = 'dt.year';
                    break;
                case 'quarter':
                    $selectLabel = "CONCAT(dt.year, '-Q', dt.quarter) AS label_text, (dt.year * 10 + dt.quarter) AS label_sort";
                    $groupBy = 'dt.year, dt.quarter';
                    $orderBy = 'dt.year, dt.quarter';
                    break;
                case 'month':
                    $selectLabel = "CONCAT(dt.year, '-', LPAD(dt.month, 2, '0')) AS label_text, (dt.year * 100 + dt.month) AS label_sort";
                    $groupBy = 'dt.year, dt.month';
                    $orderBy = 'dt.year, dt.month';
                    break;
                case 'day':
                    $selectLabel = 'DATE_FORMAT(dt.full_date, \'%Y-%m-%d\') AS label_text, dt.full_date AS label_sort';
                    $groupBy = 'dt.full_date';
                    $orderBy = 'dt.full_date';
                    break;
            }
        } elseif ($dimension === 'category') {
            $selectLabel = 'cat.category_name AS label_text, cat.category_key AS label_sort';
            $groupBy = 'cat.category_key, cat.category_name';
            $orderBy = 'cat.category_name';
        } else { // brand
            $selectLabel = 'br.brand_name AS label_text, br.brand_key AS label_sort';
            $groupBy = 'br.brand_key, br.brand_name';
            $orderBy = 'br.brand_name';
        }

        $sql = "SELECT {$selectLabel}, {$expr} AS metric_value
                FROM fact_sales_daily f
                INNER JOIN dim_time dt ON f.time_id = dt.time_id
                LEFT JOIN dim_category cat ON f.category_id = cat.category_key
                LEFT JOIN dim_brand br ON f.brand_id = br.brand_key";

        if ($categoryKey !== null) {
            $where[] = 'f.category_id = ?';
            $params[] = $categoryKey;
        }
        if ($brandKey !== null) {
            $where[] = 'f.brand_id = ?';
            $params[] = $brandKey;
        }
        if ($year !== null) {
            $where[] = 'dt.year = ?';
            $params[] = $year;
        }
        if ($dateFrom !== null) {
            $where[] = 'dt.full_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== null) {
            $where[] = 'dt.full_date <= ?';
            $params[] = $dateTo;
        }

        $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= " GROUP BY {$groupBy} ORDER BY {$orderBy}";

        $levelPack = $dimension === 'time' ? $timeLevel : $dimension;
        return analytics_execute_and_pack($pdo, $sql, $params, $metric, $dimension, $levelPack, $defs[$metric], $sql);
    }

    // ---------- EXCHANGE ----------
    if ($fact === 'exchange') {
        if ($dimension !== 'time') {
            return ['ok' => false, 'error' => 'Exchange rate metric requires time dimension'];
        }

        $selectLabel = '';
        $groupBy = '';
        $orderBy = '';

        switch ($timeLevel) {
            case 'year':
                $selectLabel = 'CAST(dt.year AS CHAR) AS label_text, dt.year AS label_sort';
                $groupBy = 'dt.year';
                $orderBy = 'dt.year';
                break;
            case 'quarter':
                $selectLabel = "CONCAT(dt.year, '-Q', dt.quarter) AS label_text, (dt.year * 10 + dt.quarter) AS label_sort";
                $groupBy = 'dt.year, dt.quarter';
                $orderBy = 'dt.year, dt.quarter';
                break;
            case 'month':
                $selectLabel = "CONCAT(dt.year, '-', LPAD(dt.month, 2, '0')) AS label_text, (dt.year * 100 + dt.month) AS label_sort";
                $groupBy = 'dt.year, dt.month';
                $orderBy = 'dt.year, dt.month';
                break;
            case 'day':
                $selectLabel = 'DATE_FORMAT(dt.full_date, \'%Y-%m-%d\') AS label_text, dt.full_date AS label_sort';
                $groupBy = 'dt.full_date';
                $orderBy = 'dt.full_date';
                break;
        }

        $sql = "SELECT {$selectLabel}, {$expr} AS metric_value
                FROM fact_exchange_rate_daily f
                INNER JOIN dim_time dt ON f.time_id = dt.time_id";

        if ($quoteCur !== null) {
            $where[] = 'f.currency_id = ?';
            $params[] = $quoteCur;
        }
        if ($baseCur !== null) {
            $where[] = 'f.base_currency_id = ?';
            $params[] = $baseCur;
        }
        if ($year !== null) {
            $where[] = 'dt.year = ?';
            $params[] = $year;
        }
        if ($dateFrom !== null) {
            $where[] = 'dt.full_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== null) {
            $where[] = 'dt.full_date <= ?';
            $params[] = $dateTo;
        }

        $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= " GROUP BY {$groupBy} ORDER BY {$orderBy}";

        return analytics_execute_and_pack($pdo, $sql, $params, $metric, $dimension, $timeLevel, $defs[$metric], $sql);
    }

    // ---------- COMMODITY ----------
    if ($fact === 'commodity') {
        if ($dimension !== 'time' && $dimension !== 'commodity') {
            return ['ok' => false, 'error' => 'Invalid dimension for commodity metric'];
        }

        if ($dimension === 'commodity') {
            $selectLabel = 'com.commodity_name AS label_text, com.commodity_key AS label_sort';
            $groupBy = 'com.commodity_key, com.commodity_name';
            $orderBy = 'com.commodity_name';
        } else {
            switch ($timeLevel) {
                case 'year':
                    $selectLabel = 'CAST(dt.year AS CHAR) AS label_text, dt.year AS label_sort';
                    $groupBy = 'dt.year';
                    $orderBy = 'dt.year';
                    break;
                case 'quarter':
                    $selectLabel = "CONCAT(dt.year, '-Q', dt.quarter) AS label_text, (dt.year * 10 + dt.quarter) AS label_sort";
                    $groupBy = 'dt.year, dt.quarter';
                    $orderBy = 'dt.year, dt.quarter';
                    break;
                case 'month':
                    $selectLabel = "CONCAT(dt.year, '-', LPAD(dt.month, 2, '0')) AS label_text, (dt.year * 100 + dt.month) AS label_sort";
                    $groupBy = 'dt.year, dt.month';
                    $orderBy = 'dt.year, dt.month';
                    break;
                case 'day':
                    $selectLabel = 'DATE_FORMAT(dt.full_date, \'%Y-%m-%d\') AS label_text, dt.full_date AS label_sort';
                    $groupBy = 'dt.full_date';
                    $orderBy = 'dt.full_date';
                    break;
            }
        }

        $sql = "SELECT {$selectLabel}, {$expr} AS metric_value
                FROM fact_commodity_daily f
                INNER JOIN dim_time dt ON f.time_id = dt.time_id
                INNER JOIN dim_commodity com ON f.commodity_id = com.commodity_key";

        if ($commodityKey !== null) {
            $where[] = 'f.commodity_id = ?';
            $params[] = $commodityKey;
        }
        if ($year !== null) {
            $where[] = 'dt.year = ?';
            $params[] = $year;
        }
        if ($dateFrom !== null) {
            $where[] = 'dt.full_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== null) {
            $where[] = 'dt.full_date <= ?';
            $params[] = $dateTo;
        }

        $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= " GROUP BY {$groupBy} ORDER BY {$orderBy}";

        return analytics_execute_and_pack($pdo, $sql, $params, $metric, $dimension, $dimension === 'time' ? $timeLevel : 'commodity', $defs[$metric], $sql);
    }

    // ---------- NEWS (keyword) ----------
    if ($fact === 'news') {
        $selectLabel = '';
        $groupBy = '';
        $orderBy = '';

        if ($dimension === 'time') {
            switch ($timeLevel) {
                case 'year':
                    $selectLabel = 'CAST(dt.year AS CHAR) AS label_text, dt.year AS label_sort';
                    $groupBy = 'dt.year';
                    $orderBy = 'dt.year';
                    break;
                case 'quarter':
                    $selectLabel = "CONCAT(dt.year, '-Q', dt.quarter) AS label_text, (dt.year * 10 + dt.quarter) AS label_sort";
                    $groupBy = 'dt.year, dt.quarter';
                    $orderBy = 'dt.year, dt.quarter';
                    break;
                case 'month':
                    $selectLabel = "CONCAT(dt.year, '-', LPAD(dt.month, 2, '0')) AS label_text, (dt.year * 100 + dt.month) AS label_sort";
                    $groupBy = 'dt.year, dt.month';
                    $orderBy = 'dt.year, dt.month';
                    break;
                case 'day':
                    $selectLabel = 'DATE_FORMAT(dt.full_date, \'%Y-%m-%d\') AS label_text, dt.full_date AS label_sort';
                    $groupBy = 'dt.full_date';
                    $orderBy = 'dt.full_date';
                    break;
            }
        } elseif ($dimension === 'keyword') {
            $selectLabel = 'k.keyword_text AS label_text, k.keyword_key AS label_sort';
            $groupBy = 'k.keyword_key, k.keyword_text';
            $orderBy = 'k.keyword_text';
        } else { // source
            $selectLabel = 's.source_name AS label_text, s.source_key AS label_sort';
            $groupBy = 's.source_key, s.source_name';
            $orderBy = 's.source_name';
        }

        $sql = "SELECT {$selectLabel}, {$expr} AS metric_value
                FROM fact_news_words_daily f
                INNER JOIN dim_time dt ON f.time_id = dt.time_id
                INNER JOIN dim_keyword k ON f.keyword_id = k.keyword_key
                INNER JOIN dim_news_source s ON f.news_source_id = s.source_key";

        if ($keywordKey !== null) {
            $where[] = 'f.keyword_id = ?';
            $params[] = $keywordKey;
        }
        if ($sourceKey !== null) {
            $where[] = 'f.news_source_id = ?';
            $params[] = $sourceKey;
        }
        if ($year !== null) {
            $where[] = 'dt.year = ?';
            $params[] = $year;
        }
        if ($dateFrom !== null) {
            $where[] = 'dt.full_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== null) {
            $where[] = 'dt.full_date <= ?';
            $params[] = $dateTo;
        }

        $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= " GROUP BY {$groupBy} ORDER BY {$orderBy}";

        $levelPack = $dimension === 'time' ? $timeLevel : $dimension;
        return analytics_execute_and_pack($pdo, $sql, $params, $metric, $dimension, $levelPack, $defs[$metric], $sql);
    }

    // ---------- EMPLOYEE ----------
    if ($fact === 'employee') {
        if ($dimension === 'time') {
            $selectLabel = 'CAST(f.year AS CHAR) AS label_text, f.year AS label_sort';
            $groupBy = 'f.year';
            $orderBy = 'f.year';
        } else {
            $selectLabel = 'pos.position_name AS label_text, pos.position_id AS label_sort';
            $groupBy = 'pos.position_id, pos.position_name';
            $orderBy = 'pos.position_name';
        }

        $sql = "SELECT {$selectLabel}, {$expr} AS metric_value
                FROM fact_employee_costs_yearly f
                LEFT JOIN dim_employee_position pos ON f.position_id = pos.position_id";

        if ($dimension === 'position'
            && isset($filters['position_id']) && $filters['position_id'] !== null && $filters['position_id'] !== '') {
            $where[] = 'f.position_id = ?';
            $params[] = (int) $filters['position_id'];
        }
        // Optional narrow filter when grouping by year
        if ($dimension === 'time'
            && isset($filters['position_id']) && $filters['position_id'] !== null && $filters['position_id'] !== '') {
            $where[] = 'f.position_id = ?';
            $params[] = (int) $filters['position_id'];
        }
        if ($dimension === 'time' && $year !== null) {
            $where[] = 'f.year = ?';
            $params[] = $year;
        }

        $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= " GROUP BY {$groupBy} ORDER BY {$orderBy}";

        $levelPack = $dimension === 'time' ? $timeLevel : 'position';
        return analytics_execute_and_pack($pdo, $sql, $params, $metric, $dimension, $levelPack, $defs[$metric], $sql);
    }

    // ---------- OPERATING ----------
    if ($fact === 'operating') {
        $selectLabel = 'CAST(f.year AS CHAR) AS label_text, f.year AS label_sort';
        $groupBy = 'f.year';
        $orderBy = 'f.year';

        $sql = "SELECT {$selectLabel}, {$expr} AS metric_value
                FROM fact_operating_costs_yearly f";

        if ($year !== null) {
            $where[] = 'f.year = ?';
            $params[] = $year;
        }

        $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= " GROUP BY {$groupBy} ORDER BY {$orderBy}";

        return analytics_execute_and_pack($pdo, $sql, $params, $metric, 'time', 'year', $defs[$metric], $sql);
    }

    // ---------- PURCHASES (fact_purchases_daily + dim_supplier + category/brand) ----------
    if ($fact === 'purchases') {
        $selectLabel = '';
        $groupBy = '';
        $orderBy = '';

        if ($dimension === 'time') {
            switch ($timeLevel) {
                case 'year':
                    $selectLabel = 'CAST(dt.year AS CHAR) AS label_text, dt.year AS label_sort';
                    $groupBy = 'dt.year';
                    $orderBy = 'dt.year';
                    break;
                case 'quarter':
                    $selectLabel = "CONCAT(dt.year, '-Q', dt.quarter) AS label_text, (dt.year * 10 + dt.quarter) AS label_sort";
                    $groupBy = 'dt.year, dt.quarter';
                    $orderBy = 'dt.year, dt.quarter';
                    break;
                case 'month':
                    $selectLabel = "CONCAT(dt.year, '-', LPAD(dt.month, 2, '0')) AS label_text, (dt.year * 100 + dt.month) AS label_sort";
                    $groupBy = 'dt.year, dt.month';
                    $orderBy = 'dt.year, dt.month';
                    break;
                case 'day':
                    $selectLabel = 'DATE_FORMAT(dt.full_date, \'%Y-%m-%d\') AS label_text, dt.full_date AS label_sort';
                    $groupBy = 'dt.full_date';
                    $orderBy = 'dt.full_date';
                    break;
            }
        } elseif ($dimension === 'category') {
            $selectLabel = 'cat.category_name AS label_text, cat.category_key AS label_sort';
            $groupBy = 'cat.category_key, cat.category_name';
            $orderBy = 'cat.category_name';
        } elseif ($dimension === 'brand') {
            $selectLabel = 'br.brand_name AS label_text, br.brand_key AS label_sort';
            $groupBy = 'br.brand_key, br.brand_name';
            $orderBy = 'br.brand_name';
        } elseif ($dimension === 'supplier') {
            $selectLabel = 'ds.supplier_name AS label_text, ds.supplier_id AS label_sort';
            $groupBy = 'ds.supplier_id, ds.supplier_name';
            $orderBy = 'ds.supplier_name';
        } elseif ($dimension === 'vuc') {
            $selectLabel = 'ds.vuc_name AS label_text, ds.vuc_name AS label_sort';
            $groupBy = 'ds.vuc_name';
            $orderBy = 'ds.vuc_name';
        } elseif ($dimension === 'okres') {
            $selectLabel = 'ds.okres_name AS label_text, ds.okres_name AS label_sort';
            $groupBy = 'ds.okres_name';
            $orderBy = 'ds.okres_name';
        } elseif ($dimension === 'obec') {
            $selectLabel = 'ds.obec_name AS label_text, ds.obec_name AS label_sort';
            $groupBy = 'ds.obec_name';
            $orderBy = 'ds.obec_name';
        } elseif ($dimension === 'supplier_vuc') {
            $selectLabel = "CONCAT(ds.supplier_name, ' — ', IFNULL(ds.vuc_name, '')) AS label_text, CONCAT(LPAD(ds.supplier_id, 8, '0'), '|', IFNULL(ds.vuc_name, '')) AS label_sort";
            $groupBy = 'ds.supplier_id, ds.supplier_name, ds.vuc_name';
            $orderBy = 'ds.supplier_name, ds.vuc_name';
        } else {
            return ['ok' => false, 'error' => 'Invalid dimension for purchase metrics'];
        }

        $sql = "SELECT {$selectLabel}, {$expr} AS metric_value
                FROM fact_purchases_daily f
                INNER JOIN dim_time dt ON f.time_id = dt.time_id
                INNER JOIN dim_supplier ds ON f.supplier_id = ds.supplier_id
                LEFT JOIN dim_category cat ON f.category_id = cat.category_key
                LEFT JOIN dim_brand br ON f.brand_id = br.brand_key";

        if ($categoryKey !== null) {
            $where[] = 'f.category_id = ?';
            $params[] = $categoryKey;
        }
        if ($brandKey !== null) {
            $where[] = 'f.brand_id = ?';
            $params[] = $brandKey;
        }
        if ($supplierId !== null) {
            $where[] = 'f.supplier_id = ?';
            $params[] = $supplierId;
        }
        if ($vucName !== null) {
            $where[] = 'ds.vuc_name = ?';
            $params[] = $vucName;
        }
        if ($okresName !== null) {
            $where[] = 'ds.okres_name = ?';
            $params[] = $okresName;
        }
        if ($obecName !== null) {
            $where[] = 'ds.obec_name = ?';
            $params[] = $obecName;
        }
        if ($year !== null) {
            $where[] = 'dt.year = ?';
            $params[] = $year;
        }
        if ($monthNum !== null) {
            $where[] = 'dt.month = ?';
            $params[] = $monthNum;
        }
        if ($dateFrom !== null) {
            $where[] = 'dt.full_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== null) {
            $where[] = 'dt.full_date <= ?';
            $params[] = $dateTo;
        }
        if ($purchaseCurrencyId !== null) {
            $where[] = 'f.currency_id = ?';
            $params[] = $purchaseCurrencyId;
        }

        $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= " GROUP BY {$groupBy} ORDER BY {$orderBy}";

        $levelPack = $dimension === 'time' ? $timeLevel : $dimension;
        $chartHint = analytics_suggest_chart_type_purchases($dimension, $levelPack);

        return analytics_execute_and_pack(
            $pdo,
            $sql,
            $params,
            $metric,
            $dimension,
            $levelPack,
            $defs[$metric],
            $sql,
            $chartHint
        );
    }

    return ['ok' => false, 'error' => 'Unsupported fact builder'];
}

/**
 * Chart hint for purchase / geography dimensions (horizontal bar for long categorical labels).
 */
function analytics_suggest_chart_type_purchases(string $dimension, string $levelOrOther): ?string
{
    if ($dimension === 'time') {
        return null; // use default time-based suggestion
    }
    if (in_array($dimension, ['supplier', 'okres', 'obec', 'supplier_vuc'], true)) {
        return 'bar_horizontal';
    }
    if ($dimension === 'vuc') {
        return 'bar_horizontal';
    }

    return null;
}

/**
 * @param array<string, mixed> $metricDef
 */
function analytics_execute_and_pack(
    PDO $pdo,
    string $sql,
    array $params,
    string $metric,
    string $dimension,
    string $levelLabel,
    array $metricDef,
    string $sqlForComment,
    ?string $chartTypeOverride = null
): array {
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();
    } catch (Throwable $e) {
        return [
            'ok'    => false,
            'error' => 'Query failed — check table/column names match your schema (see README).',
            'debug' => $e->getMessage(),
        ];
    }

    $labels = [];
    $values = [];
    foreach ($rows as $r) {
        $labels[] = (string) ($r['label_text'] ?? '');
        $values[] = $r['metric_value'] !== null ? (float) $r['metric_value'] : null;
    }

    $chartType = $chartTypeOverride ?? analytics_suggest_chart_type($dimension, $levelLabel);

    return [
        'ok'          => true,
        'labels'      => $labels,
        'values'      => $values,
        'chart_type'  => $chartType,
        'metric_key'  => $metric,
        'metric_label'=> $metricDef['label'],
        'dimension'   => $dimension,
        'level'       => $levelLabel,
        'aggregation' => $metricDef['agg_desc'],
        'sql_outline' => $sqlForComment,
        'row_count'   => count($rows),
    ];
}

function analytics_suggest_chart_type(string $dimension, string $timeOrOther): string
{
    if ($dimension === 'time') {
        return in_array($timeOrOther, ['day', 'month'], true) ? 'line' : 'bar';
    }
    if (in_array($dimension, ['supplier', 'vuc', 'okres', 'obec', 'supplier_vuc'], true)) {
        return 'bar_horizontal';
    }
    return 'bar';
}

/**
 * Widget: revenue by year (total_revenue, time year).
 */
function analytics_widget_revenue_by_year(): array
{
    return analytics_run_query('total_revenue', 'time', 'year', []);
}

/**
 * Widget: revenue by month (all years — user can filter year in form; here no year filter for full series).
 */
function analytics_widget_revenue_by_month(): array
{
    return analytics_run_query('total_revenue', 'time', 'month', []);
}

/**
 * Widget: revenue by category.
 */
function analytics_widget_revenue_by_category(): array
{
    return analytics_run_query('total_revenue', 'category', 'category', []);
}

/** Purchase cost aggregated by calendar year. */
function analytics_widget_purchase_cost_by_year(): array
{
    return analytics_run_query('total_purchase_cost', 'time', 'year', []);
}

/** Units purchased by calendar year. */
function analytics_widget_purchase_units_by_year(): array
{
    return analytics_run_query('units_purchased', 'time', 'year', []);
}

/** Purchase cost by supplier (horizontal bar when rendered). */
function analytics_widget_purchase_cost_by_supplier(): array
{
    return analytics_run_query('total_purchase_cost', 'supplier', 'supplier', []);
}

/** Purchase cost by supplier and VUC (combined dimension). */
function analytics_widget_purchase_cost_supplier_vuc(): array
{
    return analytics_run_query('total_purchase_cost', 'supplier_vuc', 'supplier_vuc', []);
}

/**
 * GPU daily revenue in 2025 — requires category_key for GPU from caller, or filter by name in SQL.
 * We filter by category name = GPU via subquery join (whitelisted).
 */
function analytics_widget_gpu_daily_2025(PDO $pdo): array
{
    // SQL: sales joined to dim_time and dim_category, filter category_name = 'GPU' and year = 2025, group by day
    $sql = "SELECT DATE_FORMAT(dt.full_date, '%Y-%m-%d') AS label_text, dt.full_date AS label_sort,
            SUM(f.net_sales_amount) AS metric_value
            FROM fact_sales_daily f
            INNER JOIN dim_time dt ON f.time_id = dt.time_id
            INNER JOIN dim_category cat ON f.category_id = cat.category_key
            WHERE cat.category_name = 'GPU' AND dt.year = 2025
            GROUP BY dt.full_date
            ORDER BY dt.full_date";

    $defs = analytics_metric_definitions();

    return analytics_execute_and_pack($pdo, $sql, [], 'total_revenue', 'time', 'day', $defs['total_revenue'], $sql);
}

/**
 * Revenue vs USD/EUR: daily net sales (all categories) and average USD/EUR rate per day.
 * Uses optional quote/base currency keys; if null, matches rows where currency codes are USD and EUR (join dim_currency twice).
 *
 * @return array<string, mixed>
 */
function analytics_widget_revenue_vs_fx(PDO $pdo, ?int $quoteKey, ?int $baseKey): array
{
    // If keys provided, filter fact_exchange_rate_daily by currency_id and base_currency_id.
    // Revenue aggregated per day from sales; FX per day from exchange fact.

    $params = [];

    if ($quoteKey !== null && $baseKey !== null) {
        $fxSql = "SELECT dt.full_date AS d, AVG(f.exchange_rate) AS rate
                  FROM fact_exchange_rate_daily f
                  INNER JOIN dim_time dt ON f.time_id = dt.time_id
                  WHERE f.currency_id = ? AND f.base_currency_id = ?
                  GROUP BY dt.full_date";
        $paramsFx = [$quoteKey, $baseKey];
    } else {
        // Join currencies by code (whitelist literals USD/EUR)
        $fxSql = "SELECT dt.full_date AS d, AVG(f.exchange_rate) AS rate
                  FROM fact_exchange_rate_daily f
                  INNER JOIN dim_time dt ON f.time_id = dt.time_id
                  INNER JOIN dim_currency cq ON f.currency_id = cq.currency_key
                  INNER JOIN dim_currency cb ON f.base_currency_id = cb.currency_key
                  WHERE cq.currency_code = 'USD' AND cb.currency_code = 'EUR'
                  GROUP BY dt.full_date";
        $paramsFx = [];
    }

    $revSql = "SELECT dt.full_date AS d, SUM(f.net_sales_amount) AS revenue
               FROM fact_sales_daily f
               INNER JOIN dim_time dt ON f.time_id = dt.time_id
               GROUP BY dt.full_date";

    try {
        $stR = $pdo->prepare($revSql);
        $stR->execute();
        $revByDate = [];
        while ($row = $stR->fetch(PDO::FETCH_ASSOC)) {
            $d = $row['d'];
            if ($d instanceof DateTimeInterface) {
                $d = $d->format('Y-m-d');
            }
            $revByDate[(string) $d] = (float) $row['revenue'];
        }

        $stF = $pdo->prepare($fxSql);
        $stF->execute($paramsFx);
        $fxByDate = [];
        while ($row = $stF->fetch(PDO::FETCH_ASSOC)) {
            $d = $row['d'];
            if ($d instanceof DateTimeInterface) {
                $d = $d->format('Y-m-d');
            }
            $fxByDate[(string) $d] = (float) $row['rate'];
        }

        $allDates = array_unique(array_merge(array_keys($revByDate), array_keys($fxByDate)));
        sort($allDates);

        $labels = [];
        $revSeries = [];
        $fxSeries = [];
        foreach ($allDates as $d) {
            $labels[] = $d;
            $revSeries[] = $revByDate[$d] ?? null;
            $fxSeries[] = $fxByDate[$d] ?? null;
        }

        return [
            'ok'         => true,
            'multi'      => true,
            'chart_type' => 'line',
            'labels'     => $labels,
            'datasets'   => [
                ['label' => 'Net revenue (all categories)', 'data' => $revSeries, 'yAxisID' => 'y'],
                ['label' => 'USD/EUR exchange rate', 'data' => $fxSeries, 'yAxisID' => 'y1'],
            ],
            'metric_label' => 'Net revenue vs USD/EUR rate (daily)',
            'dimension'    => 'time',
            'level'        => 'day',
            'aggregation'  => 'SUM(net_sales_amount) per day; AVG(exchange_rate) per day for selected pair',
            'sql_outline'  => $revSql . ' ; ' . $fxSql,
        ];
    } catch (Throwable $e) {
        return [
            'ok'    => false,
            'error' => 'Widget query failed',
            'debug' => $e->getMessage(),
        ];
    }
}

/**
 * Revenue vs gold price (daily): join aggregated revenue and commodity price for gold by date.
 */
function analytics_widget_revenue_vs_gold(PDO $pdo, ?int $goldCommodityKey): array
{
    $params = [];

    if ($goldCommodityKey !== null) {
        $comSql = "SELECT dt.full_date AS d, AVG(f.price_value) AS price
                   FROM fact_commodity_daily f
                   INNER JOIN dim_time dt ON f.time_id = dt.time_id
                   WHERE f.commodity_id = ?
                   GROUP BY dt.full_date";
        $params = [$goldCommodityKey];
    } else {
        $comSql = "SELECT dt.full_date AS d, AVG(f.price_value) AS price
                   FROM fact_commodity_daily f
                   INNER JOIN dim_time dt ON f.time_id = dt.time_id
                   INNER JOIN dim_commodity c ON f.commodity_id = c.commodity_key
                   WHERE c.commodity_name LIKE '%gold%' OR c.commodity_name LIKE '%Gold%'
                   GROUP BY dt.full_date";
    }

    $revSql = "SELECT dt.full_date AS d, SUM(f.net_sales_amount) AS revenue
               FROM fact_sales_daily f
               INNER JOIN dim_time dt ON f.time_id = dt.time_id
               GROUP BY dt.full_date";

    try {
        $stR = $pdo->prepare($revSql);
        $stR->execute();
        $revByDate = [];
        while ($row = $stR->fetch(PDO::FETCH_ASSOC)) {
            $d = $row['d'];
            if ($d instanceof DateTimeInterface) {
                $d = $d->format('Y-m-d');
            }
            $revByDate[(string) $d] = (float) $row['revenue'];
        }

        $stC = $pdo->prepare($comSql);
        $stC->execute($params);
        $comByDate = [];
        while ($row = $stC->fetch(PDO::FETCH_ASSOC)) {
            $d = $row['d'];
            if ($d instanceof DateTimeInterface) {
                $d = $d->format('Y-m-d');
            }
            $comByDate[(string) $d] = (float) $row['price'];
        }

        $allDates = array_unique(array_merge(array_keys($revByDate), array_keys($comByDate)));
        sort($allDates);

        $labels = [];
        $revSeries = [];
        $comSeries = [];
        foreach ($allDates as $d) {
            $labels[] = $d;
            $revSeries[] = $revByDate[$d] ?? null;
            $comSeries[] = $comByDate[$d] ?? null;
        }

        return [
            'ok'         => true,
            'multi'      => true,
            'chart_type' => 'line',
            'labels'     => $labels,
            'datasets'   => [
                ['label' => 'Net revenue', 'data' => $revSeries, 'yAxisID' => 'y'],
                ['label' => 'Gold commodity price', 'data' => $comSeries, 'yAxisID' => 'y1'],
            ],
            'metric_label' => 'Net revenue vs gold price (daily)',
            'dimension'    => 'time',
            'level'        => 'day',
            'aggregation'  => 'SUM(net_sales_amount); AVG(price_value) for gold commodity',
            'sql_outline'  => $revSql . ' ; ' . $comSql,
        ];
    } catch (Throwable $e) {
        return [
            'ok'    => false,
            'error' => 'Widget query failed',
            'debug' => $e->getMessage(),
        ];
    }
}

/**
 * Economic overview by calendar year: revenue, purchase cost, staff, operating, profit, margin %.
 * Aligns facts at year grain (sales & purchases aggregated from daily facts; HR/operating are yearly facts).
 *
 * @return array<string, mixed>
 */
function analytics_report_economic_overview(PDO $pdo): array
{
    $sql = "SELECT y.yr AS year_n,
            COALESCE(r.net_rev, 0) AS revenue,
            COALESCE(p.pur, 0) AS purchase_cost,
            COALESCE(s.stf, 0) AS staff_cost,
            COALESCE(o.opc, 0) AS operating_cost
            FROM (SELECT DISTINCT year AS yr FROM dim_time) y
            LEFT JOIN (
                SELECT dt.year AS yr, SUM(f.net_sales_amount) AS net_rev
                FROM fact_sales_daily f
                INNER JOIN dim_time dt ON f.time_id = dt.time_id
                GROUP BY dt.year
            ) r ON r.yr = y.yr
            LEFT JOIN (
                SELECT dt.year AS yr, SUM(f.gross_purchase_amount) AS pur
                FROM fact_purchases_daily f
                INNER JOIN dim_time dt ON f.time_id = dt.time_id
                GROUP BY dt.year
            ) p ON p.yr = y.yr
            LEFT JOIN (
                SELECT year AS yr, SUM(annual_total_staff_cost) AS stf
                FROM fact_employee_costs_yearly
                GROUP BY year
            ) s ON s.yr = y.yr
            LEFT JOIN (
                SELECT year AS yr, SUM(total_operating_cost) AS opc
                FROM fact_operating_costs_yearly
                GROUP BY year
            ) o ON o.yr = y.yr
            ORDER BY y.yr";

    try {
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [
            'ok'    => false,
            'error' => 'Economic overview query failed — check fact_purchases_daily / dim_supplier exist.',
            'debug' => $e->getMessage(),
        ];
    }

    $labels = [];
    $revenue = [];
    $purchaseCost = [];
    $staff = [];
    $operating = [];
    $profit = [];
    $marginPct = [];

    foreach ($rows as $row) {
        $y = (int) $row['year_n'];
        $labels[] = (string) $y;
        $rev = (float) $row['revenue'];
        $pur = (float) $row['purchase_cost'];
        $st = (float) $row['staff_cost'];
        $op = (float) $row['operating_cost'];
        $revenue[] = $rev;
        $purchaseCost[] = $pur;
        $staff[] = $st;
        $operating[] = $op;
        $pr = $rev - $pur - $st - $op;
        $profit[] = $pr;
        $marginPct[] = $rev > 0 ? ($pr / $rev) * 100.0 : 0.0;
    }

    return [
        'ok'             => true,
        'economic'       => true,
        'chart_type'     => 'line',
        'multi'          => true,
        'labels'         => $labels,
        'revenue'        => $revenue,
        'purchase_cost'  => $purchaseCost,
        'staff_cost'     => $staff,
        'operating_cost' => $operating,
        'profit'         => $profit,
        'margin_pct'     => $marginPct,
        'datasets'       => [
            ['label' => 'Net revenue', 'data' => $revenue, 'yAxisID' => 'y'],
            ['label' => 'Profit (after purchases, staff, operating)', 'data' => $profit, 'yAxisID' => 'y'],
            ['label' => 'Profitability % of revenue', 'data' => $marginPct, 'yAxisID' => 'y1'],
        ],
        'sql_outline'    => $sql,
        'metric_label'   => 'Economic overview by year',
        'dimension'      => 'time',
        'level'          => 'year',
        'aggregation'    => 'Revenue from sales facts; costs from purchases, HR, operating; profit = revenue − sum(costs).',
    ];
}

/**
 * Stacked bar: purchase cost by VUC over years (top N VUCs by grand total).
 *
 * @return array<string, mixed>
 */
function analytics_report_purchase_vuc_stacked_years(PDO $pdo, int $topVucs = 10): array
{
    $sql = "SELECT dt.year AS yr, ds.vuc_name AS vuc_name, SUM(f.gross_purchase_amount) AS amt
            FROM fact_purchases_daily f
            INNER JOIN dim_time dt ON f.time_id = dt.time_id
            INNER JOIN dim_supplier ds ON f.supplier_id = ds.supplier_id
            WHERE ds.vuc_name IS NOT NULL AND ds.vuc_name <> ''
            GROUP BY dt.year, ds.vuc_name
            ORDER BY dt.year, amt DESC";

    try {
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [
            'ok'    => false,
            'error' => 'Purchase / VUC report failed',
            'debug' => $e->getMessage(),
        ];
    }

    $totalsByVuc = [];
    foreach ($rows as $r) {
        $v = (string) $r['vuc_name'];
        $totalsByVuc[$v] = ($totalsByVuc[$v] ?? 0) + (float) $r['amt'];
    }
    arsort($totalsByVuc);
    $top = array_slice(array_keys($totalsByVuc), 0, max(1, $topVucs));
    $topSet = array_fill_keys($top, true);

    $years = [];
    foreach ($rows as $r) {
        $years[(int) $r['yr']] = true;
    }
    ksort($years);
    $yearList = array_map('strval', array_keys($years));

    $matrix = [];
    foreach ($top as $v) {
        $matrix[$v] = array_fill_keys($yearList, 0.0);
    }
    foreach ($rows as $r) {
        $v = (string) $r['vuc_name'];
        if (!isset($topSet[$v])) {
            continue;
        }
        $y = (string) (int) $r['yr'];
        $matrix[$v][$y] += (float) $r['amt'];
    }

    $datasets = [];
    $palette = [
        'rgba(45, 107, 255, 0.85)', 'rgba(220, 120, 60, 0.85)', 'rgba(46, 204, 113, 0.85)',
        'rgba(155, 89, 182, 0.85)', 'rgba(52, 152, 219, 0.85)', 'rgba(241, 196, 15, 0.85)',
        'rgba(231, 76, 60, 0.85)', 'rgba(26, 188, 156, 0.85)', 'rgba(149, 165, 166, 0.85)',
        'rgba(52, 73, 94, 0.85)',
    ];
    $i = 0;
    foreach ($top as $v) {
        $datasets[] = [
            'label' => $v,
            'data'  => array_map(fn (string $y) => $matrix[$v][$y] ?? 0.0, $yearList),
            'backgroundColor' => $palette[$i % count($palette)],
        ];
        $i++;
    }

    return [
        'ok'           => true,
        'stacked'      => true,
        'chart_type'   => 'bar',
        'labels'       => $yearList,
        'datasets'     => $datasets,
        'multi'        => true,
        'metric_label' => 'Purchase cost by VUC (stacked, by year)',
        'sql_outline'  => $sql,
    ];
}

/**
 * Doughnut: supplier share of total purchase amount (optional filter year).
 *
 * @return array<string, mixed>
 */
function analytics_report_supplier_purchase_share(PDO $pdo, ?int $year = null): array
{
    $params = [];
    $where = '1=1';
    if ($year !== null) {
        $where .= ' AND dt.year = ?';
        $params[] = $year;
    }
    $sql = "SELECT ds.supplier_name AS label_text, SUM(f.gross_purchase_amount) AS metric_value
            FROM fact_purchases_daily f
            INNER JOIN dim_time dt ON f.time_id = dt.time_id
            INNER JOIN dim_supplier ds ON f.supplier_id = ds.supplier_id
            WHERE {$where}
            GROUP BY ds.supplier_id, ds.supplier_name
            ORDER BY metric_value DESC
            LIMIT 18";

    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [
            'ok'    => false,
            'error' => 'Supplier share query failed',
            'debug' => $e->getMessage(),
        ];
    }

    $labels = [];
    $values = [];
    foreach ($rows as $r) {
        $labels[] = (string) $r['label_text'];
        $values[] = (float) $r['metric_value'];
    }

    return [
        'ok'           => true,
        'multi'        => true,
        'datasets'     => [],
        'chart_type'   => 'doughnut',
        'labels'       => $labels,
        'values'       => $values,
        'metric_label' => $year !== null ? "Supplier share of purchases ({$year})" : 'Supplier share of purchases (all years)',
        'sql_outline'  => $sql,
    ];
}

/**
 * Horizontal bar: purchase cost by okres for a selected calendar year.
 *
 * @return array<string, mixed>
 */
function analytics_report_okres_purchases_year(PDO $pdo, int $year): array
{
    $sql = "SELECT ds.okres_name AS label_text, SUM(f.gross_purchase_amount) AS metric_value
            FROM fact_purchases_daily f
            INNER JOIN dim_time dt ON f.time_id = dt.time_id
            INNER JOIN dim_supplier ds ON f.supplier_id = ds.supplier_id
            WHERE dt.year = ?
              AND ds.okres_name IS NOT NULL AND ds.okres_name <> ''
            GROUP BY ds.okres_name
            ORDER BY metric_value DESC";

    try {
        $st = $pdo->prepare($sql);
        $st->execute([$year]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [
            'ok'    => false,
            'error' => 'Okres purchase query failed',
            'debug' => $e->getMessage(),
        ];
    }

    $labels = [];
    $values = [];
    foreach ($rows as $r) {
        $labels[] = (string) $r['label_text'];
        $values[] = (float) $r['metric_value'];
    }

    $defs = analytics_metric_definitions();

    return [
        'ok'           => true,
        'chart_type'   => 'bar_horizontal',
        'labels'       => $labels,
        'values'       => $values,
        'metric_key'   => 'total_purchase_cost',
        'metric_label' => "Purchase cost by okres ({$year})",
        'dimension'    => 'okres',
        'level'        => 'okres',
        'aggregation'  => $defs['total_purchase_cost']['agg_desc'],
        'sql_outline'  => $sql,
        'row_count'    => count($rows),
    ];
}

/**
 * Stacked bar: total cost components by year (staff + operating + purchases).
 *
 * @return array<string, mixed>
 */
function analytics_report_costs_breakdown_stacked(PDO $pdo): array
{
    $econ = analytics_report_economic_overview($pdo);
    if (empty($econ['ok'])) {
        return $econ;
    }

    $labels = $econ['labels'];
    $datasets = [
        [
            'label' => 'Staff cost',
            'data'  => $econ['staff_cost'],
            'backgroundColor' => 'rgba(52, 152, 219, 0.85)',
        ],
        [
            'label' => 'Operating cost',
            'data'  => $econ['operating_cost'],
            'backgroundColor' => 'rgba(155, 89, 182, 0.85)',
        ],
        [
            'label' => 'Purchase cost',
            'data'  => $econ['purchase_cost'],
            'backgroundColor' => 'rgba(220, 120, 60, 0.85)',
        ],
    ];

    return [
        'ok'           => true,
        'stacked'      => true,
        'chart_type'   => 'bar',
        'labels'       => $labels,
        'datasets'     => $datasets,
        'multi'        => true,
        'metric_label' => 'Total cost breakdown by year (staff + operating + purchases)',
        'sql_outline'  => 'Derived from economic overview query',
    ];
}

/**
 * Load dimension lookup rows for analytics form dropdowns (fixed SQL, no user input).
 *
 * @return array<string, list<array<string, mixed>>>
 */
function analytics_load_filter_options(): array
{
    $out = [
        'categories'  => [],
        'brands'      => [],
        'commodities' => [],
        'keywords'    => [],
        'sources'     => [],
        'positions'   => [],
        'currencies'  => [],
        'suppliers'   => [],
        'vucs'        => [],
        'okreses'     => [],
        'obecs'       => [],
    ];

    if (!db_is_available()) {
        return $out;
    }

    try {
        $pdo = db();

        $out['categories'] = $pdo->query(
            'SELECT category_key, category_name FROM dim_category ORDER BY category_name'
        )->fetchAll() ?: [];

        $out['brands'] = $pdo->query(
            'SELECT brand_key, brand_name FROM dim_brand ORDER BY brand_name'
        )->fetchAll() ?: [];

        $out['commodities'] = $pdo->query(
            'SELECT commodity_key, commodity_name FROM dim_commodity ORDER BY commodity_name'
        )->fetchAll() ?: [];

        $out['keywords'] = $pdo->query(
            'SELECT keyword_key, keyword_text FROM dim_keyword ORDER BY keyword_text'
        )->fetchAll() ?: [];

        $out['sources'] = $pdo->query(
            'SELECT source_key, source_name FROM dim_news_source ORDER BY source_name'
        )->fetchAll() ?: [];

        $out['positions'] = $pdo->query(
            'SELECT position_id, position_name, department_name FROM dim_employee_position ORDER BY position_name'
        )->fetchAll() ?: [];

        $out['currencies'] = $pdo->query(
            'SELECT currency_key, currency_code FROM dim_currency ORDER BY currency_code'
        )->fetchAll() ?: [];

        $out['suppliers'] = $pdo->query(
            'SELECT DISTINCT supplier_id, supplier_name, supplier_focus
             FROM dim_supplier
             ORDER BY supplier_name'
        )->fetchAll() ?: [];

        $vucs = $pdo->query(
            "SELECT DISTINCT vuc_name AS name FROM dim_supplier
             WHERE vuc_name IS NOT NULL AND TRIM(vuc_name) <> ''
             ORDER BY vuc_name"
        )->fetchAll(PDO::FETCH_COLUMN);
        $out['vucs'] = array_map(fn ($n) => ['vuc_name' => (string) $n], $vucs ?: []);

        $ok = $pdo->query(
            "SELECT DISTINCT okres_name AS name FROM dim_supplier
             WHERE okres_name IS NOT NULL AND TRIM(okres_name) <> ''
             ORDER BY okres_name"
        )->fetchAll(PDO::FETCH_COLUMN);
        $out['okreses'] = array_map(fn ($n) => ['okres_name' => (string) $n], $ok ?: []);

        $ob = $pdo->query(
            "SELECT DISTINCT obec_name AS name FROM dim_supplier
             WHERE obec_name IS NOT NULL AND TRIM(obec_name) <> ''
             ORDER BY obec_name"
        )->fetchAll(PDO::FETCH_COLUMN);
        $out['obecs'] = array_map(fn ($n) => ['obec_name' => (string) $n], $ob ?: []);
    } catch (Throwable) {
        // Keep empty on schema mismatch; README documents required tables (incl. dim_supplier, fact_purchases_daily).
    }

    return $out;
}
