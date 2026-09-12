<?php
require '../config.php';
require '../includes/auth.php';

// Só admin logado pode acessar essa API
header('Content-Type: application/json');
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(["erro" => "Não autorizado."]);
    exit;
}

try {
    $stmt = $pdo->query("SELECT id_produto, nome, categoria, preco, estoque FROM produto ORDER BY nome");
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($produtos);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["erro" => "Não foi possível carregar os produtos."]);
}