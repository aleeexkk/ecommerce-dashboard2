USE tech_loja;

DROP FUNCTION IF EXISTS fn_calcular_total;
DROP TRIGGER IF EXISTS trg_preco_positivo;
DROP PROCEDURE IF EXISTS sp_listar_vendas;
DROP VIEW IF EXISTS vw_vendas;

DROP TABLE IF EXISTS item_pedido;
DROP TABLE IF EXISTS pedido;
DROP TABLE IF EXISTS produto;
DROP TABLE IF EXISTS endereco;
DROP TABLE IF EXISTS pessoa;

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
    id_produto  INT PRIMARY KEY AUTO_INCREMENT,
    nome        VARCHAR(100) NOT NULL,
    categoria   VARCHAR(50) NOT NULL,
    preco       DECIMAL(10,2) NOT NULL,
    estoque     INT NOT NULL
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

INSERT INTO pessoa (nome, email, senha)
VALUES ('Joao Teste', 'joao@teste.com', 'senha123');

INSERT INTO produto (nome, categoria, preco, estoque)
VALUES ('Caixa de Som', 'Eletronicos', 1500.00, 45);

INSERT INTO pedido (id_pessoa)
VALUES (1);

INSERT INTO item_pedido (id_pedido, id_produto, quantidade, preco_unitario)
VALUES (1, 1, 20, 2300.00);

CREATE VIEW vw_vendas AS
SELECT
    pessoa.nome  AS nome_cliente,
    produto.nome AS nome_produto,
    item_pedido.quantidade,
    item_pedido.preco_unitario,
    pedido.data_pedido
FROM item_pedido
JOIN pedido  ON item_pedido.id_pedido  = pedido.id_pedido
JOIN produto ON item_pedido.id_produto = produto.id_produto
JOIN pessoa  ON pedido.id_pessoa       = pessoa.id_pessoa;

WITH vendas AS (
    SELECT
        pessoa.nome,
        SUM(item_pedido.quantidade * item_pedido.preco_unitario) AS total_gasto
    FROM item_pedido
    JOIN pedido  ON item_pedido.id_pedido  = pedido.id_pedido
    JOIN produto ON item_pedido.id_produto = produto.id_produto
    JOIN pessoa  ON pedido.id_pessoa       = pessoa.id_pessoa
    GROUP BY pessoa.nome
)
SELECT * FROM vendas;

DELIMITER $$

CREATE PROCEDURE sp_listar_vendas()
BEGIN
    SELECT * FROM vw_vendas;
END $$

DELIMITER ;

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

DELIMITER $$

CREATE FUNCTION fn_calcular_total(quantidade INT, preco DECIMAL(10,2))
RETURNS DECIMAL(10,2)
DETERMINISTIC
BEGIN
    RETURN quantidade * preco;
END $$

DELIMITER ;

SELECT * FROM vw_vendas;

CALL sp_listar_vendas();

UPDATE produto SET preco = -100 WHERE id_produto = 1;
SELECT * FROM produto;

SELECT fn_calcular_total(20, 2300.00);