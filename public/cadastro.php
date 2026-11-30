<?php
require __DIR__ . '/../src/bootstrap.php';

if (usuario()) {
    redirecionar('index.php');
}

$nome = '';
$email = '';
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $nome = campo($_POST, 'nome');
    $email = campo($_POST, 'email');
    $senha = campo($_POST, 'senha');
    $confirmacao = campo($_POST, 'confirmacao');

    if (mb_strlen($nome) < 3) {
        $erros[] = 'Informe seu nome.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'E-mail inválido.';
    }
    if (mb_strlen($senha) < 6) {
        $erros[] = 'A senha precisa ter pelo menos 6 caracteres.';
    }
    if ($senha !== $confirmacao) {
        $erros[] = 'As senhas não conferem.';
    }

    if (!$erros) {
        $stmt = db()->prepare('SELECT 1 FROM usuarios WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $erros[] = 'Já existe uma conta com esse e-mail.';
        }
    }

    if (!$erros) {
        // Todo cadastro pelo site é de usuário comum. Técnicos são criados pelo seed ou direto no banco.
        $stmt = db()->prepare('INSERT INTO usuarios (nome, email, senha_hash) VALUES (?, ?, ?)');
        $stmt->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);

        entrar($email, $senha);
        flash('ok', 'Conta criada. Bem-vindo(a)!');
        redirecionar('index.php');
    }
}

$titulo = 'Cadastro';
require __DIR__ . '/../src/views/cabecalho.php';
?>
<section class="caixa estreita">
    <h1>Criar conta</h1>
    <?php if ($erros): ?>
        <ul class="aviso aviso-erro"><?php foreach ($erros as $erro): ?><li><?= e($erro) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="post" class="formulario">
        <?= csrf_campo() ?>
        <label>Nome
            <input type="text" name="nome" value="<?= e($nome) ?>" maxlength="100" required>
        </label>
        <label>E-mail
            <input type="email" name="email" value="<?= e($email) ?>" maxlength="150" required>
        </label>
        <label>Senha
            <input type="password" name="senha" minlength="6" required>
        </label>
        <label>Confirme a senha
            <input type="password" name="confirmacao" minlength="6" required>
        </label>
        <button type="submit" class="botao">Criar conta</button>
    </form>
    <p class="nota">Já tem conta? <a href="login.php">Entrar</a></p>
</section>
<?php require __DIR__ . '/../src/views/rodape.php'; ?>
