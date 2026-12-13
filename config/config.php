<?php
// config/config.php — Lê um ajuste: variável de ambiente > config/env.php > padrão

declare(strict_types=1);

function config(string $key, string $default = ''): string
{
    static $env;
    $env ??= is_file(__DIR__ . '/env.php') ? require __DIR__ . '/env.php' : [];
    return (string)(getenv($key) ?: ($env[$key] ?? $default));
}
