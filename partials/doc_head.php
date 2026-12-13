<?php /** @var string $title */ /** @var string[] $scripts */ ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f0e0c">
    <meta name="color-scheme" content="dark">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="BetTracker">
    <link rel="manifest" href="manifest.webmanifest">
    <link rel="apple-touch-icon" href="assets/apple-touch-icon.png">
    <title><?= htmlspecialchars($title) ?> · BetTracker</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('assets/app.css') ?>">
    <?php foreach ($scripts ?? [] as $src): ?><script src="<?= htmlspecialchars(asset($src)) ?>" defer></script><?php endforeach; ?>
</head>
<body>
<div class="doc-page">
    <header class="doc-top">
        <a class="brand" href="<?= isAuthenticated() ? 'index.php' : 'login.php' ?>"><svg class="icon"><use href="assets/icons.svg#mark"/></svg><span class="brand-name">Bet<em>tracker</em></span></a>
        <a class="btn btn-ghost btn-sm" href="<?= isAuthenticated() ? 'index.php' : 'login.php' ?>"><?= isAuthenticated() ? 'Abrir o app' : 'Entrar' ?></a>
    </header>
    <main class="doc">
