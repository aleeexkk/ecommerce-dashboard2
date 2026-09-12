<?php
// Esta página mora em loja/, então todo require usa __DIR__ . '/../...' pra
// apontar pra raiz do projeto, não importa de onde o PHP foi executado.
require __DIR__ . '/../config.php';

/**
 * Transforma o texto de "observações" em HTML organizado:
 * - Linhas no formato "Rótulo: valor" (ex: "Processador: Intel Core Ultra 9")
 *   viram uma mini tabela de especificações, fácil de escanear com o olho.
 * - As outras linhas (o textinho de introdução do produto) viram parágrafos normais.
 * Assim a gente pode digitar a descrição de qualquer jeito no campo de texto
 * e ela sai bonita na tela, sem precisar mexer em HTML.
 */
function formatar_descricao(string $texto): string
{
    $linhas = preg_split('/\r\n|\r|\n/', trim($texto));
    $html = '';
    $specs_pendentes = [];
    $paragrafo_pendente = [];

    // Despeja o parágrafo acumulado como <p>...</p>
    $fechar_paragrafo = function () use (&$paragrafo_pendente, &$html) {
        if (!empty($paragrafo_pendente)) {
            $html .= '<p>' . implode(' ', array_map('htmlspecialchars', $paragrafo_pendente)) . '</p>';
            $paragrafo_pendente = [];
        }
    };

    // Despeja as specs acumuladas como uma lista de definição (rótulo + valor)
    $fechar_specs = function () use (&$specs_pendentes, &$html) {
        if (!empty($specs_pendentes)) {
            $html .= '<dl class="pd-spec-list">';
            foreach ($specs_pendentes as $spec) {
                $html .= '<div class="pd-spec-row"><dt>' . htmlspecialchars($spec[0]) . '</dt><dd>' . htmlspecialchars($spec[1]) . '</dd></div>';
            }
            $html .= '</dl>';
            $specs_pendentes = [];
        }
    };

    foreach ($linhas as $linha) {
        $linha = trim($linha);

        if ($linha === '') {
            continue; // linha em branco só separa blocos, não gera nada sozinha
        }

        // Bate com "Rótulo: valor" (rótulo curto, até 40 caracteres antes dos dois-pontos)
        if (preg_match('/^([^:]{2,40}):\s+(.+)$/u', $linha, $m)) {
            $fechar_paragrafo();
            $specs_pendentes[] = [$m[1], $m[2]];
        } else {
            $fechar_specs();
            $paragrafo_pendente[] = $linha;
        }
    }
    $fechar_paragrafo();
    $fechar_specs();

    return $html;
}

// Agora qualquer pessoa pode ver a página do produto — cliente, admin, ou
// visitante sem conta. Só o preço e a compra ficam bloqueados pra quem não
// tem login de cliente.
$is_guest = !isset($_SESSION['cliente_id']) && !isset($_SESSION['admin_id']);

$id_produto = $_GET['id'] ?? null;
if (!$id_produto) {
    header("Location: catalogo.php");
    exit;
}

$mensagem = null;
$mensagem_erro = null;

// Cliente pode comprar OU deixar uma avaliação direto nessa tela; o campo
// escondido "acao" no formulário diz qual das duas coisas foi enviada.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['cliente_id'])) {
    $acao = $_POST['acao'] ?? 'comprar';

    if ($acao === 'comprar') {
        $quantidade = $_POST['quantidade'];

        $stmt = $pdo->prepare("SELECT preco, estoque FROM produto WHERE id_produto = ?");
        $stmt->execute([$id_produto]);
        $produto_compra = $stmt->fetch();

        if (!$produto_compra || $quantidade > $produto_compra['estoque']) {
            $mensagem_erro = "Estoque insuficiente para essa compra.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO pedido (id_pessoa) VALUES (?)");
            $stmt->execute([$_SESSION['cliente_id']]);
            $id_pedido = $pdo->lastInsertId();

            $stmt = $pdo->prepare("INSERT INTO item_pedido (id_pedido, id_produto, quantidade, preco_unitario) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id_pedido, $id_produto, $quantidade, $produto_compra['preco']]);

            $stmt = $pdo->prepare("UPDATE produto SET estoque = estoque - ? WHERE id_produto = ?");
            $stmt->execute([$quantidade, $id_produto]);

            $mensagem = "Compra realizada com sucesso!";
        }
    } elseif ($acao === 'comentar') {
        $texto = trim($_POST['comentario'] ?? '');
        $nota = (int) ($_POST['nota'] ?? 5);
        if ($nota < 1 || $nota > 5) {
            $nota = 5;
        }

        if ($texto === '') {
            $mensagem_erro = "Escreva um comentário antes de enviar.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO avaliacao (id_produto, id_pessoa, comentario, nota) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id_produto, $_SESSION['cliente_id'], $texto, $nota]);
            $mensagem = "Avaliação enviada, obrigado pelo feedback!";
        }
    }
}

require __DIR__ . '/../includes/header.php';

$stmt = $pdo->prepare("SELECT * FROM produto WHERE id_produto = ?");
$stmt->execute([$id_produto]);
$produto = $stmt->fetch();

$avaliacoes = [];
$media_nota = null;

if ($produto) {
    // Selo de estoque (só o admin vê) muda de cor conforme a quantidade
    if ($produto['estoque'] <= 0) {
        $estoque_classe = 'out-stock';
        $estoque_texto = 'Esgotado';
    } elseif ($produto['estoque'] <= 5) {
        $estoque_classe = 'low-stock';
        $estoque_texto = 'Últimas unidades — ' . $produto['estoque'] . ' em estoque';
    } else {
        $estoque_classe = 'in-stock';
        $estoque_texto = $produto['estoque'] . ' em estoque';
    }

    // Avaliações desse produto, com o nome de quem avaliou
    $stmt = $pdo->prepare("
        SELECT avaliacao.comentario, avaliacao.nota, avaliacao.data_avaliacao, pessoa.nome AS nome_cliente
        FROM avaliacao
        JOIN pessoa ON avaliacao.id_pessoa = pessoa.id_pessoa
        WHERE avaliacao.id_produto = ?
        ORDER BY avaliacao.data_avaliacao DESC
    ");
    $stmt->execute([$id_produto]);
    $avaliacoes = $stmt->fetchAll();

    if (count($avaliacoes) > 0) {
        $media_nota = array_sum(array_column($avaliacoes, 'nota')) / count($avaliacoes);
    }
}
?>

<div class="pd-wrap">

<nav class="pd-breadcrumb">
    <a href="<?= isset($_SESSION['admin_id']) ? BASE_URL . '/index.php' : 'home.php' ?>">Início</a>
    <span class="mx-1">/</span>
    <a href="catalogo.php">Catálogo</a>
    <?php if ($produto): ?>
        <span class="mx-1">/</span>
        <span><?= htmlspecialchars($produto['nome']) ?></span>
    <?php endif; ?>
</nav>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?= $mensagem ?></div>
<?php endif; ?>
<?php if ($mensagem_erro): ?>
    <div class="alert alert-danger"><?= $mensagem_erro ?></div>
<?php endif; ?>

<?php if (!$produto): ?>
    <p class="empty-state">Produto não encontrado.</p>
<?php else: ?>

<div class="pd-grid">
    <div class="pd-gallery">
        <?php if ($produto['imagem']): ?>
            <img src="<?= BASE_URL ?>/uploads/produtos/<?= htmlspecialchars($produto['imagem']) ?>" alt="<?= htmlspecialchars($produto['nome']) ?>">
        <?php else: ?>
            <div class="pd-no-image">Sem foto</div>
        <?php endif; ?>
    </div>

    <div class="pd-info">
        <span class="product-card__categoria"><?= htmlspecialchars($produto['categoria']) ?></span>

        <!-- Nome do produto e botão de comprar lado a lado, estilo "página de produto" de marketplace -->
        <div class="pd-header-row">
            <h1 class="pd-title"><?= htmlspecialchars($produto['nome']) ?></h1>

            <?php if (isset($_SESSION['cliente_id'])): ?>
                <?php if ($produto['estoque'] > 0): ?>
                    <form method="POST" action="produto_detalhes.php?id=<?= $produto['id_produto'] ?>" class="pd-quick-buy">
                        <input type="hidden" name="acao" value="comprar">
                        <input type="number" name="quantidade" class="form-control" value="1" min="1" max="<?= $produto['estoque'] ?>" required>
                        <button type="submit" class="btn btn-primary">Comprar</button>
                    </form>
                <?php else: ?>
                    <button type="button" class="btn btn-primary" disabled>Esgotado</button>
                <?php endif; ?>
            <?php elseif ($is_guest): ?>
                <!-- Visitante: em vez do formulário de compra, um convite pra criar conta/entrar -->
                <div class="pd-quick-buy">
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-secondary">Entrar</a>
                    <a href="<?= BASE_URL ?>/cadastro.php" class="btn btn-primary">Cadastre-se</a>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($media_nota !== null): ?>
            <div class="pd-rating-summary">
                <span class="stars"><?= str_repeat('★', (int) round($media_nota)) . str_repeat('☆', 5 - (int) round($media_nota)) ?></span>
                <?= number_format($media_nota, 1, ',', '.') ?> · <?= count($avaliacoes) ?> avaliaç<?= count($avaliacoes) > 1 ? 'ões' : 'ão' ?>
            </div>
        <?php endif; ?>

        <?php if ($is_guest): ?>
            <!-- Visitante vê o produto, mas o preço fica borrado até criar conta/entrar -->
            <div class="pd-price price-blur"><span class="pd-price-symbol">R$</span> <?= number_format($produto['preco'], 2, ',', '.') ?></div>
            <a href="<?= BASE_URL ?>/login.php" class="guest-price-cta">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                Entrar para ver o preço
            </a>
        <?php else: ?>
            <div class="pd-price"><span class="pd-price-symbol">R$</span> <?= number_format($produto['preco'], 2, ',', '.') ?></div>
        <?php endif; ?>

        <?php // Estoque em número só aparece pro admin — o cliente não precisa/deve ver isso ?>
        <?php if (isset($_SESSION['admin_id'])): ?>
            <span class="pd-stock-badge <?= $estoque_classe ?>"><?= $estoque_texto ?></span>
        <?php endif; ?>

        <hr class="pd-divider">

        <?php if ($produto['observacoes']): ?>
            <div class="pd-description">
                <h6>Descrição / Especificações</h6>
                <?= formatar_descricao($produto['observacoes']) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['admin_id'])): ?>
            <!-- Atalhos de gestão, direto da tela de detalhes -->
            <div class="pd-admin-actions">
                <a href="<?= BASE_URL ?>/admin/produtos.php?editar=<?= $produto['id_produto'] ?>" class="btn btn-pd-editar">Editar produto</a>
                <a href="<?= BASE_URL ?>/admin/produtos.php?excluir=<?= $produto['id_produto'] ?>" class="btn btn-pd-excluir" onclick="return confirm('Tem certeza que deseja excluir este produto?')">Excluir produto</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<hr class="pd-divider">

<!-- Avaliações dos clientes: cliente pode deixar a dele, admin só acompanha -->
<div class="pd-reviews">
    <h5 class="pd-reviews-title">Avaliações dos clientes</h5>

    <?php if (isset($_SESSION['cliente_id'])): ?>
        <form method="POST" action="produto_detalhes.php?id=<?= $produto['id_produto'] ?>" class="pd-review-form">
            <input type="hidden" name="acao" value="comentar">

            <div class="pd-star-input">
                <input type="radio" id="nota5" name="nota" value="5" checked><label for="nota5" title="5 estrelas">★</label>
                <input type="radio" id="nota4" name="nota" value="4"><label for="nota4" title="4 estrelas">★</label>
                <input type="radio" id="nota3" name="nota" value="3"><label for="nota3" title="3 estrelas">★</label>
                <input type="radio" id="nota2" name="nota" value="2"><label for="nota2" title="2 estrelas">★</label>
                <input type="radio" id="nota1" name="nota" value="1"><label for="nota1" title="1 estrela">★</label>
            </div>

            <textarea name="comentario" class="form-control" rows="2" placeholder="Conte pra outros clientes o que achou do produto..." required></textarea>
            <button type="submit" class="btn btn-primary mt-2">Enviar avaliação</button>
        </form>
    <?php endif; ?>

    <?php if (count($avaliacoes) === 0): ?>
        <p class="text-muted mt-3">Esse produto ainda não tem avaliações.</p>
    <?php else: ?>
        <div class="mt-3">
            <?php foreach ($avaliacoes as $avaliacao): ?>
                <div class="pd-review">
                    <div class="pd-review-head">
                        <span class="pd-review-nome"><?= htmlspecialchars($avaliacao['nome_cliente']) ?></span>
                        <span class="pd-review-data"><?= date('d/m/Y', strtotime($avaliacao['data_avaliacao'])) ?></span>
                    </div>
                    <div class="pd-review-stars"><?= str_repeat('★', (int) $avaliacao['nota']) . str_repeat('☆', 5 - (int) $avaliacao['nota']) ?></div>
                    <p class="pd-review-texto"><?= nl2br(htmlspecialchars($avaliacao['comentario'])) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php endif; ?>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
