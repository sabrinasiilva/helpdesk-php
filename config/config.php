<?php
// Configuração do banco. Os valores padrão funcionam com o XAMPP (usuário root sem senha).
// Para outro ambiente, defina as variáveis DB_HOST, DB_PORT, DB_NAME, DB_USER e DB_PASS.

return [
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'helpdesk',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    ],
];
