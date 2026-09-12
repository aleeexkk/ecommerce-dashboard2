<?php
require 'config.php';

$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Limpa qualquer sessão anterior antes de tentar logar de novo
    unset($_SESSION['admin_id']);
    unset($_SESSION['cliente_id']);

    $email = $_POST['email'];
    $senha = $_POST['senha'];

    // Primeiro tenta encontrar como ADMIN
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE email = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($senha, $admin['senha'])) {
        $_SESSION['admin_id'] = $admin['id_admin'];
        header("Location: index.php");
        exit;
    }

    // Se não é admin, tenta encontrar como CLIENTE (pessoa)
    $stmt = $pdo->prepare("SELECT * FROM pessoa WHERE email = ?");
    $stmt->execute([$email]);
    $cliente = $stmt->fetch();

    if ($cliente && password_verify($senha, $cliente['senha'])) {
        $_SESSION['cliente_id'] = $cliente['id_pessoa'];
        header("Location: " . BASE_URL . "/loja/home.php"); // home.php agora mora em loja/
        exit; // faltava esse exit: sem ele, o código continuava e sobrescrevia com "senha incorreta" mesmo no login certo
    }

    $erro = "Email ou senha incorretos.";
}

// Agora usa o mesmo header/footer do resto do site, em vez de um HTML solto e sem estilo
require 'includes/header.php';
?>

<div class="auth-card mx-auto">
    <h1 class="h3 mb-3">Entrar</h1>

    <?php if ($erro): ?>
        <div class="alert alert-danger"><?= $erro ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Senha</label>
            <input type="password" name="senha" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Entrar</button>
    </form>

    <p class="mt-3 mb-0 text-center">Não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
</div>

<?php require 'includes/footer.php'; ?>
