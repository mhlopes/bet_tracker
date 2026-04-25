<?php
// ============================================================
// config/database.php — Conexão PDO Singleton (v2)
// ============================================================

declare(strict_types=1);

class Database
{
    private static ?PDO $instance = null;

    // ⚠️  Altere para suas credenciais locais
    private const HOST    = 'localhost';
private const DBNAME  = 'bet_tracker';
private const USER    = 'root';
private const PASS    = '';
private const CHARSET = 'utf8mb4';

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                self::HOST, self::DBNAME, self::CHARSET
            );
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
            ];
            try {
                self::$instance = new PDO($dsn, self::USER, self::PASS, $options);
            } catch (PDOException $e) {
                $isApi = str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/');
                if ($isApi) {
                    header('Content-Type: application/json');
                    http_response_code(500);
                    echo json_encode(['error' => 'Falha na conexão com o banco de dados.']);
                } else {
                    http_response_code(500);
                    echo '<h1>Erro de conexão com o banco de dados.</h1>';
                }
                exit;
            }
        }
        return self::$instance;
    }

    private function __construct() {}
    private function __clone()   {}
}
