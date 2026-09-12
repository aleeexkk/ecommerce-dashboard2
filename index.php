<?php
require 'config.php';
require 'includes/auth.php';
protegerPaginaAdmin(); // Bloqueia se não estiver logado
require 'includes/header.php';
?>

<h1>Painel administrativo</h1>
<p class="text-muted mb-4">Acompanhe o desempenho da Tech Loja em tempo real.</p>

<!-- Indicadores principais (KPIs) — calculados no TypeScript a partir da API de vendas -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card card-stat h-100">
            <div class="card-body">
                <h6 class="card-subtitle text-muted">Faturamento Total</h6>
                <p class="card-text fs-4" id="faturamento-total">Carregando...</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-stat h-100">
            <div class="card-body">
                <h6 class="card-subtitle text-muted">Total de Pedidos</h6>
                <p class="card-text fs-4" id="total-pedidos">Carregando...</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-stat h-100">
            <div class="card-body">
                <h6 class="card-subtitle text-muted">Ticket Médio</h6>
                <p class="card-text fs-4" id="ticket-medio">Carregando...</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-stat h-100">
            <div class="card-body">
                <h6 class="card-subtitle text-muted">Clientes Ativos</h6>
                <p class="card-text fs-4" id="clientes-ativos">Carregando...</p>
            </div>
        </div>
    </div>
</div>

<!-- Ranking dos mais vendidos + estoque crítico, lado a lado -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="card-subtitle text-muted mb-3">Top 3 Produtos Mais Vendidos</h6>
                <div id="ranking-produtos" class="rank-list">
                    <p class="text-muted mb-0">Carregando...</p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="card-subtitle text-muted mb-0">Estoque Crítico (≤ 10 unidades)</h6>
                    <span class="text-muted small"><span id="produtos-cadastrados">–</span> produtos cadastrados</span>
                </div>
                <ul id="lista-estoque-critico" class="mb-0">
                    <li>Carregando...</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<h2 class="h4 mb-3">Todas as Vendas</h2>
<div class="card">
    <div class="card-body">
        <table class="table table-striped mb-0">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Produto</th>
                    <th>Quantidade</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody id="tabela-vendas">
                <!-- Preenchido dinamicamente pelo TypeScript -->
            </tbody>
        </table>
    </div>
</div>

<?php // mesmo truque do CSS: sem isso, o navegador guardava a versão antiga do
// dashboard.js em cache e nunca chegava a rodar o código novo (por isso os
// cards ficavam "Carregando..." pra sempre — o script antigo nem sabia que
// esses elementos existiam) ?>
<script src="js/dashboard.js?v=<?= @filemtime(__DIR__ . '/js/dashboard.js') ?: time() ?>"></script>

<?php
require 'includes/footer.php';
?>
