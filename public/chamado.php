<?php
require __DIR__ . '/../src/bootstrap.php';

$eu = exigir_login();
$tecnico = eh_tecnico();
$id = (int) campo($_GET, 'id');

function buscar_chamado(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT c.*, s.nome AS solicitante, s.email AS solicitante_email, t.nome AS tecnico
           FROM chamados c
           JOIN usuarios s ON s.id = c.solicitante_id
      LEFT JOIN usuarios t ON t.id = c.tecnico_id
          WHERE c.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function registrar(int $chamadoId, int $autorId, string $texto, string $tipo = 'comentario'): void
{
    $stmt = db()->prepare('INSERT INTO comentarios (chamado_id, autor_id, texto, tipo) VALUES (?, ?, ?, ?)');
    $stmt->execute([$chamadoId, $autorId, $texto, $tipo]);
}

$chamado = buscar_chamado($id);
$souSolicitante = $chamado && (int) $chamado['solicitante_id'] === $eu['id'];

if (!$chamado || (!$tecnico && !$souSolicitante)) {
    flash('erro', 'Chamado não encontrado.');
    redirecionar('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $acao = campo($_POST, 'acao');
    $pdo = db();

    if ($acao === 'comentar') {
        $texto = campo($_POST, 'texto');
        if ($texto === '') {
            flash('erro', 'Escreva alguma coisa antes de enviar.');
        } else {
            registrar($id, $eu['id'], $texto);
            flash('ok', 'Comentário adicionado.');
        }
    } elseif ($acao === 'assumir' && $tecnico) {
        $pdo->beginTransaction();
        $pdo->prepare(
            "UPDATE chamados
                SET tecnico_id = ?, status = IF(status = 'aberto', 'em_andamento', status)
              WHERE id = ?"
        )->execute([$eu['id'], $id]);
        registrar($id, $eu['id'], "{$eu['nome']} assumiu o chamado.", 'sistema');
        $pdo->commit();
        flash('ok', 'Chamado atribuído a você.');
    } elseif ($acao === 'status' && $tecnico) {
        $novo = campo($_POST, 'status');
        if (isset(STATUS[$novo]) && $novo !== $chamado['status']) {
            $pdo->beginTransaction();
            $pdo->prepare(
                "UPDATE chamados
                    SET status = ?, resolvido_em = IF(? = 'resolvido', NOW(), NULL)
                  WHERE id = ?"
            )->execute([$novo, $novo, $id]);
            $texto = 'Status alterado de "' . STATUS[$chamado['status']] . '" para "' . STATUS[$novo] . '".';
            registrar($id, $eu['id'], $texto, 'sistema');
            $pdo->commit();
            flash('ok', 'Status atualizado.');
        }
    } elseif ($acao === 'reabrir' && $souSolicitante && $chamado['status'] === 'resolvido') {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE chamados SET status = 'aberto', resolvido_em = NULL WHERE id = ?")->execute([$id]);
        registrar($id, $eu['id'], "{$eu['nome']} reabriu o chamado.", 'sistema');
        $pdo->commit();
        flash('ok', 'Chamado reaberto.');
    }

    redirecionar("chamado.php?id=$id");
}

$stmt = db()->prepare(
    'SELECT cm.texto, cm.tipo, cm.criado_em, u.nome, u.perfil
       FROM comentarios cm
       JOIN usuarios u ON u.id = cm.autor_id
      WHERE cm.chamado_id = ?
   ORDER BY cm.criado_em, cm.id'
);
$stmt->execute([$id]);
$historico = $stmt->fetchAll();

$titulo = "Chamado #$id";
require __DIR__ . '/../src/views/cabecalho.php';
?>
<a href="index.php" class="voltar">&larr; Chamados</a>

<div class="chamado">
    <div class="chamado-principal">
        <header class="chamado-topo">
            <span class="numero">#<?= $id ?></span>
            <h1><?= e($chamado['titulo']) ?></h1>
            <p class="sub">Aberto por <?= e($chamado['solicitante']) ?> em <?= data_br($chamado['criado_em']) ?></p>
        </header>

        <div class="descricao"><?= nl2br(e($chamado['descricao'])) ?></div>

        <section>
            <h2>Histórico</h2>
            <?php if (!$historico): ?>
                <p class="nota">Nenhuma atualização ainda.</p>
            <?php else: ?>
                <ol class="historico">
                    <?php foreach ($historico as $item): ?>
                        <?php if ($item['tipo'] === 'sistema'): ?>
                            <li class="evento">
                                <?= e($item['texto']) ?> <time><?= data_br($item['criado_em']) ?></time>
                            </li>
                        <?php else: ?>
                            <li class="comentario">
                                <div class="meta">
                                    <strong><?= e($item['nome']) ?></strong>
                                    <?php if ($item['perfil'] === 'tecnico'): ?><span class="papel">técnico</span><?php endif; ?>
                                    <time><?= data_br($item['criado_em']) ?></time>
                                </div>
                                <p><?= nl2br(e($item['texto'])) ?></p>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

            <form method="post" class="formulario responder">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="comentar">
                <textarea name="texto" rows="3" placeholder="Escreva um comentário" aria-label="Comentário" required></textarea>
                <div><button type="submit" class="botao">Comentar</button></div>
            </form>
        </section>
    </div>

    <aside class="chamado-lateral">
        <dl class="detalhes">
            <dt>Status</dt><dd><?= etiqueta($chamado['status'], STATUS) ?></dd>
            <dt>Prioridade</dt><dd><?= etiqueta($chamado['prioridade'], PRIORIDADES) ?></dd>
            <dt>Categoria</dt><dd><?= e(CATEGORIAS[$chamado['categoria']] ?? $chamado['categoria']) ?></dd>
            <dt>Técnico</dt><dd><?= $chamado['tecnico'] ? e($chamado['tecnico']) : '<span class="nota">Ninguém ainda</span>' ?></dd>
            <dt>Solicitante</dt><dd><?= e($chamado['solicitante']) ?><br><span class="nota"><?= e($chamado['solicitante_email']) ?></span></dd>
            <dt>Resolvido em</dt><dd><?= data_br($chamado['resolvido_em']) ?></dd>
        </dl>

        <?php if ($tecnico): ?>
            <div class="acoes">
                <?php if ((int) $chamado['tecnico_id'] !== $eu['id']): ?>
                    <form method="post">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="assumir">
                        <button type="submit" class="botao inteiro">Assumir chamado</button>
                    </form>
                <?php endif; ?>
                <form method="post" class="em-linha">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="status">
                    <select name="status" aria-label="Novo status">
                        <?php foreach (STATUS as $valor => $nome): ?>
                            <option value="<?= $valor ?>" <?= $chamado['status'] === $valor ? 'selected' : '' ?>><?= $nome ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="botao secundario">Salvar</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($souSolicitante && $chamado['status'] === 'resolvido'): ?>
            <div class="acoes">
                <p class="nota">O problema voltou?</p>
                <form method="post">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="reabrir">
                    <button type="submit" class="botao secundario inteiro">Reabrir chamado</button>
                </form>
            </div>
        <?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/../src/views/rodape.php'; ?>
