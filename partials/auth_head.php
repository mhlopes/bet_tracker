<?php /** @var string $title */ ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f0e0c">
    <meta name="color-scheme" content="dark">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="BetTracker">
    <link rel="manifest" href="<?= manifestUrl() ?>">
    <link rel="apple-touch-icon" href="assets/apple-touch-icon.png">
    <title><?= htmlspecialchars($title) ?> · BetTracker</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('assets/app.css') ?>">
    <script src="<?= asset('assets/auth.js') ?>" defer></script>
</head>
<body>
<div class="auth">
    <section class="auth-panel">
        <a class="brand" href="login.php"><svg class="icon"><use href="assets/icons.svg#mark"/></svg><span class="brand-name">Bet<em>tracker</em></span></a>
        <div class="auth-card">
