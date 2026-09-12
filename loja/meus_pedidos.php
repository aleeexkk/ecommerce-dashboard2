<?php
// Esta página mora em loja/, então todo require usa __DIR__ . '/../...' pra
// apontar pra raiz do projeto, não importa de onde o PHP foi executado.
require __DIR__ . '/../config.php';

// Só cliente logado pode acessar
if (!isset($_SESSION['cliente_id'])) {
    header("Location: " . BASE_URL . "/login.php"); // login.php mora na raiz
    exit;
}

require __DIR__ . '/../includes/header.php';

// Busca só os pedidos DESSE cliente (filtro pelo id da sessão)
$stmt = $pdo->prepare("
    SELECT id_pedido, data_pedido
    FROM pedido
    WHERE id_pessoa = ?
    ORDER BY data_pedido DESC
");
$stmt->execute([$_SESSION['cliente_id']]);
$pedidos = $stmt->fetchAll();
?>

<h1>Meus Pedidos</h1>

<?php if (count($pedidos) === 0): ?>
    <p class="empty-state">Você ainda não fez nenhum pedido.</p>
<?php else: ?>
    <?php foreach ($pedidos as $pedido): ?>
        <?php
        // Pra cada pedido, busca os itens dele (produto + quantidade + preço)
        $stmt = $pdo->prepare("
            SELECT item_pedido.quantidade, item_pedido.preco_unitario, produto.nome AS nome_produto
            FROM item_pedido
            JOIN produto ON item_pedido.id_produto = produto.id_produto
            WHERE item_pedido.id_pedido = ?
        ");
        $stmt->execute([$pedido['id_pedido']]);
        $itens = $stmt->fetchAll();

        $total_pedido = 0;
        foreach ($itens as $item) {
            $total_pedido += $item['quantidade'] * $item['preco_unitario'];
        }
        ?>
        <div class="card mb-3">
            <div class="card-body">
                <h6 class="card-subtitle text-muted mb-2">
                    Pedido #<?= $pedido['id_pedido'] ?> — <?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?>
                </h6>
                <ul class="mb-2">
                    <?php foreach ($itens as $item): ?>
                        <li><?= $item['quantidade'] ?>x <?= htmlspecialchars($item['nome_produto']) ?> — R$ <?= number_format($item['preco_unitario'], 2, ',', '.') ?> cada</li>
                    <?php endforeach; ?>
                </ul>
                <strong class="pedido-total">Total: R$ <?= number_format($total_pedido, 2, ',', '.') ?></strong>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
