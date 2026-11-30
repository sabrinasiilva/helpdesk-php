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

// Grava uma linha no histórico do chamado.
function registrar(int $chamadoId, int $autorId, string $texto, string $tipo = 'comentario'): void
{
    $stmt = db()->prepare('INSERT INTO comentarios (chamado_id, autor_id, texto, tipo) VALUES (?, ?, ?, ?)');
    $stmt->execute([$chamadoId, $autorId, $texto, $tipo]);
}

$chamado = buscar_chamado($id);
$souSolicitante = $chamado && (int) $chamado['solicitante_id'] === $eu['id'];

// Usuário comum só abre os próprios chamados. Para os outros, finge que não existe.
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
        // Transação: o UPDATE e o registro no histórico acontecem juntos ou nenhum acontece.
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

    // Padrão POST-redirect-GET: recarregar a página não reenvia o formulário.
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
<p><a href="index.php" class="nota">&larr; Voltar para a lista</a></p>

<section class="caixa">
    <div class="titulo-linha">
        <h1>#<?= $id ?> · <?= e($chamado['titulo']) ?></h1>
        <div><?= etiqueta($chamado['prioridade'], PRIORIDADES) ?> <?= etiqueta($chamado['status'], STATUS) ?></div>
    </div>

    <dl class="detalhes">
        <dt>Solicitante</dt><dd><?= e($chamado['solicitante']) ?> (<?= e($chamado['solicitante_email']) ?>)</dd>
        <dt>Categoria</dt><dd><?= e(CATEGORIAS[$chamado['categoria']] ?? $chamado['categoria']) ?></dd>
        <dt>Técnico</dt><dd><?= $chamado['tecnico'] ? e($chamado['tecnico']) : 'Ainda não atribuído' ?></dd>
        <dt>Aberto em</dt><dd><?= data_br($chamado['criado_em']) ?></dd>
        <dt>Resolvido em</dt><dd><?= data_br($chamado['resolvido_em']) ?></dd>
    </dl>

    <div class="descricao"><?= nl2br(e($chamado['descricao'])) ?></div>

    <div class="acoes">
        <?php if ($tecnico && (int) $chamado['tecnico_id'] !== $eu['id']): ?>
            <form method="post">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="assumir">
                <button type="submit" class="botao">Assumir chamado</button>
            </form>
        <?php endif; ?>

        <?php if ($tecnico): ?>
            <form method="post" class="em-linha">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="status">
                <select name="status">
                    <?php foreach (STATUS as $valor => $nome): ?>
                        <option value="<?= $valor ?>" <?= $chamado['status'] === $valor ? 'selected' : '' ?>><?= $nome ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="botao secundario">Mudar status</button>
            </form>
        <?php endif; ?>

        <?php if ($souSolicitante && $chamado['status'] === 'resolvido'): ?>
            <form method="post">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="reabrir">
                <button type="submit" class="botao secundario">O problema voltou? Reabrir</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<section class="caixa">
    <h2>Histórico</h2>
    <?php if (!$historico): ?>
        <p class="nota">Nenhuma atualização ainda.</p>
    <?php endif; ?>
    <ol class="historico">
        <?php foreach ($historico as $item): ?>
            <li class="<?= $item['tipo'] === 'sistema' ? 'sistema' : '' ?>">
                <div class="meta">
                    <strong><?= e($item['nome']) ?></strong>
                    <?= $item['perfil'] === 'tecnico' ? '<small>técnico</small>' : '' ?>
                    · <?= data_br($item['criado_em']) ?>
                </div>
                <div><?= nl2br(e($item['texto'])) ?></div>
            </li>
        <?php endforeach; ?>
    </ol>

    <form method="post" class="formulario">
        <?= csrf_campo() ?>
        <input type="hidden" name="acao" value="comentar">
        <label>Adicionar comentário
            <textarea name="texto" rows="3" required></textarea>
        </label>
        <button type="submit" class="botao">Enviar</button>
    </form>
</section>
<?php require __DIR__ . '/../src/views/rodape.php'; ?>
