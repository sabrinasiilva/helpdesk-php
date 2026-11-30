<?php
// Popula o banco com usuários e chamados de exemplo.
// Rode depois do schema.sql:  php database/seed.php

if (PHP_SAPI !== 'cli') {
    exit("Rode pelo terminal: php database/seed.php\n");
}

date_default_timezone_set('America/Sao_Paulo');
require __DIR__ . '/../src/db.php';

$pdo = db();

if ((int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0) {
    exit("O banco já tem dados. Nada foi alterado.\n");
}

$pdo->beginTransaction();

$novoUsuario = $pdo->prepare('INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (?, ?, ?, ?)');
$ids = [];
foreach ([
    ['tecnico', 'Carla Técnica', 'tecnico@helpdesk.local', 'tecnico123', 'tecnico'],
    ['ana',     'Ana Souza',     'ana@helpdesk.local',     'usuario123', 'usuario'],
    ['bruno',   'Bruno Lima',    'bruno@helpdesk.local',   'usuario123', 'usuario'],
] as [$chave, $nome, $email, $senha, $perfil]) {
    $novoUsuario->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $perfil]);
    $ids[$chave] = (int) $pdo->lastInsertId();
}

$novoChamado = $pdo->prepare(
    'INSERT INTO chamados (titulo, descricao, categoria, prioridade, status, solicitante_id, tecnico_id, criado_em, resolvido_em)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$novoComentario = $pdo->prepare(
    'INSERT INTO comentarios (chamado_id, autor_id, texto, tipo, criado_em) VALUES (?, ?, ?, ?, ?)'
);

$chamados = [
    [
        'Não consigo acessar o sistema de ponto',
        "Desde hoje cedo aparece \"usuário bloqueado\" quando tento entrar.\nJá tentei redefinir a senha e não chegou e-mail.",
        'acesso', 'alta', 'resolvido', 'ana', 'tecnico', '-3 days', '-3 days +2 hours',
        [
            ['tecnico', 'Carla Técnica assumiu o chamado.', 'sistema', '-3 days +20 minutes'],
            ['tecnico', 'O usuário foi bloqueado após 5 tentativas. Desbloqueei e reenviei o link de senha.', 'comentario', '-3 days +1 hour'],
            ['ana', 'Funcionou, obrigada!', 'comentario', '-3 days +2 hours'],
            ['tecnico', 'Status alterado de "Em andamento" para "Resolvido".', 'sistema', '-3 days +2 hours'],
        ],
    ],
    [
        'Relatório de horas extras saindo com total zerado',
        'O relatório mensal de horas extras mostra 0h para todo o setor financeiro, mas no espelho de ponto as horas aparecem.',
        'sistema', 'alta', 'em_andamento', 'bruno', 'tecnico', '-1 day', null,
        [
            ['tecnico', 'Carla Técnica assumiu o chamado.', 'sistema', '-1 day +30 minutes'],
            ['tecnico', 'Consegui reproduzir. O filtro do relatório está ignorando quem mudou de setor no mês. Investigando.', 'comentario', '-1 day +3 hours'],
        ],
    ],
    [
        'Mouse com defeito',
        'O botão esquerdo do mouse falha às vezes, preciso clicar várias vezes.',
        'hardware', 'baixa', 'aberto', 'ana', null, '-2 hours', null,
        [],
    ],
];

foreach ($chamados as [$titulo, $descricao, $categoria, $prioridade, $status, $solicitante, $tecnico, $criado, $resolvido, $comentarios]) {
    $novoChamado->execute([
        $titulo, $descricao, $categoria, $prioridade, $status,
        $ids[$solicitante],
        $tecnico ? $ids[$tecnico] : null,
        date('Y-m-d H:i:s', strtotime($criado)),
        $resolvido ? date('Y-m-d H:i:s', strtotime($resolvido)) : null,
    ]);
    $chamadoId = (int) $pdo->lastInsertId();

    foreach ($comentarios as [$autor, $texto, $tipo, $quando]) {
        $novoComentario->execute([$chamadoId, $ids[$autor], $texto, $tipo, date('Y-m-d H:i:s', strtotime($quando))]);
    }
}

$pdo->commit();

echo "Pronto! Usuários de teste:\n";
echo "  técnico: tecnico@helpdesk.local / tecnico123\n";
echo "  usuária: ana@helpdesk.local / usuario123\n";
echo "  usuário: bruno@helpdesk.local / usuario123\n";
