<?php
// Conexão única com o MySQL via PDO, criada na primeira vez que alguém chama db().

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $c = (require __DIR__ . '/../config/config.php')['db'];
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";

        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erro de SQL vira exceção
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // linhas como array associativo
            PDO::ATTR_EMULATE_PREPARES   => false,                  // prepared statements reais
        ]);
    }

    return $pdo;
}
