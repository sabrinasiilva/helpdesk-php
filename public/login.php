<?php
require __DIR__ . '/../src/bootstrap.php';

if (usuario()) {
    redirecionar('index.php');
}

$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $email = campo($_POST, 'email');
    $senha = campo($_POST, 'senha');

    if (entrar($email, $senha)) {
        redirecionar('index.php');
    }

    flash('erro', 'E-mail ou senha incorretos.');
    redirecionar('login.php');
}

$titulo = 'Entrar';
require __DIR__ . '/../src/views/cabecalho.php';
?>
<section class="caixa estreita">
    <h1>Entrar</h1>
    <p class="sub">Acesse para abrir e acompanhar seus chamados.</p>
    <form method="post" class="formulario">
        <?= csrf_campo() ?>
        <label>E-mail
            <input type="email" name="email" value="<?= e($email) ?>" required autofocus>
        </label>
        <label>Senha
            <input type="password" name="senha" required>
        </label>
        <button type="submit" class="botao">Entrar</button>
    </form>
    <p class="nota">Não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
</section>
<?php require __DIR__ . '/../src/views/rodape.php'; ?>
