<?php
/**
 * Common HTML head and top navigation (BI dashboard style).
 * Expects $pageTitle (string) and optional $activeNav.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'CompParts';
$activeNav = $activeNav ?? '';

$nav = [
    ['id' => 'home', 'label' => 'Home', 'href' => PUBLIC_URL . '/index.php'],
    ['id' => 'inputs', 'label' => 'Inputs / outputs', 'href' => PUBLIC_URL . '/inputs_outputs.php'],
    ['id' => 'sales', 'label' => 'Sales', 'href' => PUBLIC_URL . '/sales.php'],
    ['id' => 'purchases', 'label' => 'Purchases', 'href' => PUBLIC_URL . '/purchases.php'],
    ['id' => 'suppliers', 'label' => 'Suppliers', 'href' => PUBLIC_URL . '/suppliers.php'],
    ['id' => 'geography', 'label' => 'Geography', 'href' => PUBLIC_URL . '/geography.php'],
    ['id' => 'external', 'label' => 'External factors', 'href' => PUBLIC_URL . '/external.php'],
    ['id' => 'economic', 'label' => 'Economic overview', 'href' => PUBLIC_URL . '/economic.php'],
    ['id' => 'analytics', 'label' => 'OLAP explorer', 'href' => PUBLIC_URL . '/analytics.php'],
];

?><!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($pageTitle); ?> | CompParts BI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo h(ASSETS_URL . '/css/style.css'); ?>">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="site-header">
    <div class="header-bar">
        <div class="container header-inner">
            <a class="logo" href="<?php echo h(PUBLIC_URL . '/index.php'); ?>">
                <span class="logo-mark" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect width="32" height="32" rx="8" fill="url(#g)"/>
                        <path d="M8 22V10l4 6 4-6v12" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <defs><linearGradient id="g" x1="0" y1="0" x2="32" y2="32">
                            <stop stop-color="#4f6ef7"/><stop offset="1" stop-color="#7c3aed"/>
                        </linearGradient></defs>
                    </svg>
                </span>
                <span class="logo-text">CompParts <span class="logo-badge">BI</span></span>
            </a>
            <button type="button" class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="mainNav" aria-label="Open menu">
                <span></span><span></span><span></span>
            </button>
            <nav class="main-nav" id="mainNav" aria-label="Main navigation">
                <?php foreach ($nav as $item): ?>
                    <a class="nav-link<?php echo $activeNav === $item['id'] ? ' active' : ''; ?>"
                       href="<?php echo h($item['href']); ?>"><?php echo h($item['label']); ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>
</header>
<main class="main-content" id="main-content">
