<?php
// Definir tempo de vida do cookie de sessão (30 dias)
$session_lifetime = 30 * 24 * 60 * 60; // 30 dias em segundos
session_set_cookie_params([
    'lifetime' => $session_lifetime,
    'path' => '/',
    'httponly' => true, // Segurança contra acesso via JavaScript
    'samesite' => 'Lax' // Proteção contra CSRF
]);

session_start();

require 'config.db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mail = trim($_POST['mail']);
    $password = trim($_POST['password']);

    try {
        // Buscar o usuário no banco de dados
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE mail = ?");
        $stmt->execute([$mail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Login bem-sucedido
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['mail'] = $user['mail'];
            if (!$user["ativo"]) {
                header('Location: pagamento_cartao.php');
            } else {

                header('Location: sistema.php');
            }
            exit;
        } else {
            // Credenciais inválidas
            $_SESSION['error_message'] = "E-mail ou senha inválidos.";
            header('Location: index.php');
            exit;
        }
    } catch (PDOException $e) {
        // Não exibir mensagem de erro detalhada ao usuário
        $_SESSION['error_message'] = "Ocorreu um erro ao tentar fazer login. Tente novamente.";
        header('Location: index.php');
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}