<?php
/**
 * Home: BI hub — navigation to all analytical areas.
 */

declare(strict_types=1);

$pageTitle = 'Home';
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <p class="eyebrow">CompParts · Business intelligence</p>
        <h1>Data warehouse &amp; analytics cockpit</h1>
        <p class="lead">
            Student BI application: sales, purchases, supplier geography, external drivers, and a consolidated
            economic view — all backed by MySQL star/snowflake facts and Chart.js dashboards.
        </p>
        <p class="preset-row">
            <a class="btn btn-primary" href="<?php echo h(PUBLIC_URL . '/economic.php'); ?>">Economic overview</a>
            <a class="btn btn-secondary" href="<?php echo h(PUBLIC_URL . '/analytics.php'); ?>">OLAP explorer</a>
        </p>
    </div>
</section>

<div class="container section" id="analytics-areas">
    <div class="section-head">
        <h2>Analytics areas</h2>
        <p>Seven thematic workspaces — optimized for screenshots and thesis appendices.</p>
    </div>
    <div class="card-grid">
        <a class="card dash-card" href="<?php echo h(PUBLIC_URL . '/sales.php'); ?>">
            <div class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19V5M4 19h16M8 17V9m4 8V5m4 12v-5"/></svg>
            </div>
            <h2>Sales</h2>
            <p>Revenue by period, category, GPU 2025 — interactive charts (zoom / pan).</p>
            <span class="btn btn-ghost">Sales →</span>
        </a>
        <a class="card dash-card" href="<?php echo h(PUBLIC_URL . '/analytics.php'); ?>">
            <div class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35M11 8v6M8 11h6"/></svg>
            </div>
            <h2>OLAP explorer</h2>
            <p>Any metric and dimension via the whitelist query builder.</p>
            <span class="btn btn-ghost">Explorer →</span>
        </a>
        <a class="card dash-card" href="<?php echo h(PUBLIC_URL . '/purchases.php'); ?>">
            <div class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
            <h2>Purchase analytics</h2>
            <p>Costs, units, orders — <code>fact_purchases_daily</code> with time and product dimensions.</p>
            <span class="btn btn-ghost">Purchases →</span>
        </a>
        <a class="card dash-card" href="<?php echo h(PUBLIC_URL . '/suppliers.php'); ?>">
            <div class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            </div>
            <h2>Supplier analytics</h2>
            <p>Supplier concentration, supplier+VUC slices, share of spend.</p>
            <span class="btn btn-ghost">Suppliers →</span>
        </a>
        <a class="card dash-card" href="<?php echo h(PUBLIC_URL . '/geography.php'); ?>">
            <div class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
            </div>
            <h2>Geographic analytics</h2>
            <p>VUC, okres, obec views from <code>dim_supplier</code> aligned to purchase facts.</p>
            <span class="btn btn-ghost">Geography →</span>
        </a>
        <a class="card dash-card" href="<?php echo h(PUBLIC_URL . '/external.php'); ?>">
            <div class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/><circle cx="12" cy="12" r="3"/></svg>
            </div>
            <h2>External factors</h2>
            <p>FX, gold/commodities, news keyword signals vs revenue.</p>
            <span class="btn btn-ghost">External →</span>
        </a>
        <a class="card dash-card card-accent" href="<?php echo h(PUBLIC_URL . '/economic.php'); ?>">
            <div class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
            </div>
            <h2>Economic overview</h2>
            <p>Revenue vs purchases, staff, operating costs — profit &amp; profitability by year.</p>
            <span class="btn btn-primary">Open overview →</span>
        </a>
        <a class="card dash-card" href="<?php echo h(PUBLIC_URL . '/inputs_outputs.php'); ?>">
            <div class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
            </div>
            <h2>Inputs &amp; outputs</h2>
            <p>Schema narrative: raw → dimensions → facts → dashboards.</p>
            <span class="btn btn-ghost">Documentation →</span>
        </a>
    </div>
</div>

<section class="section muted">
    <div class="container prose">
        <h2>Technical summary</h2>
        <p>
            <strong>Backend:</strong> PHP&nbsp;8+, PDO prepared statements, whitelist SQL builder in
            <code>includes/functions.php</code>. <strong>Frontend:</strong> semantic HTML5, custom CSS, vanilla JS,
            Chart.js&nbsp;4 from CDN. <strong>New schema:</strong> <code>raw_purchases</code>,
            <code>dim_supplier</code>, <code>fact_purchases_daily</code> drive supplier &amp; purchase analytics.
        </p>
    </div>
</section>

<section class="section" id="contact">
    <div class="container">
        <h2>Project info</h2>
        <ul class="info-list">
            <li><strong>Company:</strong> CompParts, s. r. o.</li>
            <li><strong>Course:</strong> DBS II / DT-II</li>
            <li><strong>Student:</strong> Oleksandr Lukanynets</li>
            <li><strong>Year:</strong> 2026</li>
            <li><strong>Credentials:</strong> <code>public/config/config.php</code> — set <code>DB_NAME</code>, <code>DB_USER</code>, <code>DB_PASS</code></li>
        </ul>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
