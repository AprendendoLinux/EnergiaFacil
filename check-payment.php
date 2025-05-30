<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/vendor/autoload.php';

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;

// Configura o access token
MercadoPagoConfig::setAccessToken('APP_USR-7370143900578729-052416-1a7fe50765e67c197dc2951f5d0091e0-30676904');

try {
    // Obtém o ID do pagamento
    $payment_id = $_GET['id'] ?? null;
    if (!$payment_id) {
        throw new Exception('ID de pagamento não fornecido');
    }

    // Consulta o status do pagamento
    $paymentClient = new PaymentClient();
    $payment = $paymentClient->get($payment_id);

    // Verifica o status e status_detail
    $status = $payment->status ?? 'unknown';
    $status_detail = $payment->status_detail ?? 'unknown';

    // Retorna o status como JSON
    echo json_encode([
        'status' => $status,
        'status_detail' => $status_detail,
        'message' => $status_detail,
        'payment_id' => $payment_id
    ]);
} catch (MPApiException $e) {
    $error_message = $e->getMessage();
    error_log("Erro ao consultar pagamento ID $payment_id: " . $error_message);
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'status_detail' => 'api_error',
        'message' => 'Erro ao consultar pagamento: ' . $error_message,
        'payment_id' => $payment_id ?? null
    ]);
} catch (Exception $e) {
    $error_message = $e->getMessage();
    error_log("Erro: " . $error_message);
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'status_detail' => 'invalid_request',
        'message' => $error_message,
        'payment_id' => $payment_id ?? null
    ]);
}
?>