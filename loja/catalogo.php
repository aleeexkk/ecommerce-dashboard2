<?php
// Esta página mora em loja/, então todo require usa __DIR__ . '/../...' pra
// apontar pra raiz do projeto, não importa de onde o PHP foi executado.
require __DIR__ . '/../config.php';

// Agora qualquer pessoa pode ver o catálogo — cliente, admin, ou visitante sem
// conta. Só o preço e a compra ficam bloqueados pra quem não tem login de cliente.
$mensagem = null;

// Só processa compra se quem enviou o formulário for um cliente de verdade
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['cliente_id'])) {
    $id_produto = $_POST['id_produto'];
    $quantidade = $_POST['quantidade'];

    $stmt = $pdo->prepare("SELECT preco, estoque FROM produto WHERE id_produto = ?");
    $stmt->execute([$id_produto]);
    $produto = $stmt->fetch();

    if (!$produto || $quantidade > $produto['estoque']) {
        $mensagem_erro = "Estoque insuficiente para essa compra.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO pedido (id_pessoa) VALUES (?)");
        $stmt->execute([$_SESSION['cliente_id']]);
        $id_pedido = $pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO item_pedido (id_pedido, id_produto, quantidade, preco_unitario) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id_pedido, $id_produto, $quantidade, $produto['preco']]);

        $stmt = $pdo->prepare("UPDATE produto SET estoque = estoque - ? WHERE id_produto = ?");
        $stmt->execute([$quantidade, $id_produto]);

        $mensagem = "Compra realizada com sucesso!";
    }
}

require __DIR__ . '/../includes/header.php';

// Visitante = quem não é nem cliente nem admin (só olhando o site, sem conta)
$is_guest = !isset($_SESSION['cliente_id']) && !isset($_SESSION['admin_id']);

// Lê todos os filtros que podem vir na URL — cada um é opcional
$busca = $_GET['busca'] ?? '';
$categoria_filtro = $_GET['categoria'] ?? '';
$preco_min = $_GET['preco_min'] ?? '';
$preco_max = $_GET['preco_max'] ?? '';
$ordenar = $_GET['ordenar'] ?? 'nome';

$stmt = $pdo->query("SELECT DISTINCT categoria FROM produto ORDER BY categoria");
$categorias = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Monta a query aos poucos: cada filtro preenchido acrescenta uma condição
$sql = "SELECT * FROM produto WHERE nome LIKE ?";
$parametros = ['%' . $busca . '%'];

if ($categoria_filtro !== '') {
    $sql .= " AND categoria = ?";
    $parametros[] = $categoria_filtro;
}
if ($preco_min !== '') {
    $sql .= " AND preco >= ?";
    $parametros[] = $preco_min;
}
if ($preco_max !== '') {
    $sql .= " AND preco <= ?";
    $parametros[] = $preco_max;
}

switch ($ordenar) {
    case 'menor_preco':
        $sql .= " ORDER BY preco ASC";
        break;
    case 'maior_preco':
        $sql .= " ORDER BY preco DESC";
        break;
    default:
        $sql .= " ORDER BY nome";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);
$produtos = $stmt->fetchAll();

// Só pra saber se algum filtro tá ativo (decide se mostra o botão "Limpar filtros")
$tem_filtro_ativo = $busca !== '' || $categoria_filtro !== '' || $preco_min !== '' || $preco_max !== '' || $ordenar !== 'nome';
?>

<h1>Catálogo</h1>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?= $mensagem ?></div>
<?php endif; ?>

<?php if (isset($mensagem_erro)): ?>
    <div class="alert alert-danger"><?= $mensagem_erro ?></div>
<?php endif; ?>

<div class="catalog-layout">

    <!-- Barra lateral de filtros -->
    <aside class="catalog-sidebar">
        <div class="card">
            <div class="card-body">
                <h6 class="catalog-sidebar-title">Filtros</h6>

                <form method="GET" action="catalogo.php">
                    <div class="mb-3">
                        <label class="form-label">Buscar</label>
                        <input type="text" name="busca" class="form-control" placeholder="Nome do produto..." value="<?= htmlspecialchars($busca) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Categoria</label>
                        <div class="catalog-filter-options">
                            <label class="catalog-filter-option">
                                <input type="radio" name="categoria" value="" <?= $categoria_filtro === '' ? 'checked' : '' ?>>
                                Todas as categorias
                            </label>
                            <?php foreach ($categorias as $cat): ?>
                            <label class="catalog-filter-option">
                                <input type="radio" name="categoria" value="<?= htmlspecialchars($cat) ?>" <?= $cat === $categoria_filtro ? 'checked' : '' ?>>
                                <?= htmlspecialchars($cat) ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Faixa de preço (R$)</label>
                        <div class="d-flex gap-2">
                            <input type="number" name="preco_min" class="form-control" placeholder="Mín." min="0" step="0.01" value="<?= htmlspecialchars($preco_min) ?>">
                            <input type="number" name="preco_max" class="form-control" placeholder="Máx." min="0" step="0.01" value="<?= htmlspecialchars($preco_max) ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Ordenar por</label>
                        <select name="ordenar" class="form-select">
                            <option value="nome" <?= $ordenar === 'nome' ? 'selected' : '' ?>>Nome (A-Z)</option>
                            <option value="menor_preco" <?= $ordenar === 'menor_preco' ? 'selected' : '' ?>>Menor preço</option>
                            <option value="maior_preco" <?= $ordenar === 'maior_preco' ? 'selected' : '' ?>>Maior preço</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mb-2">Aplicar filtros</button>
                    <?php if ($tem_filtro_ativo): ?>
                        <a href="catalogo.php" class="btn btn-secondary w-100">Limpar filtros</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </aside>

    <!-- Grade de produtos -->
    <div class="catalog-main">
        <p class="catalog-result-count">
            <?= count($produtos) ?> produto<?= count($produtos) !== 1 ? 's' : '' ?> encontrado<?= count($produtos) !== 1 ? 's' : '' ?>
        </p>

        <?php if (count($produtos) === 0): ?>
            <p class="empty-state">Nenhum produto encontrado com esses filtros.</p>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($produtos as $produto): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card product-card">
                    <a href="produto_detalhes.php?id=<?= $produto['id_produto'] ?>" class="produto-link">
                        <?php if ($produto['imagem']): ?>
                            <img src="<?= BASE_URL ?>/uploads/produtos/<?= htmlspecialchars($produto['imagem']) ?>" alt="<?= htmlspecialchars($produto['nome']) ?>" class="product-card__imagem">
                        <?php else: ?>
                            <div class="product-card__imagem d-flex align-items-center justify-content-center text-muted">
                                Sem foto
                            </div>
                        <?php endif; ?>
                    </a>

                    <div class="product-card__body">
                        <span class="product-card__categoria"><?= htmlspecialchars($produto['categoria']) ?></span>
                        <a href="produto_detalhes.php?id=<?= $produto['id_produto'] ?>" class="produto-link">
                            <h5><?= htmlspecialchars($produto['nome']) ?></h5>
                        </a>

                        <?php // Estoque em número só aparece pro admin ?>
                        <?php if (isset($_SESSION['admin_id'])): ?>
                            <p class="text-muted mb-1">Estoque: <?= $produto['estoque'] ?></p>
                        <?php endif; ?>

                        <?php if ($is_guest): ?>
                            <!-- Visitante vê o produto, mas o preço fica borrado até criar conta/entrar -->
                            <p class="product-card__preco price-blur">R$ <?= number_format($produto['preco'], 2, ',', '.') ?></p>
                            <a href="<?= BASE_URL ?>/login.php" class="guest-price-cta">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                Entrar para ver o preço
                            </a>
                        <?php else: ?>
                            <p class="product-card__preco">R$ <?= number_format($produto['preco'], 2, ',', '.') ?></p>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['cliente_id'])): ?>
                        <!-- Só cliente de verdade compra; admin só visualiza o catálogo -->
                        <form method="POST" action="catalogo.php" class="d-flex gap-2 mt-2">
                            <input type="hidden" name="id_produto" value="<?= $produto['id_produto'] ?>">
                            <input type="number" name="quantidade" class="form-control form-control-sm" value="1" min="1" style="width: 70px;" required>
                            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Comprar</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
