<?php
// Topo de todas as páginas. Antes de incluir, a página define $titulo.
$logado = usuario();
$aviso = pegar_flash();
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo ?? 'Helpdesk') ?> · Helpdesk</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topo">
    <a class="marca" href="index.php">Helpdesk</a>
    <?php if ($logado): ?>
        <nav>
            <a href="index.php">Chamados</a>
            <a href="novo.php">Novo chamado</a>
        </nav>
        <div class="quem">
            <span><?= e($logado['nome']) ?> <small><?= $logado['perfil'] === 'tecnico' ? 'técnico' : 'usuário' ?></small></span>
            <form method="post" action="logout.php">
                <?= csrf_campo() ?>
                <button type="submit" class="botao-link">Sair</button>
            </form>
        </div>
    <?php endif; ?>
</header>
<main>
<?php if ($aviso): ?>
    <div class="aviso aviso-<?= e($aviso['tipo']) ?>"><?= e($aviso['msg']) ?></div>
<?php endif; ?>
