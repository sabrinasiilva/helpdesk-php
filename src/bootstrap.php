<?php
// Incluído no topo de toda página: abre a sessão e carrega as funções.

date_default_timezone_set('America/Sao_Paulo');

session_start([
    'cookie_httponly' => true,   // JavaScript não lê o cookie de sessão
    'cookie_samesite' => 'Lax',
]);

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
