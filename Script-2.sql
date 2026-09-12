USE tech_loja;

-- Remove objetos existentes, na ordem certa (dependências primeiro)
DROP FUNCTION IF EXISTS fn_calcular_total;
DROP TRIGGER IF EXISTS trg_preco_positivo;
DROP PROCEDURE IF EXISTS sp_listar_vendas;
DROP VIEW IF EXISTS vw_faturamento_por_produto;
DROP VIEW IF EXISTS vw_vendas;

DROP TABLE IF EXISTS avaliacao;
DROP TABLE IF EXISTS item_pedido;
DROP TABLE IF EXISTS pedido;
DROP TABLE IF EXISTS produto;
DROP TABLE IF EXISTS endereco;
DROP TABLE IF EXISTS pessoa;
DROP TABLE IF EXISTS admin;

-- ===== TABELAS =====

CREATE TABLE pessoa (
    id_pessoa      INT PRIMARY KEY AUTO_INCREMENT,
    nome           VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NOT NULL UNIQUE,
    senha          VARCHAR(255) NOT NULL,
    data_cadastro  DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE endereco (
    id_endereco  INT PRIMARY KEY AUTO_INCREMENT,
    id_pessoa    INT NOT NULL,
    rua          VARCHAR(100) NOT NULL,
    numero       VARCHAR(100) NOT NULL,
    cidade       VARCHAR(100) NOT NULL,
    estado       VARCHAR(100) NOT NULL,
    cep          VARCHAR(100) NOT NULL,
    FOREIGN KEY (id_pessoa) REFERENCES pessoa (id_pessoa)
);

CREATE TABLE produto (
    id_produto   INT PRIMARY KEY AUTO_INCREMENT,
    nome         VARCHAR(100) NOT NULL,
    categoria    VARCHAR(50) NOT NULL,
    preco        DECIMAL(10,2) NOT NULL,
    estoque      INT NOT NULL,
    observacoes  TEXT NULL,
    imagem       VARCHAR(255) NULL
);

CREATE TABLE pedido (
    id_pedido    INT PRIMARY KEY AUTO_INCREMENT,
    id_pessoa    INT NOT NULL,
    data_pedido  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pessoa) REFERENCES pessoa (id_pessoa)
);

CREATE TABLE item_pedido (
    id_item          INT PRIMARY KEY AUTO_INCREMENT,
    id_pedido        INT NOT NULL,
    id_produto       INT NOT NULL,
    quantidade       INT NOT NULL,
    preco_unitario   DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_pedido)  REFERENCES pedido (id_pedido),
    FOREIGN KEY (id_produto) REFERENCES produto (id_produto)
);

CREATE TABLE admin (
    id_admin  INT AUTO_INCREMENT PRIMARY KEY,
    email     VARCHAR(100) NOT NULL UNIQUE,
    senha     VARCHAR(255) NOT NULL
);

-- Avaliações de clientes sobre produtos (nota 1-5 + comentário), usada na
-- tela de detalhes do produto. Criada depois de produto/pessoa porque
-- depende das duas (FK) e some em cascata se o produto ou o cliente for excluído.
CREATE TABLE avaliacao (
    id_avaliacao     INT PRIMARY KEY AUTO_INCREMENT,
    id_produto       INT NOT NULL,
    id_pessoa        INT NOT NULL,
    comentario       TEXT NOT NULL,
    nota             TINYINT NOT NULL DEFAULT 5,
    data_avaliacao   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_produto) REFERENCES produto (id_produto) ON DELETE CASCADE,
    FOREIGN KEY (id_pessoa)  REFERENCES pessoa (id_pessoa) ON DELETE CASCADE
);

-- ===== DADOS DE TESTE (SEED) =====

-- Senha com hash de verdade (password_hash / PASSWORD_DEFAULT) pra "senha123" —
-- antes estava salva em texto puro, o que fazia o login desse cliente de teste
-- falhar sempre (password_verify nunca bate com texto puro, só com hash)
INSERT INTO pessoa (nome, email, senha)
VALUES ('Joao Teste', 'joao@teste.com', '$2y$12$x4N5iSCdhrdVcwOOjwBQaeqfz.QZUnA7YY08YF4nAQ.cnhQmtkd7e');

INSERT INTO produto (nome, categoria, preco, estoque)
VALUES ('Caixa de Som', 'Eletronicos', 1500.00, 45);

INSERT INTO pedido (id_pessoa)
VALUES (1);

INSERT INTO item_pedido (id_pedido, id_produto, quantidade, preco_unitario)
VALUES (1, 1, 20, 2300.00);

-- Admin de teste (email adm@techloja.com) já com o hash final direto —
-- antes esse INSERT vinha seguido de um UPDATE trocando a senha logo em
-- seguida, o que não fazia diferença no resultado, só deixava o script confuso
INSERT INTO admin (email, senha)
VALUES ('adm@techloja.com', '$2y$10$r7DgrE1YZ0gNkiGzzo3Nduq4tOzDgcxKPRyu1jqGL22cRHR8.D2CC');

-- Avaliações fictícias de exemplo, só pra a tela de produto não ficar vazia numa demonstração
INSERT INTO avaliacao (id_produto, id_pessoa, comentario, nota)
VALUES
    (1, 1, 'Som muito bom pro preço, chegou rápido e bem embalado.', 5),
    (1, 1, 'Boa caixa, só achei a bateria um pouco curta no volume máximo.', 4);

-- ===== VIEWS =====
-- id_pedido e id_pessoa entraram depois (além dos campos originais) pra dar pro
-- dashboard contar pedidos e clientes distintos sem precisar de outra consulta
CREATE VIEW vw_vendas AS
SELECT
    pessoa.nome  AS nome_cliente,
    produto.nome AS nome_produto,
    item_pedido.quantidade,
    item_pedido.preco_unitario,
    pedido.data_pedido,
    pedido.id_pedido,
    pessoa.id_pessoa
FROM item_pedido
JOIN pedido  ON item_pedido.id_pedido  = pedido.id_pedido
JOIN produto ON item_pedido.id_produto = produto.id_produto
JOIN pessoa  ON pedido.id_pessoa       = pessoa.id_pessoa;

-- Faturamento agregado por produto (quantidade e total vendido). Usa LEFT JOIN
-- de propósito pra produtos que nunca venderam nada aparecerem com 0, em vez de
-- simplesmente sumirem da view.
CREATE VIEW vw_faturamento_por_produto AS
SELECT
    produto.id_produto,
    produto.nome AS nome_produto,
    produto.categoria,
    COALESCE(SUM(item_pedido.quantidade), 0) AS quantidade_vendida,
    COALESCE(SUM(item_pedido.quantidade * item_pedido.preco_unitario), 0) AS faturamento_total
FROM produto
LEFT JOIN item_pedido ON item_pedido.id_produto = produto.id_produto
GROUP BY produto.id_produto, produto.nome, produto.categoria;

-- ===== STORED PROCEDURE =====
-- Todos os parâmetros são opcionais (passe NULL pra "sem filtro"/"sem limite"):
-- p_id_pessoa filtra por cliente, p_limite/p_offset paginam o resultado. Por
-- dentro usa uma CTE (totais_por_pedido) pra somar o valor de cada pedido antes
-- de juntar com a view de vendas, então cada linha já sai com o total do pedido
-- inteiro além dos dados do item.

DELIMITER $$

CREATE PROCEDURE sp_listar_vendas(
    IN p_id_pessoa INT,
    IN p_limite INT,
    IN p_offset INT
)
BEGIN
    DECLARE v_limite INT DEFAULT COALESCE(p_limite, 1000000);
    DECLARE v_offset INT DEFAULT COALESCE(p_offset, 0);

    WITH totais_por_pedido AS (
        SELECT id_pedido, SUM(quantidade * preco_unitario) AS total_pedido
        FROM item_pedido
        GROUP BY id_pedido
    )
    SELECT
        vw_vendas.nome_cliente,
        vw_vendas.nome_produto,
        vw_vendas.quantidade,
        vw_vendas.preco_unitario,
        vw_vendas.data_pedido,
        vw_vendas.id_pedido,
        vw_vendas.id_pessoa,
        totais_por_pedido.total_pedido
    FROM vw_vendas
    JOIN totais_por_pedido ON totais_por_pedido.id_pedido = vw_vendas.id_pedido
    WHERE p_id_pessoa IS NULL OR vw_vendas.id_pessoa = p_id_pessoa
    ORDER BY vw_vendas.data_pedido DESC
    LIMIT v_limite OFFSET v_offset;
END $$

DELIMITER ;

-- ===== TRIGGER =====

DELIMITER $$

CREATE TRIGGER trg_preco_positivo
BEFORE UPDATE ON produto
FOR EACH ROW
BEGIN
    IF NEW.preco < 0 THEN
        SET NEW.preco = ABS(NEW.preco);
    END IF;
END $$

DELIMITER ;

-- ===== FUNCTION =====

DELIMITER $$

CREATE FUNCTION fn_calcular_total(quantidade INT, preco DECIMAL(10,2))
RETURNS DECIMAL(10,2)
DETERMINISTIC
BEGIN
    RETURN quantidade * preco;
END $$

-- (esse ";" estava um ":" por engano — inofensivo porque era a última linha do
-- script, mas deixava o delimitador do cliente SQL errado se algo viesse depois)
DELIMITER ;

-- =====================================================================
-- CONSULTA DE EXEMPLO — CTE (Common Table Expression)
-- Não faz parte do reset (não cria nada), é só uma consulta pronta pra rodar
-- no DBeaver se precisar mostrar de novo na apresentação: total gasto por cliente.
-- =====================================================================
-- WITH total_por_cliente AS (
--     SELECT
--         pessoa.id_pessoa,
--         pessoa.nome,
--         SUM(item_pedido.quantidade * item_pedido.preco_unitario) AS total_gasto
--     FROM pessoa
--     JOIN pedido      ON pedido.id_pessoa = pessoa.id_pessoa
--     JOIN item_pedido ON item_pedido.id_pedido = pedido.id_pedido
--     GROUP BY pessoa.id_pessoa, pessoa.nome
-- )
-- SELECT * FROM total_por_cliente ORDER BY total_gasto DESC;
