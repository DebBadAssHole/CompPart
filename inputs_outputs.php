<?php
/**
 * Inputs and outputs of the analytical system (presentation data in PHP arrays).
 */

declare(strict_types=1);

$pageTitle = 'Inputs & outputs';
$activeNav = 'inputs';
require_once __DIR__ . '/includes/header.php';

// --- Inputs: grouped examples (not necessarily stored in DB) ---
$inputGroups = [
    [
        'group' => 'Sales transactions',
        'type'  => 'Operational / ETL',
        'examples' => [
            'Order lines, product category, brand, currency, discounts, units, gross and net amounts.',
            'Loaded into fact_sales_daily with time_id from dim_time.',
        ],
    ],
    [
        'group' => 'Market data',
        'type'  => 'External feeds',
        'examples' => [
            'Daily FX pairs → fact_exchange_rate_daily.',
            'Commodity spot prices (gold, copper, oil) → fact_commodity_daily.',
        ],
    ],
    [
        'group' => 'Text / media analytics',
        'type'  => 'NLP pipeline',
        'examples' => [
            'Article counts and keyword hits per source/day → fact_news_words_daily.',
        ],
    ],
    [
        'group' => 'HR & finance',
        'type'  => 'Internal reporting',
        'examples' => [
            'Yearly salary and levy totals by position → fact_employee_costs_yearly.',
            'Yearly operating cost breakdown → fact_operating_costs_yearly.',
        ],
    ],
    [
        'group' => 'Purchases & suppliers',
        'type'  => 'Procurement ETL',
        'examples' => [
            'Raw purchase lines (supplier, geography, product, amounts) → raw_purchases.',
            'Conformed supplier + region attributes → dim_supplier (supplier_id, VUC, okres, obec, focus).',
            'Daily purchase aggregates → fact_purchases_daily (time_id, supplier_id, category_id, brand_id, currency_id, orders, units, gross amount, avg price).',
        ],
    ],
];

// --- Outputs: grouped examples ---
$outputGroups = [
    [
        'group' => 'Management KPIs',
        'type'  => 'Aggregates',
        'examples' => [
            'Revenue by year, month, or category.',
            'Orders and units sold with average price and discount %.',
        ],
    ],
    [
        'group' => 'Market context',
        'type'  => 'Time series',
        'examples' => [
            'USD/EUR rate vs daily revenue.',
            'Gold (or other commodity) price vs revenue trends.',
        ],
    ],
    [
        'group' => 'Course analytics',
        'type'  => 'OLAP / exploration',
        'examples' => [
            'Slice by dimension (time, category, brand, commodity, keyword, position, source, supplier, VUC, okres, obec).',
            'Table or chart output for documentation screenshots.',
        ],
    ],
    [
        'group' => 'Economic consolidation',
        'type'  => 'P&amp;L-style dashboard',
        'examples' => [
            'Yearly revenue vs purchase + staff + operating costs; profit and profitability %.',
            'Stacked cost breakdown and supplier share charts.',
        ],
    ],
];
?>

<section class="page-head">
    <div class="container">
        <h1>Inputs &amp; outputs</h1>
        <p class="lead">Structured overview of what enters the data warehouse and what the application presents.</p>
    </div>
</section>

<div class="container section" id="about">
    <h2 id="about-company">About the company (context)</h2>
    <div class="prose">
        <p>
            CompParts, s. r. o. runs an online shop for computer components. Beyond listing products,
            the business case for this course project is to store facts in a relational analytical model
            and explore them through safe, parameterized queries in PHP.
        </p>
    </div>
</div>

<div class="container section" id="inputs">
    <h2>Inputs by group</h2>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Group</th>
                    <th>Type</th>
                    <th>Examples (what is captured)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inputGroups as $row): ?>
                    <tr>
                        <td><?php echo h($row['group']); ?></td>
                        <td><?php echo h($row['type']); ?></td>
                        <td>
                            <ul class="compact-list">
                                <?php foreach ($row['examples'] as $ex): ?>
                                    <li><?php echo h($ex); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="container section" id="outputs">
    <h2>Outputs by group</h2>
    <div class="card-grid card-grid-2">
        <?php foreach ($outputGroups as $og): ?>
            <article class="card">
                <h3><?php echo h($og['group']); ?></h3>
                <p class="meta"><?php echo h($og['type']); ?></p>
                <ul class="compact-list">
                    <?php foreach ($og['examples'] as $ex): ?>
                        <li><?php echo h($ex); ?></li>
                    <?php endforeach; ?>
                </ul>
            </article>
        <?php endforeach; ?>
    </div>
</div>

<div class="container section">
    <a class="btn btn-primary" href="<?php echo h(PUBLIC_URL . '/analytics.php'); ?>">Go to analytics dashboard</a>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
