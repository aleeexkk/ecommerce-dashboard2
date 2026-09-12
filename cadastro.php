<?php
require 'config.php';

$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];

    // Validação no servidor — o "required"/"minlength" do HTML é só uma ajuda
    // visual, não impede alguém de mandar um POST direto sem passar pelo formulário
    if ($nome === '' || $email === '' || $senha === '') {
        $erro = "Preencha todos os campos.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "Digite um email válido.";
    } elseif (strlen($senha) < 6) {
        $erro = "A senha precisa ter pelo menos 6 caracteres.";
    } else {
        // Criptografa a senha antes de guardar (nunca salvar senha em texto puro)
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO pessoa (nome, email, senha) VALUES (?, ?, ?)");
            $stmt->execute([$nome, $email, $senha_hash]);

            // Cadastro deu certo: manda pro login, pra entrar com a conta nova
            header("Location: login.php");
            exit;
        } catch (PDOException $e) {
            // Erro 23000 = violação de UNIQUE (email já cadastrado)
            if ($e->getCode() == 23000) {
                $erro = "Esse email já está cadastrado.";
            } else {
                $erro = "Não foi possível concluir o cadastro.";
            }
        }
    }
}

// Agora usa o mesmo header/footer do resto do site, em vez de um HTML solto e sem estilo
require 'includes/header.php';
?>

<div class="auth-card mx-auto">
    <h1 class="h3 mb-3">Criar Conta</h1>

    <?php if ($erro): ?>
        <div class="alert alert-danger"><?= $erro ?></div>
    <?php endif; ?>

    <form method="POST" action="cadastro.php">
        <div class="mb-3">
            <label class="form-label">Nome</label>
            <input type="text" name="nome" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Senha</label>
            <input type="password" name="senha" class="form-control" required minlength="6">
        </div>
        <button type="submit" class="btn btn-primary w-100">Cadastrar</button>
    </form>

    <p class="mt-3 mb-0 text-center">Já tem conta? <a href="login.php">Entrar</a></p>
</div>

<?php require 'includes/footer.php'; ?>
