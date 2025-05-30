<?php
// Definir variável para habilitar/desabilitar logs de depuração
$ENABLE_DEBUG_LOGS = false;

session_start();

// Verificar se o usuário está autenticado
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Por favor, faça login para acessar o sistema.";
    header('Location: index.php');
    exit;
}

require 'config.db.php';

// Obter user_id da sessão
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validar dados recebidos
        $precos = isset($_POST['preco']) ? $_POST['preco'] : [];
        $intervalos = [
            ['kwh_min' => 0, 'kwh_max' => 80],
            ['kwh_min' => 81, 'kwh_max' => 100],
            ['kwh_min' => 101, 'kwh_max' => 140],
            ['kwh_min' => 141, 'kwh_max' => 200],
            ['kwh_min' => 201, 'kwh_max' => 300],
            ['kwh_min' => 301, 'kwh_max' => 400],
            ['kwh_min' => 401, 'kwh_max' => 500],
            ['kwh_min' => 501, 'kwh_max' => 600],
            ['kwh_min' => 601, 'kwh_max' => 700],
            ['kwh_min' => 701, 'kwh_max' => 800],
            ['kwh_min' => 801, 'kwh_max' => 900],
            ['kwh_min' => 901, 'kwh_max' => 1000],
            ['kwh_min' => 1001, 'kwh_max' => 2000],
            ['kwh_min' => 2001, 'kwh_max' => 3000],
            ['kwh_min' => 3001, 'kwh_max' => 4000],
            ['kwh_min' => 4001, 'kwh_max' => 5000],
            ['kwh_min' => 5001, 'kwh_max' => 6000],
            ['kwh_min' => 6001, 'kwh_max' => 7000],
            ['kwh_min' => 7001, 'kwh_max' => 8000],
            ['kwh_min' => 8001, 'kwh_max' => 9000],
            ['kwh_min' => 9001, 'kwh_max' => 10000],
            ['kwh_min' => 10001, 'kwh_max' => 15000],
            ['kwh_min' => 15001, 'kwh_max' => 20000],
            ['kwh_min' => 20001, 'kwh_max' => 25000],
            ['kwh_min' => 25001, 'kwh_max' => 30000],
            ['kwh_min' => 30001, 'kwh_max' => 35000],
            ['kwh_min' => 35001, 'kwh_max' => 40000],
            ['kwh_min' => 40001, 'kwh_max' => 45000],
            ['kwh_min' => 45001, 'kwh_max' => 50000],
            ['kwh_min' => 50001, 'kwh_max' => 75000],
            ['kwh_min' => 75001, 'kwh_max' => 100000],
            ['kwh_min' => 100001, 'kwh_max' => 200000],
            ['kwh_min' => 200001, 'kwh_max' => PHP_INT_MAX]
        ];

        if (count($precos) !== count($intervalos)) {
            throw new Exception("Número inválido de preços fornecidos.");
        }

        $taxas = [];
        foreach ($intervalos as $index => $intervalo) {
            $preco = isset($precos[$index]) ? floatval(str_replace(',', '.', $precos[$index])) : null;
            if ($preco === null || $preco < 0) {
                throw new Exception("Preço inválido para o intervalo {$intervalo['kwh_min']}-{$intervalo['kwh_max']} kWh.");
            }
            $taxas[] = [
                'kwh_min' => $intervalo['kwh_min'],
                'kwh_max' => $intervalo['kwh_max'],
                'preco' => $preco
            ];
        }

        // Verificar se o registro existe
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM taxa_iluminacao_publica WHERE user_id = ?");
        $stmt->execute([$user_id]);
        if ($stmt->fetchColumn() == 0) {
            throw new Exception("Nenhuma configuração de taxas encontrada para este usuário.");
        }

        // Iniciar transação
        $pdo->beginTransaction();

        // Atualizar taxas de iluminação pública
        $taxas_json = json_encode($taxas);
        $stmt = $pdo->prepare("UPDATE taxa_iluminacao_publica SET configuracao = ? WHERE user_id = ?");
        $stmt->execute([$taxas_json, $user_id]);

        // Confirmar transação
        $pdo->commit();

        $_SESSION['success_message'] = "Taxas de iluminação pública atualizadas com sucesso!";
        header('Location: sistema.php');
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error_message'] = "Erro ao atualizar taxas: " . $e->getMessage();
        if ($ENABLE_DEBUG_LOGS) {
            error_log("Erro em classe.php: " . $e->getMessage());
        }
        header('Location: sistema.php');
        exit;
    }
} else {
    // Método não permitido
    $_SESSION['error_message'] = "Método de requisição inválido.";
    header('Location: sistema.php');
    exit;
}