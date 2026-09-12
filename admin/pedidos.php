<?php
// Esta página mora em admin/, então todo require usa __DIR__ . '/../...' pra
// apontar pra raiz do projeto, não importa de onde o PHP foi executado.
require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/auth.php';
protegerPaginaAdmin();
require __DIR__ . '/../includes/header.php';

// Verifica se veio um pedido de exclusão pela URL
$mensagem = null;
$mensagem_erro = null;

// Se o formulário foi enviado, cadastra o pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pessoa = $_POST['id_pessoa'];

    // try/catch aqui pelo mesmo motivo do produtos.php: se o id_pessoa vier
    // inválido de algum jeito, a FK reclama e sem isso vira um erro fatal feio na tela
    try {
        if (!empty($_POST['id_pedido'])) {
            // Veio um id_pedido: significa modo edição
            $id = $_POST['id_pedido'];
            $stmt = $pdo->prepare("UPDATE pedido SET id_pessoa = ? WHERE id_pedido = ?");
            $stmt->execute([$id_pessoa, $id]);
        } else {
            // Não veio id_pedido: significa cadastro novo
            $stmt = $pdo->prepare("INSERT INTO pedido (id_pessoa) VALUES (?)");
            $stmt->execute([$id_pessoa]);
        }

        header("Location: pedidos.php");
        exit;
    } catch (PDOException $e) {
        $mensagem_erro = "Não foi possível salvar o pedido. Verifique o cliente selecionado.";
    }
}

// Verifica se tem um id na URL pra edição
$pedido_editando = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM pedido WHERE id_pedido = ?");
    $stmt->execute([$id]);
    $pedido_editando = $stmt->fetch();
}

if (isset($_GET['excluir'])) {
    $id = $_GET['excluir'];
    try {
        // Transação: ou tudo abaixo acontece certinho, ou nada é alterado no banco
        $pdo->beginTransaction();

        // 1. Busca os itens do pedido ANTES de apagar, pra saber quanto devolver ao estoque
        $stmt = $pdo->prepare("SELECT id_produto, quantidade FROM item_pedido WHERE id_pedido = ?");
        $stmt->execute([$id]);
        $itens_do_pedido = $stmt->fetchAll();

        // 2. Devolve a quantidade de cada item pro estoque do produto correspondente
        $stmt_estoque = $pdo->prepare("UPDATE produto SET estoque = estoque + ? WHERE id_produto = ?");
        foreach ($itens_do_pedido as $item) {
            $stmt_estoque->execute([$item['quantidade'], $item['id_produto']]);
        }

        // 3. Com o estoque já devolvido, apaga os itens do pedido
        $stmt = $pdo->prepare("DELETE FROM item_pedido WHERE id_pedido = ?");
        $stmt->execute([$id]);

        // 4. Por fim, apaga o pedido em si
        $stmt = $pdo->prepare("DELETE FROM pedido WHERE id_pedido = ?");
        $stmt->execute([$id]);

        $pdo->commit();
        $mensagem = "Pedido excluído com sucesso! Estoque dos produtos atualizado.";
    } catch (PDOException $e) {
        // Se algo deu errado no meio do caminho, desfaz tudo (rollback)
        $pdo->rollBack();
        $mensagem_erro = "Não foi possível excluir o pedido.";
    }
}

// Busca todos os clientes, pra popular o dropdown do formulário
$stmt = $pdo->query("SELECT id_pessoa, nome FROM pessoa ORDER BY nome");
$clientes = $stmt->fetchAll();

// Busca todos os pedidos, já trazendo o nome do cliente junto (JOIN)
$stmt = $pdo->query("
    SELECT pedido.id_pedido, pedido.data_pedido, pessoa.nome AS nome_cliente
    FROM pedido
    JOIN pessoa ON pedido.id_pessoa = pessoa.id_pessoa
    ORDER BY pedido.data_pedido DESC
");
$pedidos = $stmt->fetchAll();
?>

<h1>Pedidos</h1>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?= $mensagem ?></div>
<?php endif; ?>

<?php if ($mensagem_erro): ?>
    <div class="alert alert-danger"><?= $mensagem_erro ?></div>
<?php endif; ?>

<!-- Botão que abre o modal de cadastro/edição -->
<button type="button" class="btn btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#modalPedido">
    + Novo pedido
</button>

<!-- Modal: mesmo formulário de antes, agora dentro de uma janela popup -->
<div class="modal fade" id="modalPedido" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="pedidos.php">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $pedido_editando ? 'Editar pedido' : 'Novo pedido' ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">

                    <?php if ($pedido_editando): ?>
                        <input type="hidden" name="id_pedido" value="<?= $pedido_editando['id_pedido'] ?>">
                    <?php endif; ?>

                    <label class="form-label">Cliente</label>
                    <select name="id_pessoa" class="form-select" required>
                        <option value="">Selecione...</option>
                        <?php foreach ($clientes as $cliente): ?>
                            <option value="<?= $cliente['id_pessoa'] ?>" <?= ($pedido_editando && $pedido_editando['id_pessoa'] == $cliente['id_pessoa']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cliente['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><?= $pedido_editando ? 'Atualizar' : 'Criar pedido' ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($pedido_editando): ?>
<!-- Veio de um link "Editar": abre o modal sozinho, já preenchido -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    new bootstrap.Modal(document.getElementById('modalPedido')).show();
});
</script>
<?php endif; ?>

<!-- Tabela dentro de um card, pra ficar com a mesma "cara" do resto do site -->
<div class="card">
    <div class="card-body">
        <table class="table table-striped mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Cliente</th>
                    <th>Data</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pedidos as $pedido): ?>
                <tr>
                    <td>#<?= $pedido['id_pedido'] ?></td>
                    <td><?= htmlspecialchars($pedido['nome_cliente']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($pedido['data_pedido'])) ?></td>
                    <td>
                        <a href="itens_pedido.php?id_pedido=<?= $pedido['id_pedido'] ?>" class="btn btn-sm btn-info">Ver itens</a>
                        <a href="pedidos.php?editar=<?= $pedido['id_pedido'] ?>" class="btn btn-sm btn-warning">Editar</a>
                        <a href="pedidos.php?excluir=<?= $pedido['id_pedido'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Tem certeza que deseja excluir este pedido?')">Excluir</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
