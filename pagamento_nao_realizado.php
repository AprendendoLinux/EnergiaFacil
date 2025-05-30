<?php
session_start();

// Definir protocolo e domínio dinamicamente
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$domain = $_SERVER['HTTP_HOST'];

// Incluir configuração do banco de dados
require 'config.db.php';

// Recuperar a mensagem de erro e payment_id da sessão
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';
$payment_id = isset($_SESSION['payment_id']) ? $_SESSION['payment_id'] : null;

// Mapear status_detail para mensagens personalizadas
$status_detail_messages = [
    'cc_rejected_insufficient_amount' => [
        'message' => 'O pagamento foi recusado devido a saldo insuficiente.',
        'action' => 'Por favor, verifique os dados bancários ou tente outro método de pagamento.'
    ],
    'cc_rejected_bad_filled_card_number' => [
        'message' => 'O pagamento foi recusado devido ao número do cartão inválido.',
        'action' => 'Por favor, verifique o número do cartão e tente novamente.'
    ],
    'cc_rejected_bad_filled_date' => [
        'message' => 'O pagamento foi recusado devido à data de vencimento inválida.',
        'action' => 'Por favor, verifique a data de vencimento do cartão e tente novamente.'
    ],
    'cc_rejected_bad_filled_security_code' => [
        'message' => 'O pagamento foi recusado devido ao código de segurança (CVV) inválido.',
        'action' => 'Por favor, verifique o código de segurança do cartão e tente novamente.'
    ],
    'cc_rejected_bad_filled_other' => [
        'message' => 'O pagamento foi recusado devido a dados incorretos.',
        'action' => 'Por favor, revise todos os dados fornecidos e tente novamente.'
    ],
    'cc_rejected_card_disabled' => [
        'message' => 'O pagamento foi recusado porque o cartão está bloqueado ou desativado.',
        'action' => 'Por favor, entre em contato com seu banco ou tente outro método de pagamento.'
    ],
    'cc_rejected_call_for_authorize' => [
        'message' => 'O pagamento foi recusado porque requer autorização.',
        'action' => 'Por favor, entre em contato com seu banco para autorizar a transação e tente novamente.'
    ],
    'cc_rejected_high_risk' => [
        'message' => 'O pagamento foi recusado por motivos de segurança (risco elevado).',
        'action' => 'Por favor, tente usar outro cartão ou entre em contato com nosso suporte.'
    ],
    'cc_rejected_other_reason' => [
        'message' => 'O pagamento foi recusado por um motivo não especificado.',
        'action' => 'Por favor, tente novamente ou entre em contato com nosso suporte.'
    ],
    'unknown' => [
        'message' => 'O pagamento não foi realizado por um motivo desconhecido.',
        'action' => 'Por favor, tente novamente ou entre em contato com nosso suporte.'
    ]
];

// Extrair o status_detail da mensagem de erro, se disponível
$status_detail = 'unknown';
if (!empty($error_message) && preg_match('/Pagamento falhou: ([\w_]+)/', $error_message, $matches)) {
    $status_detail = $matches[1];
}

// Consultar historico_pagamentos se houver payment_id
if ($payment_id) {
    $stmt = $pdo->prepare("SELECT status, obs FROM historico_pagamentos WHERE pagamento_id = ? ORDER BY data DESC LIMIT 1");
    $stmt->execute([$payment_id]);
    $payment_record = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($payment_record) {
        error_log("Registro encontrado em historico_pagamentos: pagamento_id=$payment_id, status={$payment_record['status']}, obs={$payment_record['obs']} as " . date('Y-m-d H:i:s'));
        if ($payment_record['status'] === 'rejected' && preg_match('/Pagamento Rejeitado: ([\w_]+)/', $payment_record['obs'], $matches)) {
            $status_detail = $matches[1];
        }
    } else {
        error_log("Nenhum registro encontrado em historico_pagamentos para pagamento_id=$payment_id as " . date('Y-m-d H:i:s'));
    }
}

// Selecionar a mensagem e ação com base no status_detail
$display_message = $status_detail_messages[$status_detail]['message'] ?? 'O pagamento não foi realizado por um motivo desconhecido.';
$display_action = $status_detail_messages[$status_detail]['action'] ?? 'Por favor, tente novamente ou entre em contato com nosso suporte para assistência.';

// Limpar a mensagem de erro e payment_id da sessão
unset($_SESSION['error_message']);
unset($_SESSION['payment_id']);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamento Não Realizado - Energia Fácil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/index.css">
</head>
<body class="flex flex-col items-center justify-start min-h-screen">

    <!-- Main Content -->
    <div class="container mx-auto text-center mt-24 sm:mt-28 px-4 sm:px-6 lg:px-8" id="mainContent">
        <img src="pic/logo.png" alt="Energia Fácil Logo" class="h-16 sm:h-32 logo mx-auto mb-8">
        <h1 class="text-4xl sm:text-5xl font-bold text-gray-800 mb-5">Pagamento Não Realizado</h1>
        <p class="text-lg sm:text-xl text-gray-600 mb-4 max-w-3xl mx-auto">
            <?php echo htmlspecialchars($display_message, ENT_QUOTES, 'UTF-8'); ?>
        </p>
        <p class="text-base sm:text-lg text-gray-500 mb-8 max-w-3xl mx-auto">
            <?php echo htmlspecialchars($display_action, ENT_QUOTES, 'UTF-8'); ?>
        </p>
        
        <!-- Call-to-Action -->
        <div class="max-w-md mx-auto">
            <a href="<?php echo "$protocol://$domain/pagamento_cartao.php"; ?>">
                <button class="bg-cyan-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-cyan-700 transition-colors w-full max-w-xs shadow-sm">
                    Tentar Novamente
                </button>
            </a>
            <div class="text-center mt-4 space-y-2">
                <p>
                    <a href="mailto:henrique@henrique.tec.br" class="text-cyan-600 hover:underline text-sm">Entrar em Contato</a>
                </p>
                <p>
                    <a href="logout.php" class="text-cyan-600 hover:underline text-sm">Voltar ao Login</a>
                </p>
            </div>
            <div id="message-container"></div>
        </div>
    </div>

    <!-- Footer with Credits -->
    <footer class="footer">
        <p>© 2025 Energia Fácil - Desenvolvido por <a href="https://www.henrique.tec.br" target="_blank" rel="noopener noreferrer">Henrique Reis Fagundes</a> - Todos os direitos reservados.</p>
    </footer>
</body>
</html>