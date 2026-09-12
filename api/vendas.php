<?php
require '../config.php';
require '../includes/auth.php';

// Diz ao navegador que a resposta é JSON, não HTML
header('Content-Type: application/json');

// Só admin logado pode acessar essa API (mesma regra da api/produtos.php)
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(["erro" => "Não autorizado."]);
    exit;
}

// Filtro/paginação opcionais via querystring (ex.: api/vendas.php?id_pessoa=2&limite=10&offset=0).
// Sem parâmetro nenhum, o comportamento é o mesmo de antes (lista tudo) — o
// dashboard.js atual não manda nada, então continua funcionando sem mudanças.
$id_pessoa = isset($_GET['id_pessoa']) && $_GET['id_pessoa'] !== '' ? (int)$_GET['id_pessoa'] : null;
$limite    = isset($_GET['limite'])    && $_GET['limite']    !== '' ? (int)$_GET['limite']    : null;
$offset    = isset($_GET['offset'])    && $_GET['offset']    !== '' ? (int)$_GET['offset']    : null;

try {
    $stmt = $pdo->prepare("CALL sp_listar_vendas(:id_pessoa, :limite, :offset)");
    $stmt->bindValue(':id_pessoa', $id_pessoa, $id_pessoa === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':limite', $limite, $limite === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, $offset === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->execute();
    $vendas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($vendas);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["erro" => "Não foi possível carregar as vendas."]);
}