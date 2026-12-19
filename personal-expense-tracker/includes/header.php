<?php
require_once __DIR__ . '/helpers.php';

$pageTitle = $pageTitle ?? 'Personal Expense Tracker';
$basePath = $basePath ?? '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <title><?= e($pageTitle) ?> | Expense Tracker</title>

    <link rel="stylesheet" href="<?= $basePath ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= $basePath ?>assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= $basePath ?>assets/css/responsive.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body data-base="<?= e($basePath) ?>">
<div class="sidebar-backdrop" id="sidebar-backdrop"></div>
