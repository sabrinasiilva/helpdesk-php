<?php

const STATUS = [
    'aberto'       => 'Aberto',
    'em_andamento' => 'Em andamento',
    'resolvido'    => 'Resolvido',
];

const PRIORIDADES = [
    'baixa' => 'Baixa',
    'media' => 'Média',
    'alta'  => 'Alta',
];

const CATEGORIAS = [
    'acesso'   => 'Acesso / senha',
    'sistema'  => 'Erro no sistema',
    'hardware' => 'Equipamento',
    'outro'    => 'Outro',
];

function e(mixed $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function campo(array $origem, string $nome): string
{
    $valor = $origem[$nome] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

function redirecionar(string $url): never
{
    header("Location: $url");
    exit;
}

function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'msg' => $mensagem];
}

function pegar_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verificar_csrf(): void
{
    if (!hash_equals(csrf_token(), campo($_POST, 'csrf'))) {
        http_response_code(400);
        exit('Requisição inválida. Volte e tente de novo.');
    }
}

function data_br(?string $data): string
{
    return $data ? date('d/m/Y H:i', strtotime($data)) : '—';
}

function etiqueta(string $valor, array $nomes): string
{
    return '<span class="etiqueta etiqueta-' . e($valor) . '">' . e($nomes[$valor] ?? $valor) . '</span>';
}
