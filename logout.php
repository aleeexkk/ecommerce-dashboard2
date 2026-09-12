<?php
require 'config.php';
session_unset();   // Limpa as variáveis da sessão ($_SESSION fica vazio)
session_destroy(); // Apaga a sessão de vez, deslogando o usuário
header("Location: login.php");
exit;