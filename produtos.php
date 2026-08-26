<?php
require 'config.php';

$stmt = $pdo->query("SELECT * FROM produto");
$produtos = $stmt->fetchAll();
?>

<?php foreach ($produtos as $produto): ?>
    <p><?= $produto['nome'] ?></p>
<?php endforeach; ?>