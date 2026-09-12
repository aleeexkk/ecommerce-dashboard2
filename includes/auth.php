<?php
// Verifica se o admin está logado. Se não estiver, bloqueia o acesso à página.
// Usa BASE_URL (não "login.php" direto) porque essa função é chamada tanto de
// páginas na raiz (index.php) quanto de dentro de admin/ — um redirect relativo
// simples ia bater na pasta errada dependendo de onde essa função foi chamada.
function protegerPaginaAdmin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: " . BASE_URL . "/login.php");
        exit;
    }
}