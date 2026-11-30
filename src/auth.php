<?php
// Login, logout e controle de acesso.

function usuario(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function eh_tecnico(): bool
{
    return (usuario()['perfil'] ?? '') === 'tecnico';
}

// Chame no topo de toda página que precisa de login.
function exigir_login(): array
{
    $usuario = usuario();
    if ($usuario === null) {
        flash('erro', 'Faça login para continuar.');
        redirecionar('login.php');
    }
    return $usuario;
}

function entrar(string $email, string $senha): bool
{
    $stmt = db()->prepare('SELECT id, nome, email, senha_hash, perfil FROM usuarios WHERE email = ?');
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($senha, $usuario['senha_hash'])) {
        return false;
    }

    session_regenerate_id(true); // novo id de sessão após o login (evita session fixation)
    unset($usuario['senha_hash']);
    $usuario['id'] = (int) $usuario['id'];
    $_SESSION['usuario'] = $usuario;

    return true;
}

function sair(): void
{
    $_SESSION = [];
    session_destroy();
}
