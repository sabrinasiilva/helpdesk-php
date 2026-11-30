<?php
require __DIR__ . '/../src/bootstrap.php';

$eu = exigir_login();
$tecnico = eh_tecnico();

$status = campo($_GET, 'status');
$prioridade = campo($_GET, 'prioridade');
$busca = campo($_GET, 'busca');
$soMeus = $tecnico && campo($_GET, 'meus') === '1';

$where = [];
$params = [];

if (!$tecnico) {
    $where[] = 'c.solicitante_id = ?';
    $params[] = $eu['id'];
}
if ($soMeus) {
    $where[] = 'c.tecnico_id = ?';
    $params[] = $eu['id'];
}
if (isset(STATUS[$status])) {
    $where[] = 'c.status = ?';
    $params[] = $status;
}
if (isset(PRIORIDADES[$prioridade])) {
    $where[] = 'c.prioridade = ?';
    $params[] = $prioridade;
}
if ($busca !== '') {
    $where[] = '(c.titulo LIKE ? OR c.descricao LIKE ?)';
    $params[] = "%$busca%";
    $params[] = "%$busca%";
}

$sql = 'SELECT c.id, c.titulo, c.categoria, c.prioridade, c.status, c.criado_em,
               s.nome AS solicitante, t.nome AS tecnico
          FROM chamados c
          JOIN usuarios s ON s.id = c.solicitante_id
     LEFT JOIN usuarios t ON t.id = c.tecnico_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . " ORDER BY c.status = 'resolvido', FIELD(c.prioridade, 'alta', 'media', 'baixa'), c.criado_em DESC";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$chamados = $stmt->fetchAll();

$resumo = null;
if ($tecnico) {
    $resumo = db()->query(
        "SELECT SUM(status = 'aberto')       AS abertos,
                SUM(status = 'em_andamento') AS em_andamento,
                SUM(status = 'resolvido')    AS resolvidos,
                ROUND(AVG(CASE WHEN status = 'resolvido'
                               THEN TIMESTAMPDIFF(MINUTE, criado_em, resolvido_em) END) / 60, 1) AS horas_media
           FROM chamados"
    )->fetch();
}

$titulo = 'Chamados';
require __DIR__ . '/../src/views/cabecalho.php';
?>
<div class="pagina-topo">
    <div>
        <h1><?= $tecnico ? 'Todos os chamados' : 'Meus chamados' ?></h1>
        <p class="sub"><?= count($chamados) === 1 ? '1 chamado' : count($chamados) . ' chamados' ?></p>
    </div>
    <a class="botao" href="novo.php">Novo chamado</a>
</div>

<?php if ($resumo): ?>
    <dl class="numeros">
        <div><dt>Abertos</dt><dd><?= (int) $resumo['abertos'] ?></dd></div>
        <div><dt>Em andamento</dt><dd><?= (int) $resumo['em_andamento'] ?></dd></div>
        <div><dt>Resolvidos</dt><dd><?= (int) $resumo['resolvidos'] ?></dd></div>
        <div><dt>Tempo médio de resolução</dt><dd><?= $resumo['horas_media'] !== null ? e(str_replace('.', ',', (string) $resumo['horas_media'])) . ' h' : '—' ?></dd></div>
    </dl>
<?php endif; ?>

<form method="get" class="filtros">
    <input type="search" name="busca" value="<?= e($busca) ?>" placeholder="Buscar" aria-label="Buscar no título ou descrição">
    <select name="status" aria-label="Status">
        <option value="">Status</option>
        <?php foreach (STATUS as $valor => $nome): ?>
            <option value="<?= $valor ?>" <?= $status === $valor ? 'selected' : '' ?>><?= $nome ?></option>
        <?php endforeach; ?>
    </select>
    <select name="prioridade" aria-label="Prioridade">
        <option value="">Prioridade</option>
        <?php foreach (PRIORIDADES as $valor => $nome): ?>
            <option value="<?= $valor ?>" <?= $prioridade === $valor ? 'selected' : '' ?>><?= $nome ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($tecnico): ?>
        <label class="check"><input type="checkbox" name="meus" value="1" <?= $soMeus ? 'checked' : '' ?>> Só os meus</label>
    <?php endif; ?>
    <button type="submit" class="botao secundario">Filtrar</button>
    <?php if ($status !== '' || $prioridade !== '' || $busca !== '' || $soMeus): ?>
        <a href="index.php" class="limpar">Limpar</a>
    <?php endif; ?>
</form>

<?php if (!$chamados): ?>
    <p class="vazio">Nenhum chamado por aqui.</p>
<?php else: ?>
    <div class="tabela-borda">
        <table class="tabela">
            <thead>
                <tr>
                    <th class="col-id">#</th>
                    <th>Chamado</th>
                    <th>Prioridade</th>
                    <th>Status</th>
                    <th>Técnico</th>
                    <th>Aberto em</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($chamados as $c): ?>
                <tr>
                    <td class="col-id"><?= (int) $c['id'] ?></td>
                    <td>
                        <a class="titulo-chamado" href="chamado.php?id=<?= (int) $c['id'] ?>"><?= e($c['titulo']) ?></a>
                        <span class="sub">
                            <?= e(CATEGORIAS[$c['categoria']] ?? $c['categoria']) ?>
                            <?php if ($tecnico): ?>· <?= e($c['solicitante']) ?><?php endif; ?>
                        </span>
                    </td>
                    <td><?= etiqueta($c['prioridade'], PRIORIDADES) ?></td>
                    <td><?= etiqueta($c['status'], STATUS) ?></td>
                    <td><?= $c['tecnico'] ? e($c['tecnico']) : '<span class="nota">—</span>' ?></td>
                    <td class="data"><?= data_br($c['criado_em']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../src/views/rodape.php'; ?>
