<?php
require __DIR__ . '/../src/bootstrap.php';

$eu = exigir_login();
$tecnico = eh_tecnico();

// Filtros vindos da URL (?status=aberto&prioridade=alta&busca=senha&meus=1)
$status = campo($_GET, 'status');
$prioridade = campo($_GET, 'prioridade');
$busca = campo($_GET, 'busca');
$soMeus = $tecnico && campo($_GET, 'meus') === '1';

// Monta o WHERE aos poucos, sempre com "?" e os valores separados em $params.
$where = [];
$params = [];

if (!$tecnico) {
    $where[] = 'c.solicitante_id = ?';   // usuário comum só vê os próprios chamados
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

// Resumo para o técnico: quantos chamados em cada status e tempo médio até resolver.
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
<div class="titulo-linha">
    <h1><?= $tecnico ? 'Todos os chamados' : 'Meus chamados' ?></h1>
    <a class="botao" href="novo.php">Abrir chamado</a>
</div>

<?php if ($resumo): ?>
    <section class="resumo">
        <div><strong><?= (int) $resumo['abertos'] ?></strong><span>abertos</span></div>
        <div><strong><?= (int) $resumo['em_andamento'] ?></strong><span>em andamento</span></div>
        <div><strong><?= (int) $resumo['resolvidos'] ?></strong><span>resolvidos</span></div>
        <div><strong><?= $resumo['horas_media'] !== null ? e(str_replace('.', ',', (string) $resumo['horas_media'])) . ' h' : '—' ?></strong><span>tempo médio até resolver</span></div>
    </section>
<?php endif; ?>

<form method="get" class="filtros">
    <input type="search" name="busca" value="<?= e($busca) ?>" placeholder="Buscar no título ou descrição">
    <select name="status">
        <option value="">Todos os status</option>
        <?php foreach (STATUS as $valor => $nome): ?>
            <option value="<?= $valor ?>" <?= $status === $valor ? 'selected' : '' ?>><?= $nome ?></option>
        <?php endforeach; ?>
    </select>
    <select name="prioridade">
        <option value="">Todas as prioridades</option>
        <?php foreach (PRIORIDADES as $valor => $nome): ?>
            <option value="<?= $valor ?>" <?= $prioridade === $valor ? 'selected' : '' ?>><?= $nome ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($tecnico): ?>
        <label class="check"><input type="checkbox" name="meus" value="1" <?= $soMeus ? 'checked' : '' ?>> Só os meus</label>
    <?php endif; ?>
    <button type="submit" class="botao secundario">Filtrar</button>
    <a href="index.php" class="nota">Limpar</a>
</form>

<?php if (!$chamados): ?>
    <p class="vazio">Nenhum chamado encontrado.</p>
<?php else: ?>
    <table class="tabela">
        <thead>
            <tr>
                <th>#</th>
                <th>Título</th>
                <th>Categoria</th>
                <th>Prioridade</th>
                <th>Status</th>
                <?php if ($tecnico): ?><th>Solicitante</th><?php endif; ?>
                <th>Técnico</th>
                <th>Aberto em</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($chamados as $c): ?>
            <tr>
                <td><?= (int) $c['id'] ?></td>
                <td><a href="chamado.php?id=<?= (int) $c['id'] ?>"><?= e($c['titulo']) ?></a></td>
                <td><?= e(CATEGORIAS[$c['categoria']] ?? $c['categoria']) ?></td>
                <td><?= etiqueta($c['prioridade'], PRIORIDADES) ?></td>
                <td><?= etiqueta($c['status'], STATUS) ?></td>
                <?php if ($tecnico): ?><td><?= e($c['solicitante']) ?></td><?php endif; ?>
                <td><?= $c['tecnico'] ? e($c['tecnico']) : '<span class="nota">—</span>' ?></td>
                <td><?= data_br($c['criado_em']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php require __DIR__ . '/../src/views/rodape.php'; ?>
