<?php
require 'config.php';
require 'includes/header.php';

$id_pedido = $_GET['id_pedido'];

// Se o formulário foi enviado, adiciona um item ao pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_produto = $_POST['id_produto'];
    $quantidade = $_POST['quantidade'];

    // Busca o preço ATUAL do produto, pra "congelar" ele no item do pedido
    $stmt = $pdo->prepare("SELECT preco FROM produto WHERE id_produto = ?");
    $stmt->execute([$id_produto]);
    $produto_selecionado = $stmt->fetch();
    $preco_unitario = $produto_selecionado['preco'];

    $stmt = $pdo->prepare("INSERT INTO item_pedido (id_pedido, id_produto, quantidade, preco_unitario) VALUES (?, ?, ?, ?)");
    $stmt->execute([$id_pedido, $id_produto, $quantidade, $preco_unitario]);

    header("Location: itens_pedido.php?id_pedido=" . $id_pedido);
    exit;
}

// Se veio um pedido de exclusão, remove o item
$mensagem = null;
if (isset($_GET['excluir'])) {
    $id_item = $_GET['excluir'];
    $stmt = $pdo->prepare("DELETE FROM item_pedido WHERE id_item = ?");
    $stmt->execute([$id_item]);
    $mensagem = "Item removido com sucesso!";
}

// Busca os dados do pedido (pra mostrar o cliente no topo da página)
$stmt = $pdo->prepare("
    SELECT pedido.id_pedido, pessoa.nome AS nome_cliente
    FROM pedido
    JOIN pessoa ON pedido.id_pessoa = pessoa.id_pessoa
    WHERE pedido.id_pedido = ?
");
$stmt->execute([$id_pedido]);
$pedido = $stmt->fetch();

// Busca produtos, pra popular o dropdown do formulário de adicionar item
$stmt = $pdo->query("SELECT id_produto, nome, preco FROM produto ORDER BY nome");
$produtos = $stmt->fetchAll();

// Busca os itens desse pedido, já trazendo o nome do produto (JOIN)
$stmt = $pdo->prepare("
    SELECT item_pedido.id_item, item_pedido.quantidade, item_pedido.preco_unitario, produto.nome AS nome_produto
    FROM item_pedido
    JOIN produto ON item_pedido.id_produto = produto.id_produto
    WHERE item_pedido.id_pedido = ?
");
$stmt->execute([$id_pedido]);
$itens = $stmt->fetchAll();
?>

<h1>Itens do Pedido #<?= $pedido['id_pedido'] ?> — <?= $pedido['nome_cliente'] ?></h1>

<a href="pedidos.php" class="btn btn-secondary btn-sm mb-3">← Voltar pra Pedidos</a>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?= $mensagem ?></div>
<?php endif; ?>

<h2>Adicionar produto ao pedido</h2>
<form method="POST" action="itens_pedido.php?id_pedido=<?= $id_pedido ?>" class="row g-3 mb-4">
    <div class="col-md-4">
        <label class="form-label">Produto</label>
        <select name="id_produto" class="form-select" required>
            <option value="">Selecione...</option>
            <?php foreach ($produtos as $produto_opcao): ?>
                <option value="<?= $produto_opcao['id_produto'] ?>">
                    <?= $produto_opcao['nome'] ?> (R$ <?= number_format($produto_opcao['preco'], 2, ',', '.') ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label">Quantidade</label>
        <input type="number" name="quantidade" class="form-control" min="1" value="1" required>
    </div>
    <div class="col-md-2 d-flex align-items-end">
        <button type="submit" class="btn btn-primary">Adicionar</button>
    </div>
</form>

<table class="table table-striped">
    <thead>
        <tr>
            <th>Produto</th>
            <th>Quantidade</th>
            <th>Preço Unitário</th>
            <th>Subtotal</th>
            <th>Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php $total_pedido = 0; ?>
        <?php foreach ($itens as $item): ?>
        <?php $subtotal = $item['quantidade'] * $item['preco_unitario']; ?>
        <?php $total_pedido += $subtotal; ?>
        <tr>
            <td><?= $item['nome_produto'] ?></td>
            <td><?= $item['quantidade'] ?></td>
            <td>R$ <?= number_format($item['preco_unitario'], 2, ',', '.') ?></td>
            <td>R$ <?= number_format($subtotal, 2, ',', '.') ?></td>
            <td>
                <a href="itens_pedido.php?id_pedido=<?= $id_pedido ?>&excluir=<?= $item['id_item'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remover este item do pedido?')">Excluir</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <th colspan="3" class="text-end">Total do pedido:</th>
            <th>R$ <?= number_format($total_pedido, 2, ',', '.') ?></th>
            <th></th>
        </tr>
    </tfoot>
</table>

<?php require 'includes/footer.php'; ?>