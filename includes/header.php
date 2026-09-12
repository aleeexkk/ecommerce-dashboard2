<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Tech Loja</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php // "?v=" com a data de modificação do arquivo: força o navegador a buscar o CSS atualizado
    // sempre que a gente mexe no style.css, em vez de continuar usando uma cópia antiga do cache ?>
    <link href="<?= BASE_URL ?>/css/style.css?v=<?= @filemtime(__DIR__ . '/../css/style.css') ?: time() ?>" rel="stylesheet">
</head>
<body>

<?php
// Nome do arquivo da página atual (ex: "catalogo.php"), pra saber qual link destacar no menu
// (basename ignora a pasta, então funciona igual pra admin/produtos.php ou loja/home.php)
$pagina_atual = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar navbar-expand-lg navbar-dark site-navbar">
    <div class="container">
        <?php // Esse menu aparece em toda página (raiz, admin/ e loja/), então todo link
        // aqui usa BASE_URL (caminho a partir da raiz do site) em vez de caminho relativo —
        // assim funciona igual não importa de qual pasta a página atual faz parte. ?>
        <a class="navbar-brand" href="<?= isset($_SESSION['admin_id']) ? BASE_URL . '/index.php' : BASE_URL . '/loja/home.php' ?>">
            <!-- Ícone pequeno de "nós conectados", reforçando a identidade visual de circuito da loja -->
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="12" cy="5" r="2.2" fill="currentColor"/>
                <circle cx="5" cy="19" r="2.2" fill="currentColor"/>
                <circle cx="19" cy="19" r="2.2" fill="currentColor"/>
                <path d="M12 7.2V12M12 12L5 16.8M12 12L19 16.8" stroke="currentColor" stroke-width="1.5"/>
            </svg>
            Tech Loja
        </a>
        <div class="navbar-nav">
            <?php if (isset($_SESSION['admin_id'])): ?>
                <!-- Menu do ADMIN: navegação de cliente (Home/Catálogo) + funções exclusivas de admin -->
                <a class="nav-link <?= $pagina_atual === 'home.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/loja/home.php">Home</a>
                <a class="nav-link <?= $pagina_atual === 'catalogo.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/loja/catalogo.php">Catálogo</a>
                <span class="nav-divider"></span>
                <a class="nav-link <?= $pagina_atual === 'index.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">Dashboard</a>
                <a class="nav-link <?= $pagina_atual === 'produtos.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/produtos.php">Produtos</a>
                <a class="nav-link <?= $pagina_atual === 'pedidos.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/pedidos.php">Pedidos</a>
                <a class="nav-link nav-link-sair" href="<?= BASE_URL ?>/logout.php">Sair</a>
            <?php elseif (isset($_SESSION['cliente_id'])): ?>
                <!-- Menu do CLIENTE -->
                <a class="nav-link <?= $pagina_atual === 'home.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/loja/home.php">Home</a>
                <a class="nav-link <?= $pagina_atual === 'catalogo.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/loja/catalogo.php">Catálogo</a>
                <a class="nav-link <?= $pagina_atual === 'meus_pedidos.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/loja/meus_pedidos.php">Meus Pedidos</a>
                <a class="nav-link nav-link-sair" href="<?= BASE_URL ?>/logout.php">Sair</a>
            <?php else: ?>
                <!-- Visitante (não logado): já pode navegar pelo site, só não compra -->
                <a class="nav-link <?= $pagina_atual === 'home.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/loja/home.php">Home</a>
                <a class="nav-link <?= $pagina_atual === 'catalogo.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/loja/catalogo.php">Catálogo</a>
                <span class="nav-divider"></span>
                <a class="nav-link <?= $pagina_atual === 'login.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/login.php">Entrar</a>
                <a class="nav-link <?= $pagina_atual === 'cadastro.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/cadastro.php">Cadastre-se</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container mt-4">