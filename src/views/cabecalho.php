<?php
$logado = usuario();
$aviso = pegar_flash();
$atual = basename($_SERVER['SCRIPT_NAME']);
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
<div class="topo-conteudo">
    <a class="marca" href="index.php">Helpdesk</a>
    <?php if ($logado): ?>
        <nav>
            <a href="index.php" class="<?= in_array($atual, ['index.php', 'chamado.php'], true) ? 'ativo' : '' ?>">Chamados</a>
            <a href="novo.php" class="<?= $atual === 'novo.php' ? 'ativo' : '' ?>">Novo chamado</a>
        </nav>
        <div class="quem">
            <span class="nome">
                <?= e($logado['nome']) ?>
                <?php if ($logado['perfil'] === 'tecnico'): ?><span class="papel">técnico</span><?php endif; ?>
            </span>
            <form method="post" action="logout.php">
                <?= csrf_campo() ?>
                <button type="submit" class="botao-link">Sair</button>
            </form>
        </div>
    <?php endif; ?>
</div>
</header>
<main>
<?php if ($aviso): ?>
    <div class="aviso aviso-<?= e($aviso['tipo']) ?>"><?= e($aviso['msg']) ?></div>
<?php endif; ?>
