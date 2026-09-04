<?php
require 'config.php';
require 'includes/header.php';

// Se o formulário foi enviado, cadastra o pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pessoa = $_POST['id_pessoa'];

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
}

// Verifica se tem um id na URL pra edição
$pedido_editando = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM pedido WHERE id_pedido = ?");
    $stmt->execute([$id]);
    $pedido_editando = $stmt->fetch();
}

// Verifica se veio um pedido de exclusão pela URL
$mensagem = null;
if (isset($_GET['excluir'])) {
    $id = $_GET['excluir'];
    $stmt = $pdo->prepare("DELETE FROM pedido WHERE id_pedido = ?");
    $stmt->execute([$id]);
    $mensagem = "Pedido excluído com sucesso!";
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

<h2><?= $pedido_editando ? 'Editar pedido' : 'Novo pedido' ?></h2>
<form method="POST" action="pedidos.php" class="row g-3 mb-4">

    <?php if ($pedido_editando): ?>
        <input type="hidden" name="id_pedido" value="<?= $pedido_editando['id_pedido'] ?>">
    <?php endif; ?>

    <div class="col-md-4">
        <label class="form-label">Cliente</label>
        <select name="id_pessoa" class="form-select" required>
            <option value="">Selecione...</option>
            <?php foreach ($clientes as $cliente): ?>
                <option value="<?= $cliente['id_pessoa'] ?>" <?= ($pedido_editando && $pedido_editando['id_pessoa'] == $cliente['id_pessoa']) ? 'selected' : '' ?>>
                    <?= $cliente['nome'] ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 d-flex align-items-end">
        <button type="submit" class="btn btn-primary"><?= $pedido_editando ? 'Atualizar' : 'Criar pedido' ?></button>
    </div>
</form>

<table class="table table-striped">
    <thead>
        <tr>
            <th>Cliente</th>
            <th>Data</th>
            <th>Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($pedidos as $pedido): ?>
        <tr>
            <td><?= $pedido['nome_cliente'] ?></td>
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

<?php require 'includes/footer.php'; ?>