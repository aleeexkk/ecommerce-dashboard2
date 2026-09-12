<?php
// Esta página mora em loja/, então todo require usa __DIR__ . '/../...' pra
// apontar pra raiz do projeto, não importa de onde o PHP foi executado.
require __DIR__ . '/../config.php';

// Agora QUALQUER pessoa pode ver a home — cliente, admin, ou até visitante sem
// conta. Só o preço e a compra ficam bloqueados pra quem não tem login de cliente.
require __DIR__ . '/../includes/header.php';

// Define o nome da saudação de acordo com quem tá acessando
if (isset($_SESSION['cliente_id'])) {
    $stmt = $pdo->prepare("SELECT nome FROM pessoa WHERE id_pessoa = ?");
    $stmt->execute([$_SESSION['cliente_id']]);
    $cliente = $stmt->fetch();
    $nome_saudacao = $cliente['nome'];
} elseif (isset($_SESSION['admin_id'])) {
    $nome_saudacao = 'administrador';
} else {
    $nome_saudacao = 'visitante';
}

// Visitante = quem não é nem cliente nem admin (só olhando o site, sem conta)
$is_guest = !isset($_SESSION['cliente_id']) && !isset($_SESSION['admin_id']);

// Busca as categorias existentes (usado só pra contar, os atalhos foram removidos)
$stmt = $pdo->query("SELECT DISTINCT categoria FROM produto ORDER BY categoria");
$categorias = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Busca os 3 produtos com maior estoque, pra destacar como "em destaque"
$stmt = $pdo->query("SELECT * FROM produto ORDER BY estoque DESC LIMIT 3");
$destaques = $stmt->fetchAll();

// Números rápidos da loja pra deixar a home mais "viva" (dados reais, não inventados)
$total_produtos = $pdo->query("SELECT COUNT(*) FROM produto")->fetchColumn();
$total_clientes = $pdo->query("SELECT COUNT(*) FROM pessoa")->fetchColumn();
$total_categorias = count($categorias);
?>

<div class="mb-2">
    <h1>Olá, <?= htmlspecialchars($nome_saudacao) ?>!</h1>
    <p class="text-muted mb-3">Confira os produtos em destaque da Tech Loja.</p>
</div>

<!-- Números rápidos da loja, logo abaixo da saudação -->
<div class="home-stats-bar mb-5">
    <div class="home-stat">
        <span class="home-stat__numero"><?= $total_produtos ?></span>
        <span class="home-stat__label">Produtos disponíveis</span>
    </div>
    <div class="home-stat">
        <span class="home-stat__numero"><?= $total_categorias ?></span>
        <span class="home-stat__label">Categorias</span>
    </div>
    <div class="home-stat">
        <span class="home-stat__numero"><?= $total_clientes ?></span>
        <span class="home-stat__label">Clientes cadastrados</span>
    </div>
</div>

<h2 class="h4 mb-3">Produtos em destaque</h2>

<!-- Mesma grade de cards do catálogo, reaproveitando o estilo já criado -->
<div class="row g-4 mb-5">
    <?php foreach ($destaques as $produto): ?>
    <div class="col-md-4 col-sm-6">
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
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Por que comprar na Tech Loja: reforça confiança, comum em home de e-commerce -->
<div class="home-badges mb-5">
    <div class="home-badge">
        <span class="home-badge__icone">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
        </span>
        <div>
            <strong>Entrega rápida</strong>
            <p class="text-muted mb-0">Envio pra todo o Brasil com rastreio do pedido.</p>
        </div>
    </div>
    <div class="home-badge">
        <span class="home-badge__icone">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </span>
        <div>
            <strong>Compra segura</strong>
            <p class="text-muted mb-0">Seus dados e pagamentos sempre protegidos.</p>
        </div>
    </div>
    <div class="home-badge">
        <span class="home-badge__icone">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
        </span>
        <div>
            <strong>Suporte especializado</strong>
            <p class="text-muted mb-0">Time preparado pra ajudar em qualquer dúvida.</p>
        </div>
    </div>
    <div class="home-badge">
        <span class="home-badge__icone">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>
        </span>
        <div>
            <strong>Garantia em todos os produtos</strong>
            <p class="text-muted mb-0">Qualidade testada e garantida pela loja.</p>
        </div>
    </div>
</div>

<?php if (!isset($_SESSION['admin_id'])): ?>
<!-- Informações institucionais e de contato — pro cliente e também pro visitante -->
<div class="home-info-section">
    <div class="row g-4">
        <div class="col-md-7">
            <h2 class="h5 mb-3">Sobre a Tech Loja</h2>
            <p class="text-muted mb-0">
                A Tech Loja é uma loja virtual de eletrônicos, periféricos e acessórios gamer,
                desenvolvida como projeto acadêmico do curso de Engenharia de Software.
                Nosso objetivo é reunir bons produtos de tecnologia com uma experiência de compra simples,
                rápida e organizada — do catálogo até o acompanhamento dos seus pedidos.
            </p>
        </div>
        <div class="col-md-5">
            <h2 class="h5 mb-3">Fale com a gente</h2>
            <ul class="home-contact-list">
                <li>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    (11) 4002-8922
                </li>
                <li>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    contato@techloja.com.br
                </li>
                <li>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    Seg a Sex, 9h às 18h
                </li>
                <li>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    São Paulo - SP
                </li>
            </ul>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
