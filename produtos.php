<?php
require 'config.php';
require 'includes/header.php';

// Se o formulário foi enviado (método POST), processa o cadastro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $_POST['nome'];
    $categoria = $_POST['categoria'];
    $preco = $_POST['preco'];
    $estoque = $_POST['estoque'];
    $observacoes = $_POST['observacoes'];

    if (!empty($_POST['id_produto'])) {
        // Veio um id_produto no formulário: significa modo edição
        $id = $_POST['id_produto'];
        $stmt = $pdo->prepare("UPDATE produto SET nome = ?, categoria = ?, preco = ?, estoque = ?, observacoes = ? WHERE id_produto = ?");
        $stmt->execute([$nome, $categoria, $preco, $estoque, $observacoes, $id]);
    } else {
        // Não veio id_produto: significa cadastro novo
        $stmt = $pdo->prepare("INSERT INTO produto (nome, categoria, preco, estoque, observacoes) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nome, $categoria, $preco, $estoque, $observacoes]);
    }

    header("Location: produtos.php");
    exit;
}

// Verifica se tem um id na URL pra edição
$produto_editando = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM produto WHERE id_produto = ?");
    $stmt->execute([$id]);
    $produto_editando = $stmt->fetch();
}

// Verifica se veio um pedido de exclusão pela URL
$mensagem = null;
if (isset($_GET['excluir'])) {
    $id = $_GET['excluir'];
    $stmt = $pdo->prepare("DELETE FROM produto WHERE id_produto = ?");
    $stmt->execute([$id]);
    $mensagem = "Produto excluído com sucesso!";
}

$stmt = $pdo->query("SELECT * FROM produto");
$produtos = $stmt->fetchAll();
?>

<h1>Produtos</h1>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?= $mensagem ?></div>
<?php endif; ?>

<h2><?= $produto_editando ? 'Editar produto' : 'Cadastrar novo produto' ?></h2>
<form method="POST" action="produtos.php" class="row g-3 mb-4">

    <?php if ($produto_editando): ?>
        <input type="hidden" name="id_produto" value="<?= $produto_editando['id_produto'] ?>">
    <?php endif; ?>

    <div class="col-md-4">
        <label class="form-label">Nome</label>
        <input type="text" name="nome" class="form-control" value="<?= $produto_editando['nome'] ?? '' ?>" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Categoria</label>
        <input type="text" name="categoria" class="form-control" value="<?= $produto_editando['categoria'] ?? '' ?>" required>
    </div>
    <div class="col-md-2">
        <label class="form-label">Preço</label>
        <input type="number" step="0.01" name="preco" class="form-control" value="<?= $produto_editando['preco'] ?? '' ?>" required>
    </div>
    <div class="col-md-2">
        <label class="form-label">Estoque</label>
        <input type="number" name="estoque" class="form-control" value="<?= $produto_editando['estoque'] ?? '' ?>" required>
    </div>
    <div class="col-md-1 d-flex align-items-end">
        <button type="submit" class="btn btn-primary"><?= $produto_editando ? 'Atualizar' : 'Salvar' ?></button>
    </div>
        <div class="col-12">
        <label class="form-label">Observações</label>
        <textarea name="observacoes" class="form-control" rows="2"><?= $produto_editando['observacoes'] ?? '' ?></textarea>
    </div>
</form>

<table class="table table-striped">
    <thead>
        <tr>
            <th>Nome</th>
            <th>Categoria</th>
            <th>Preço</th>
            <th>Estoque</th>
            <th>Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($produtos as $produto): ?>
        <tr>
            <td><?= $produto['nome'] ?></td>
            <td><?= $produto['categoria'] ?></td>
            <td>R$ <?= number_format($produto['preco'], 2, ',', '.') ?></td>
            <td><?= $produto['estoque'] ?></td>
            <td>
                <a href="produtos.php?editar=<?= $produto['id_produto'] ?>" class="btn btn-sm btn-warning">Editar</a>
                <a href="produtos.php?excluir=<?= $produto['id_produto'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Tem certeza que deseja excluir este produto?')">Excluir</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require 'includes/footer.php'; ?>