<?php /** @var string $title */ ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?> · BetTracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Geist+Mono:wght@400;500&family=Instrument+Serif:ital@0;1&display=swap">
    <link rel="stylesheet" href="assets/app.css">
    <script src="assets/auth.js" defer></script>
</head>
<body>
<div class="auth">
    <section class="auth-panel">
        <a class="brand" href="login.php"><svg class="icon"><use href="assets/icons.svg#mark"/></svg><span class="brand-name">Bet<em>tracker</em></span></a>
        <div class="auth-card">
