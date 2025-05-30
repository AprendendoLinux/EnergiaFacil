<?php
// Definir variável para habilitar/desabilitar logs de depuração
$ENABLE_DEBUG_LOGS = false;

// Configurações do banco de dados
$host = getenv('DB_HOST') ?: 'mysql-server';
$dbname = getenv('DB_NAME') ?: 'dev';
$username = getenv('DB_USER') ?: 'dev';
$password = getenv('DB_PASS') ?: '123@Mudar';

try {
    // Configurar conexão com PDO
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ];
    $pdo = new PDO($dsn, $username, $password, $options);

    if ($ENABLE_DEBUG_LOGS) {
        error_log("Conexão com o banco de dados '$dbname' estabelecida com sucesso.");
    }
} catch (PDOException $e) {
    if ($ENABLE_DEBUG_LOGS) {
        error_log("Erro na conexão com o banco de dados: " . $e->getMessage());
    }
    // Armazenar mensagem de erro na sessão para exibição
    session_start();
    $_SESSION['error_message'] = "Erro ao conectar ao banco de dados: " . $e->getMessage();
    header('Location: index.php');
    exit;
}
?>