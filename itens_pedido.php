<?php
require 'config.php';
require 'includes/auth.php';
protegerPaginaAdmin();
require 'includes/header.php';

// Sem id_pedido não tem o que mostrar aqui — volta pra lista em vez de
// deixar a página quebrar tentando usar um id vazio
$id_pedido = $_GET['id_pedido'] ?? null;
if (!$id_pedido) {
    header("Location: pedidos.php");
    exit;
}

$mensagem_erro = null;

// Se o formulário foi enviado, adiciona OU atualiza um item
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_produto = $_POST['id_produto'];
    $quantidade = $_POST['quantidade'];

    if (!empty($_POST['id_item'])) {
        // Veio um id_item: significa modo edição (só atualiza a quantidade)
        $id_item = $_POST['id_item'];
        $stmt = $pdo->prepare("UPDATE item_pedido SET quantidade = ? WHERE id_item = ?");
        $stmt->execute([$quantidade, $id_item]);

        header("Location: itens_pedido.php?id_pedido=" . $id_pedido);
        exit;
    } else {
        // Não veio id_item: significa item novo
        // Busca o preço ATUAL do produto, pra "congelar" ele no item do pedido
        $stmt = $pdo->prepare("SELECT preco FROM produto WHERE id_produto = ?");
        $stmt->execute([$id_produto]);
        $produto_selecionado = $stmt->fetch();

        // Se o produto não existir (id inválido/forjado), não tenta inserir com preço vazio
        if (!$produto_selecionado) {
            $mensagem_erro = "Selecione um produto válido.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO item_pedido (id_pedido, id_produto, quantidade, preco_unitario) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id_pedido, $id_produto, $quantidade, $produto_selecionado['preco']]);

            header("Location: itens_pedido.php?id_pedido=" . $id_pedido);
            exit;
        }
    }
}

// Se veio um pedido de exclusão, remove o item
$mensagem = null;
if (isset($_GET['excluir'])) {
    // (obs: no futuro dava pra devolver a quantidade pro estoque aqui também,
    // igual o Delete de pedido inteiro já faz — hoje só remove o item)
    $id_item = $_GET['excluir'];
    $stmt = $pdo->prepare("DELETE FROM item_pedido WHERE id_item = ?");
    $stmt->execute([$id_item]);
    $mensagem = "Item removido com sucesso!";
}

// Verifica se tem um id na URL pra edição
$item_editando = null;
if (isset($_GET['editar'])) {
    $id_item = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM item_pedido WHERE id_item = ?");
    $stmt->execute([$id_item]);
    $item_editando = $stmt->fetch();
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

// Pedido não existe (id inválido na URL) — evita continuar a página com
// $pedido['id_pedido'] em cima de um valor que não é array
if (!$pedido) {
    header("Location: pedidos.php");
    exit;
}

// Busca produtos, pra popular o dropdown do formulário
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

<h1>Itens do Pedido #<?= $pedido['id_pedido'] ?> — <?= htmlspecialchars($pedido['nome_cliente']) ?></h1>

<a href="pedidos.php" class="btn btn-secondary btn-sm mb-3">← Voltar pra Pedidos</a>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?= $mensagem ?></div>
<?php endif; ?>

<?php if ($mensagem_erro): ?>
    <div class="alert alert-danger"><?= $mensagem_erro ?></div>
<?php endif; ?>

<!-- Botão que abre o modal de adicionar/editar item -->
<button type="button" class="btn btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#modalItem">
    + Adicionar produto
</button>

<!-- Modal: mesmo formulário de antes, agora dentro de uma janela popup -->
<div class="modal fade" id="modalItem" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="itens_pedido.php?id_pedido=<?= $id_pedido ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $item_editando ? 'Editar item' : 'Adicionar produto ao pedido' ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body row g-3">

                    <?php if ($item_editando): ?>
                        <input type="hidden" name="id_item" value="<?= $item_editando['id_item'] ?>">
                    <?php endif; ?>

                    <div class="col-12">
                        <label class="form-label">Produto</label>
                        <select name="id_produto" class="form-select" required <?= $item_editando ? 'disabled' : '' ?>>
                            <option value="">Selecione...</option>
                            <?php foreach ($produtos as $produto_opcao): ?>
                                <!-- Corrigido: agora marca o produto certo como selected quando tá editando -->
                                <option value="<?= $produto_opcao['id_produto'] ?>" <?= ($item_editando && $item_editando['id_produto'] == $produto_opcao['id_produto']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($produto_opcao['nome']) ?> (R$ <?= number_format($produto_opcao['preco'], 2, ',', '.') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($item_editando): ?>
                            <!-- Campo desabilitado não envia valor no POST, então repetimos escondido -->
                            <input type="hidden" name="id_produto" value="0">
                        <?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Quantidade</label>
                        <input type="number" name="quantidade" class="form-control" min="1" value="<?= $item_editando['quantidade'] ?? 1 ?>" required>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><?= $item_editando ? 'Atualizar' : 'Adicionar' ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($item_editando): ?>
<!-- Veio de um link "Editar": abre o modal sozinho, já preenchido -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    new bootstrap.Modal(document.getElementById('modalItem')).show();
});
</script>
<?php endif; ?>

<!-- Tabela dentro de um card, pra ficar com a mesma "cara" do resto do site -->
<div class="card">
    <div class="card-body">
        <table class="table table-striped mb-0">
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
                    <td><?= htmlspecialchars($item['nome_produto']) ?></td>
                    <td><?= $item['quantidade'] ?></td>
                    <td>R$ <?= number_format($item['preco_unitario'], 2, ',', '.') ?></td>
                    <td>R$ <?= number_format($subtotal, 2, ',', '.') ?></td>
                    <td>
                        <a href="itens_pedido.php?id_pedido=<?= $id_pedido ?>&editar=<?= $item['id_item'] ?>" class="btn btn-sm btn-warning">Editar</a>
                        <a href="itens_pedido.php?id_pedido=<?= $id_pedido ?>&excluir=<?= $item['id_item'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remover este item do pedido?')">Excluir</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-end">Total do pedido:</th>
                    <th class="pedido-total">R$ <?= number_format($total_pedido, 2, ',', '.') ?></th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php require 'includes/footer.php'; ?>