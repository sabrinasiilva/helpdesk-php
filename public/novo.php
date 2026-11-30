<?php
require __DIR__ . '/../src/bootstrap.php';

$eu = exigir_login();

$dados = ['titulo' => '', 'descricao' => '', 'categoria' => 'sistema', 'prioridade' => 'media'];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    foreach (array_keys($dados) as $chave) {
        $dados[$chave] = campo($_POST, $chave);
    }

    $tamanhoTitulo = mb_strlen($dados['titulo']);
    if ($tamanhoTitulo < 5 || $tamanhoTitulo > 150) {
        $erros[] = 'O título precisa ter entre 5 e 150 caracteres.';
    }
    if (mb_strlen($dados['descricao']) < 10) {
        $erros[] = 'Descreva o problema com pelo menos 10 caracteres.';
    }
    if (!isset(CATEGORIAS[$dados['categoria']])) {
        $erros[] = 'Escolha uma categoria válida.';
    }
    if (!isset(PRIORIDADES[$dados['prioridade']])) {
        $erros[] = 'Escolha uma prioridade válida.';
    }

    if (!$erros) {
        $stmt = db()->prepare(
            'INSERT INTO chamados (titulo, descricao, categoria, prioridade, solicitante_id)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$dados['titulo'], $dados['descricao'], $dados['categoria'], $dados['prioridade'], $eu['id']]);
        $id = (int) db()->lastInsertId();

        flash('ok', "Chamado #$id aberto. Você pode acompanhar por aqui.");
        redirecionar("chamado.php?id=$id");
    }
}

$titulo = 'Novo chamado';
require __DIR__ . '/../src/views/cabecalho.php';
?>
<a href="index.php" class="voltar">&larr; Chamados</a>
<section class="caixa media">
    <h1>Novo chamado</h1>
    <p class="sub">Quanto mais detalhes, mais rápido o atendimento.</p>
    <?php if ($erros): ?>
        <ul class="aviso aviso-erro"><?php foreach ($erros as $erro): ?><li><?= e($erro) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="post" class="formulario">
        <?= csrf_campo() ?>
        <label>Título
            <input type="text" name="titulo" value="<?= e($dados['titulo']) ?>" maxlength="150"
                   placeholder="Ex.: Não consigo acessar o sistema de ponto" required>
        </label>
        <label>Descrição
            <textarea name="descricao" rows="6" required
                      placeholder="O que aconteceu, desde quando, e qual mensagem de erro aparece."><?= e($dados['descricao']) ?></textarea>
        </label>
        <div class="lado-a-lado">
            <label>Categoria
                <select name="categoria">
                    <?php foreach (CATEGORIAS as $valor => $nome): ?>
                        <option value="<?= $valor ?>" <?= $dados['categoria'] === $valor ? 'selected' : '' ?>><?= $nome ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Prioridade
                <select name="prioridade">
                    <?php foreach (PRIORIDADES as $valor => $nome): ?>
                        <option value="<?= $valor ?>" <?= $dados['prioridade'] === $valor ? 'selected' : '' ?>><?= $nome ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <button type="submit" class="botao">Abrir chamado</button>
    </form>
</section>
<?php require __DIR__ . '/../src/views/rodape.php'; ?>
