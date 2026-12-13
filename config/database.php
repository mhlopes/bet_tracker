<?php
// ============================================================
// config/database.php — Conexão PDO Singleton
// Credenciais: DB_HOST/DB_NAME/DB_USER/DB_PASS via config() (env ou config/env.php)
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config.php';

class Database
{
    private static ?PDO $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance !== null) return self::$instance;

        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', config('DB_HOST'), config('DB_NAME'));
        try {
            self::$instance = new PDO($dsn, config('DB_USER'), config('DB_PASS'), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
            ]);
            // Mesmo fuso do PHP (config.php): CURDATE()/NOW() do banco batem com o dia no Brasil
            self::$instance->exec("SET time_zone = '" . date('P') . "'");
        } catch (PDOException $e) {
            error_log('[bet-tracker] DB: ' . $e->getMessage());
            http_response_code(500);
            echo str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')
                ? json_encode(['error' => 'Falha na conexão com o banco de dados.'])
                : '<h1>Erro de conexão com o banco de dados.</h1>';
            exit;
        }
        return self::$instance;
    }

    private function __construct() {}
    private function __clone() {}
}
