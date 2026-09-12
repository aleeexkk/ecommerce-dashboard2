// Define exatamente o formato de cada venda que vem da API
interface Venda {
    id_pedido: number;
    id_pessoa: number;
    nome_cliente: string;
    nome_produto: string;
    quantidade: string;
    preco_unitario: string;
    data_pedido: string;
}

// Define exatamente o formato de cada produto que vem da API
interface Produto {
    id_produto: number;
    nome: string;
    categoria: string;
    preco: string;
    estoque: number;
}

// Um item do ranking de produtos mais vendidos
interface RankingItem {
    nome: string;
    quantidade: number;
}

// Busca as vendas na API em PHP, com tratamento de erro (async/await + try/catch)
async function buscarVendas(): Promise<Venda[]> {
    try {
        const resposta = await fetch('api/vendas.php');
        if (!resposta.ok) {
            throw new Error('Erro ao buscar dados da API');
        }
        const dados: Venda[] = await resposta.json();
        return dados;
    } catch (erro) {
        console.error('Falha ao carregar vendas:', erro);
        return [];
    }
}

// Busca os produtos na API em PHP, com o mesmo tratamento de erro
async function buscarProdutos(): Promise<Produto[]> {
    try {
        const resposta = await fetch('api/produtos.php');
        if (!resposta.ok) {
            throw new Error('Erro ao buscar produtos da API');
        }
        const dados: Produto[] = await resposta.json();
        return dados;
    } catch (erro) {
        console.error('Falha ao carregar produtos:', erro);
        return [];
    }
}

// Soma quantidade x preço de todas as vendas (reduce = acumulador)
function calcularFaturamentoTotal(vendas: Venda[]): number {
    return vendas.reduce((total, venda) => {
        return total + (Number(venda.quantidade) * Number(venda.preco_unitario));
    }, 0);
}

// Conta quantos pedidos DIFERENTES existem (um Set só guarda valores únicos)
function calcularTotalPedidos(vendas: Venda[]): number {
    const idsUnicos = new Set(vendas.map((venda) => venda.id_pedido));
    return idsUnicos.size;
}

// Conta quantos clientes DIFERENTES já compraram alguma coisa
function calcularClientesAtivos(vendas: Venda[]): number {
    const idsUnicos = new Set(vendas.map((venda) => venda.id_pessoa));
    return idsUnicos.size;
}

// Ticket médio = faturamento total dividido pelo número de pedidos
function calcularTicketMedio(faturamentoTotal: number, totalPedidos: number): number {
    return totalPedidos > 0 ? faturamentoTotal / totalPedidos : 0;
}

// Soma quantas unidades de cada produto foram vendidas, e devolve a lista
// já ordenada do mais vendido pro menos vendido
function calcularRankingProdutos(vendas: Venda[]): RankingItem[] {
    const contagem: Record<string, number> = {};

    for (const venda of vendas) {
        const quantidade = Number(venda.quantidade);
        contagem[venda.nome_produto] = (contagem[venda.nome_produto] || 0) + quantidade;
    }

    return Object.entries(contagem)
        .map(([nome, quantidade]) => ({ nome, quantidade }))
        .sort((a, b) => b.quantidade - a.quantidade);
}

// Filtra só os produtos com estoque igual ou abaixo do limite (ex: estoque crítico)
function filtrarEstoqueCritico(produtos: Produto[], limite: number): Produto[] {
    return produtos.filter((produto) => produto.estoque <= limite);
}

// Formata número pra Real brasileiro (R$ 1.234,56)
function formatarMoeda(valor: number): string {
    return valor.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

// Escapa texto antes de jogar dentro de innerHTML — nome de cliente/produto vem
// do banco (alguém digitou no cadastro), então sem isso um nome tipo
// "<img src=x onerror=...>" executaria no painel do admin
function escapeHtml(texto: string): string {
    return texto
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Transforma cada venda numa linha <tr> de tabela (map = 1 venda vira 1 linha)
function renderizarTabelaVendas(vendas: Venda[]): string {
    return vendas.map((venda) => {
        const subtotal = Number(venda.quantidade) * Number(venda.preco_unitario);
        return `
            <tr>
                <td>${escapeHtml(venda.nome_cliente)}</td>
                <td>${escapeHtml(venda.nome_produto)}</td>
                <td>${venda.quantidade}</td>
                <td>${formatarMoeda(subtotal)}</td>
            </tr>
        `;
    }).join('');
}

// Transforma cada produto crítico num item <li> de lista
function renderizarEstoqueCritico(produtos: Produto[]): string {
    return produtos.map((produto) => {
        return `<li>${escapeHtml(produto.nome)} — ${produto.estoque} unidades</li>`;
    }).join('');
}

// Monta as barrinhas do ranking dos produtos mais vendidos (top N)
function renderizarRankingProdutos(ranking: RankingItem[], limite: number): string {
    const top = ranking.slice(0, limite);
    if (top.length === 0) {
        return '<p class="text-muted mb-0">Nenhuma venda registrada ainda.</p>';
    }

    const maiorQuantidade = top[0].quantidade;

    return top.map((item, indice) => {
        const porcentagem = maiorQuantidade > 0 ? (item.quantidade / maiorQuantidade) * 100 : 0;
        return `
            <div class="rank-row" title="${item.quantidade} unidades vendidas">
                <span class="rank-pos">${indice + 1}º</span>
                <div class="rank-body">
                    <div class="rank-label-row">
                        <span class="rank-name">${escapeHtml(item.nome)}</span>
                        <span class="rank-value">${item.quantidade} un.</span>
                    </div>
                    <div class="rank-track">
                        <div class="rank-fill" style="width: ${porcentagem}%"></div>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

buscarVendas().then((vendas) => {
    const faturamento = calcularFaturamentoTotal(vendas);
    const totalPedidos = calcularTotalPedidos(vendas);
    const clientesAtivos = calcularClientesAtivos(vendas);
    const ticketMedio = calcularTicketMedio(faturamento, totalPedidos);
    const ranking = calcularRankingProdutos(vendas);

    const elementoFaturamento = document.getElementById('faturamento-total');
    const elementoTotalPedidos = document.getElementById('total-pedidos');
    const elementoTicketMedio = document.getElementById('ticket-medio');
    const elementoClientesAtivos = document.getElementById('clientes-ativos');
    const elementoRanking = document.getElementById('ranking-produtos');
    const tabelaVendas = document.getElementById('tabela-vendas');

    if (elementoFaturamento) {
        elementoFaturamento.textContent = formatarMoeda(faturamento);
    }
    if (elementoTotalPedidos) {
        elementoTotalPedidos.textContent = String(totalPedidos);
    }
    if (elementoTicketMedio) {
        elementoTicketMedio.textContent = formatarMoeda(ticketMedio);
    }
    if (elementoClientesAtivos) {
        elementoClientesAtivos.textContent = String(clientesAtivos);
    }
    if (elementoRanking) {
        elementoRanking.innerHTML = renderizarRankingProdutos(ranking, 3);
    }
    if (tabelaVendas) {
        tabelaVendas.innerHTML = vendas.length > 0
            ? renderizarTabelaVendas(vendas)
            : '<tr><td colspan="4">Nenhuma venda registrada ainda.</td></tr>';
    }
});

buscarProdutos().then((produtos) => {
    // Considera "crítico" estoque de 10 unidades ou menos
    const criticos = filtrarEstoqueCritico(produtos, 10);

    const listaCriticos = document.getElementById('lista-estoque-critico');
    const elementoProdutosCadastrados = document.getElementById('produtos-cadastrados');

    if (listaCriticos) {
        listaCriticos.innerHTML = criticos.length > 0
            ? renderizarEstoqueCritico(criticos)
            : '<li>Nenhum produto com estoque crítico.</li>';
    }
    if (elementoProdutosCadastrados) {
        elementoProdutosCadastrados.textContent = String(produtos.length);
    }
});
