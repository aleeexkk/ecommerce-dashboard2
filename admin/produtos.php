<?php
// Esta página mora em admin/, então todo require usa __DIR__ . '/../...' pra
// apontar pra raiz do projeto, não importa de onde o PHP foi executado.
require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/auth.php';
protegerPaginaAdmin();

// Extensões de imagem aceitas no upload — qualquer outra é recusada. Sem essa
// checagem, dava pra mandar um arquivo .php disfarçado de foto pra dentro da
// pasta uploads/produtos/ (que é pública) e o servidor executaria ele.
const EXTENSOES_IMAGEM_PERMITIDAS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'jfif'];

$mensagem = null;
$mensagem_erro = null;

// Se o formulário foi enviado (método POST), processa o cadastro/edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $categoria = trim($_POST['categoria']);
    $preco = $_POST['preco'];
    $estoque = $_POST['estoque'];
    $observacoes = trim($_POST['observacoes']);

    // Processa o upload da imagem, SE uma foi enviada
    $nome_imagem = null;
    $upload_falhou = false;

    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
        $extensao = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));

        if (!in_array($extensao, EXTENSOES_IMAGEM_PERMITIDAS, true)) {
            $upload_falhou = true;
            $mensagem_erro = "Formato de imagem não permitido. Use JPG, PNG, GIF, WEBP ou AVIF.";
        } else {
            // Gera um nome único pro arquivo, evitando conflito entre produtos com nomes parecidos
            $nome_imagem = uniqid('produto_') . '.' . $extensao;
            // Caminho de sistema de arquivos (não é URL): __DIR__ garante que aponta
            // pra pasta uploads/produtos/ da raiz mesmo com este arquivo dentro de admin/.
            $caminho_destino = __DIR__ . '/../uploads/produtos/' . $nome_imagem;

            // Move o arquivo da pasta temporária pro destino final — se falhar
            // (ex: sem permissão de escrita), não salva um nome de imagem que não existe de verdade
            if (!move_uploaded_file($_FILES['imagem']['tmp_name'], $caminho_destino)) {
                $nome_imagem = null;
                $upload_falhou = true;
                $mensagem_erro = "Não foi possível salvar a imagem enviada.";
            }
        }
    }

    if (!$upload_falhou) {
        if (!empty($_POST['id_produto'])) {
            $id = $_POST['id_produto'];

            if ($nome_imagem) {
                // Se enviou imagem nova, atualiza incluindo ela
                $stmt = $pdo->prepare("UPDATE produto SET nome = ?, categoria = ?, preco = ?, estoque = ?, observacoes = ?, imagem = ? WHERE id_produto = ?");
                $stmt->execute([$nome, $categoria, $preco, $estoque, $observacoes, $nome_imagem, $id]);
            } else {
                // Se não enviou imagem nova, mantém a que já existia (não sobrescreve com NULL)
                $stmt = $pdo->prepare("UPDATE produto SET nome = ?, categoria = ?, preco = ?, estoque = ?, observacoes = ? WHERE id_produto = ?");
                $stmt->execute([$nome, $categoria, $preco, $estoque, $observacoes, $id]);
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO produto (nome, categoria, preco, estoque, observacoes, imagem) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nome, $categoria, $preco, $estoque, $observacoes, $nome_imagem]);
        }

        header("Location: produtos.php");
        exit;
    }
}

require __DIR__ . '/../includes/header.php';

$produto_editando = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM produto WHERE id_produto = ?");
    $stmt->execute([$id]);
    $produto_editando = $stmt->fetch();
}

if (isset($_GET['excluir'])) {
    $id = $_GET['excluir'];
    try {
        $stmt = $pdo->prepare("DELETE FROM produto WHERE id_produto = ?");
        $stmt->execute([$id]);
        $mensagem = "Produto excluído com sucesso!";
    } catch (PDOException $e) {
        // Código 23000 = violação de integridade (produto já tem pedidos vinculados)
        if ($e->getCode() == 23000) {
            $mensagem_erro = "Não é possível excluir: este produto já possui pedidos registrados.";
        } else {
            $mensagem_erro = "Não foi possível excluir o produto.";
        }
    }
}

$stmt = $pdo->query("SELECT * FROM produto");
$produtos = $stmt->fetchAll();
?>

<h1>Produtos</h1>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?= $mensagem ?></div>
<?php endif; ?>

<?php if ($mensagem_erro): ?>
    <div class="alert alert-danger"><?= $mensagem_erro ?></div>
<?php endif; ?>

<!-- Botão que abre o modal de cadastro/edição -->
<button type="button" class="btn btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#modalProduto">
    + Cadastrar produto
</button>

<!-- Modal: o mesmo formulário de antes, agora dentro de uma janela popup em vez de fixo na página -->
<div class="modal fade" id="modalProduto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <!-- enctype é OBRIGATÓRIO quando o formulário envia arquivo -->
            <form method="POST" action="produtos.php" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title"><?= $produto_editando ? 'Editar produto' : 'Cadastrar novo produto' ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body row g-3">

                    <?php if ($produto_editando): ?>
                        <input type="hidden" name="id_produto" value="<?= $produto_editando['id_produto'] ?>">
                    <?php endif; ?>

                    <div class="col-md-6">
                        <label class="form-label">Nome</label>
                        <input type="text" name="nome" class="form-control" value="<?= htmlspecialchars($produto_editando['nome'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Categoria</label>
                        <input type="text" name="categoria" class="form-control" value="<?= htmlspecialchars($produto_editando['categoria'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Preço</label>
                        <input type="number" step="0.01" name="preco" class="form-control" value="<?= htmlspecialchars($produto_editando['preco'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Estoque</label>
                        <input type="number" name="estoque" class="form-control" value="<?= htmlspecialchars($produto_editando['estoque'] ?? '') ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Descrição / Especificações</label>
                        <!-- htmlspecialchars aqui não é só sobre segurança: sem isso, uma descrição
                             que por acaso contivesse o texto "</textarea>" fecharia o campo no meio
                             e quebraria o formulário inteiro -->
                        <textarea name="observacoes" class="form-control" rows="3" placeholder="Detalhes do produto que aparecem na página de detalhes (specs, material, etc.)"><?= htmlspecialchars($produto_editando['observacoes'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Imagem</label>
                        <input type="file" name="imagem" class="form-control" accept="image/*">
                        <?php if ($produto_editando && $produto_editando['imagem']): ?>
                            <img src="<?= BASE_URL ?>/uploads/produtos/<?= htmlspecialchars($produto_editando['imagem']) ?>" alt="" style="height: 60px; margin-top: 8px;">
                        <?php endif; ?>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><?= $produto_editando ? 'Atualizar' : 'Salvar' ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($produto_editando): ?>
<!-- Veio de um link "Editar": abre o modal sozinho, já preenchido -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    new bootstrap.Modal(document.getElementById('modalProduto')).show();
});
</script>
<?php endif; ?>

<!-- Tabela dentro de um card, pra ficar com a mesma "cara" do resto do site -->
<div class="card">
    <div class="card-body">
        <table class="table table-striped mb-0">
            <thead>
                <tr>
                    <th>Foto</th>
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
                    <td>
                        <?php if ($produto['imagem']): ?>
                            <img src="<?= BASE_URL ?>/uploads/produtos/<?= htmlspecialchars($produto['imagem']) ?>" alt="" style="height: 40px;">
                        <?php else: ?>
                            <span class="text-muted">Sem foto</span>
                        <?php endif; ?>
                    </td>
                    <td><a href="<?= BASE_URL ?>/loja/produto_detalhes.php?id=<?= $produto['id_produto'] ?>" class="produto-link"><?= htmlspecialchars($produto['nome']) ?></a></td>
                    <td><?= htmlspecialchars($produto['categoria']) ?></td>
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
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
