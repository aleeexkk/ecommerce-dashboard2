<?php
session_start(); // Inicia o sistema de sessão do PHP (necessário pra login funcionar)

// Caminho da pasta do projeto dentro do htdocs, usado como prefixo em todo
// link/menu/redirect interno do site (ex: BASE_URL . '/admin/produtos.php').
// Com isso um link funciona igual não importa se a página atual está na raiz,
// em admin/ ou em loja/ — sem precisar contar quantos "../" cada pasta precisa.
define('BASE_URL', '/ecommerce-dashboard');

$host = "localhost";
$dbname = "tech_loja";
$user = "root";
$senha = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $senha);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}