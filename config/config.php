<?php
// config/config.php — Lê um ajuste: variável de ambiente > config/env.php > padrão

declare(strict_types=1);

// Servidores (InfinityFree, XAMPP) vêm em fusos diferentes; o app é usado no Brasil
date_default_timezone_set('America/Sao_Paulo');

function config(string $key, string $default = ''): string
{
    static $env;
    $env ??= is_file(__DIR__ . '/env.php') ? require __DIR__ . '/env.php' : [];
    return (string)(getenv($key) ?: ($env[$key] ?? $default));
}
