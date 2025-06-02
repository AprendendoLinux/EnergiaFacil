<?php
header('Content-Type: application/json');
date_default_timezone_set('America/Sao_Paulo');
require __DIR__ . '/vendor/autoload.php';

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Payment\PaymentClient;

// Definir protocolo e domínio dinamicamente
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$domain = $_SERVER['HTTP_HOST'];

MercadoPagoConfig::setAccessToken('APP_USR-7370143900578729-052416-1a7fe50765e67c197dc2951f5d0091e0-30676904');

require 'config.db.php';
require 'config.smtp.php';

try {
    $input = file_get_contents('php://input');
    $notification = json_decode($input, true);
    error_log("Notificacao recebida as " . date('Y-m-d H:i:s') . " (America/Sao_Paulo): " . print_r($notification, true));

    if (!isset($notification['type']) || $notification['type'] !== 'payment' || !isset($notification['data']['id'])) {
        error_log("Notificacao invalida recebida as " . date('Y-m-d H:i:s'));
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Notificação inválida']);
        exit;
    }

    $paymentId = $notification['data']['id'];
    $paymentClient = new PaymentClient();
    $payment = $paymentClient->get($paymentId);
    $externalReference = $payment->external_reference ?? null;
    $payerEmail = $payment->payer->email ?? null;
    $statusDetail = $payment->status_detail ?? 'N/A';

    error_log("Detalhes do pagamento recebido: ID=$paymentId, Status={$payment->status}, Status Detail=$statusDetail, External Reference=$externalReference, Payer Email=$payerEmail as " . date('Y-m-d H:i:s'));
    error_log("Resposta completa do pagamento ID $paymentId: " . json_encode($payment));
    error_log("Horario da notificacao: UTC={$notification['date_created']}, Convertido (America/Sao_Paulo)=" . date('Y-m-d H:i:s') . ", Status={$payment->status}, Status Detail=$statusDetail");

    // Buscar usuário por pagamento_id primeiro
    $user = null;
    error_log("Buscando usuário por pagamento_id: $paymentId as " . date('Y-m-d H:i:s'));
    $stmt = $pdo->prepare("SELECT u.id, u.mail, u.ativo FROM historico_pagamentos hp JOIN usuarios u ON hp.user_id = u.id WHERE hp.pagamento_id = ?");
    $stmt->execute([$paymentId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        error_log("Usuário encontrado por pagamento_id: ID={$user['id']}, Email={$user['mail']} as " . date('Y-m-d H:i:s'));
    } else {
        error_log("Nenhum usuário encontrado para pagamento_id: $paymentId as " . date('Y-m-d H:i:s'));
    }

    error_log("externalReference-");
    // Se não encontrar por pagamento_id, tentar por CPF (external_reference)
    if (!$user && $externalReference) {
        $cleanedCpf = preg_replace('/[^0-9]/', '', $externalReference);
        error_log("Buscando usuário por CPF: $cleanedCpf as " . date('Y-m-d H:i:s'));
        $stmt = $pdo->prepare("SELECT id, mail, ativo FROM usuarios WHERE REPLACE(REPLACE(REPLACE(cpf, '.', ''), '-', ''), ' ', '') = ?");
        $stmt->execute([$cleanedCpf]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            error_log("Usuário encontrado por CPF: ID={$user['id']}, Email={$user['mail']} as " . date('Y-m-d H:i:s'));
        } else {
            error_log("Nenhum usuário encontrado para CPF: $cleanedCpf as " . date('Y-m-d H:i:s'));
        }


        // aplicar pelo id
        $stmt = $pdo->prepare("SELECT id, mail, ativo FROM usuarios WHERE id = ?");
        $stmt->execute([$externalReference]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            error_log("Usuário encontrado por CPF: ID={$user['id']}, Email={$user['mail']} as " . date('Y-m-d H:i:s'));
        } else {
            error_log("Nenhum usuário encontrado para CPF: $cleanedCpf as " . date('Y-m-d H:i:s'));
        }
    }

    if (!$user) {
        error_log("Usuario com email " . ($payerEmail ?? 'N/A') . " ou CPF " . ($externalReference ?? 'N/A') . " ou pagamento ID $paymentId nao encontrado as " . date('Y-m-d H:i:s'));
        http_response_code(200); // Retorna 200 para evitar reenvio pelo Mercado Pago
        echo json_encode(['status' => 'error', 'message' => 'Usuário não encontrado']);
        exit;
    }

    $userId = $user['id'];
    $userEmail = $user['mail'];

    if (empty($userEmail)) {
        error_log("E-mail do usuario ID $userId esta vazio para pagamento ID $paymentId as " . date('Y-m-d H:i:s'));
        http_response_code(200);
        echo json_encode(['status' => 'error', 'message' => 'E-mail do usuário não encontrado']);
        exit;
    }

    // Atualizar historico_pagamentos
    $stmt = $pdo->prepare("
        INSERT INTO historico_pagamentos (user_id, data, status, obs, pagamento_id)
        VALUES (?, NOW(), ?, ?, ?)
        ON DUPLICATE KEY UPDATE status = ?, obs = ?, data = NOW()
    ");
    $obs = $payment->status === 'approved' ? '1ª Parcela Paga' : 'Pagamento em Processamento: ' . $statusDetail;
    $params = [$userId, $payment->status, $obs, $paymentId, $payment->status, $obs];
    error_log("Inserindo/atualizando historico_pagamentos: pagamento_id=$paymentId, user_id=$userId, status={$payment->status}, obs=$obs as " . date('Y-m-d H:i:s'));
    $stmt->execute($params);

    // Mapear mensagens para status_detail de pending e in_process
    $pendingMessages = [
        'pending_contingency' => 'Seu pagamento está em análise para validação de segurança. Isso geralmente leva alguns minutos.',
        'pending_review_manual' => 'Seu pagamento está sob revisão manual pela equipe do Mercado Pago. Entraremos em contato se necessário.',
        'pending_waiting_payment' => 'Aguardando a confirmação do seu pagamento. Isso pode levar alguns minutos para Pix ou até 2 dias úteis para boleto.',
        'pending_waiting_transfer' => 'Aguardando a confirmação da sua transferência bancária. Certifique-se de que a transferência foi realizada corretamente.',
        'pending_waiting_for_session' => 'Aguardando que você inicie uma sessão no sistema do banco para autorizar o pagamento. Por favor, conclua a autorização dentro do prazo.',
        'default' => 'Seu pagamento está sendo processado.'
    ];

    // Enviar e-mails com base no status do pagamento
    if ($payment->status === 'pending' || $payment->status === 'in_process') {
        // E-mail para pagamento pendente ou em processamento
        try {
            error_log("Tentando enviar e-mail de pagamento pendente para $userEmail, ID $paymentId, Status={$payment->status}, Status Detail=$statusDetail às " . date('Y-m-d H:i:s'));
            $title = 'Pagamento em Processamento';
            $reason = $pendingMessages[$statusDetail] ?? $pendingMessages['default'];
            $message = "Seu pagamento (ID: $paymentId) está em processamento. Motivo: $reason. Você receberá outro e-mail informando se o pagamento foi aprovado ou recusado.";
            $ctaText = 'Verificar Status';
            $ctaUrl = "$protocol://$domain/pagamento_em_processo.php?id=$paymentId";
            $subject = 'Pagamento em Processamento - Energia Fácil';

            $emailSent = sendEmail($userEmail, '', $subject, $title, $message, $ctaText, $ctaUrl);
            if ($emailSent) {
                error_log("E-mail de pagamento pendente enviado para $userEmail, ID $paymentId as " . date('Y-m-d H:i:s'));
            } else {
                error_log("Falha ao enviar e-mail de pagamento pendente para $userEmail, ID $paymentId: Função sendEmail retornou false as " . date('Y-m-d H:i:s'));
            }
        } catch (Exception $e) {
            error_log("Erro ao enviar e-mail de pagamento pendente para $userEmail, ID $paymentId: " . $e->getMessage() . " as " . date('Y-m-d H:i:s'));
        }
    } elseif ($payment->status === 'approved') {
        // Ativar usuário
        $stmt = $pdo->prepare("UPDATE usuarios SET ativo = 1 WHERE id = ?");
        $stmt->execute([$userId]);
        error_log("Usuario ID $userId ativado para pagamento ID $paymentId as " . date('Y-m-d H:i:s'));

        // E-mail de aprovação
        try {
            $title = 'Pagamento Aprovado!';
            $message = "Seu pagamento (ID: $paymentId) foi aprovado com sucesso. Sua assinatura do Energia Fácil está agora ativa!";
            $ctaText = 'Acessar Sistema';
            $ctaUrl = "$protocol://$domain";
            $subject = 'Pagamento Aprovado - Energia Fácil';

            $emailSent = sendEmail($userEmail, '', $subject, $title, $message, $ctaText, $ctaUrl);
            if ($emailSent) {
                error_log("E-mail de aprovacao enviado para $userEmail, ID $paymentId as " . date('Y-m-d H:i:s'));
            } else {
                error_log("Falha ao enviar e-mail de aprovacao para $userEmail, ID $paymentId: Função sendEmail retornou false as " . date('Y-m-d H:i:s'));
            }
        } catch (Exception $e) {
            error_log("Erro ao enviar e-mail de aprovacao para $userEmail, ID $paymentId: " . $e->getMessage());
        }

        // E-mail de boas-vindas
        try {
            $title = 'Bem-vindo à Energia Fácil!';
            $message = "Olá! Obrigado por assinar a Energia Fácil. Estamos felizes em tê-lo conosco! Sua assinatura está ativa, e você agora tem acesso a todos os benefícios do nosso sistema. Explore, economize e simplifique sua gestão de energia!";
            $ctaText = 'Começar Agora';
            $ctaUrl = "$protocol://$domain";
            $subject = 'Bem-vindo à Energia Fácil!';

            $emailSent = sendEmail($userEmail, '', $subject, $title, $message, $ctaText, $ctaUrl);
            if ($emailSent) {
                error_log("E-mail de boas-vindas enviado para $userEmail, ID $paymentId as " . date('Y-m-d H:i:s'));
            } else {
                error_log("Falha ao enviar e-mail de boas-vindas para $userEmail, ID $paymentId: Função sendEmail retornou false as " . date('Y-m-d H:i:s'));
            }
        } catch (Exception $e) {
            error_log("Erro ao enviar e-mail de boas-vindas para $userEmail, ID $paymentId: " . $e->getMessage());
        }
    } elseif ($payment->status === 'rejected') {
        // E-mail de rejeição
        try {

            $stmt = $pdo->prepare("UPDATE usuarios SET ativo = 0 WHERE id = ?");
            $stmt->execute([$userId]);
            error_log("Usuario ID $userId inativado para pagamento ID $paymentId as " . date('Y-m-d H:i:s'));
            $statusDetailMessages = [
                'cc_rejected_insufficient_amount' => 'Saldo insuficiente no cartão',
                'cc_rejected_bad_filled_card_number' => 'Número do cartão inválido',
                'cc_rejected_bad_filled_date' => 'Data de validade incorreta',
                'cc_rejected_bad_filled_security_code' => 'Código de segurança (CVV) inválido',
                'cc_rejected_bad_filled_other' => 'Dados do cartão preenchidos incorretamente',
                'cc_rejected_card_disabled' => 'Cartão desativado',
                'cc_rejected_call_for_authorize' => 'Necessário autorizar com a operadora',
                'cc_rejected_high_risk' => 'Transação recusada por risco elevado',
                'cc_rejected_other_reason' => 'Motivo não especificado'
            ];
            $reason = $statusDetailMessages[$payment->status_detail] ?? 'Motivo não especificado.';
            $title = 'Pagamento Recusado';
            $message = "Seu pagamento (ID: $paymentId) foi recusado pelo motivo: $reason. Por favor, tente novamente com outro cartão de crédito.";
            $ctaText = 'Tentar Novamente';
            $ctaUrl = "$protocol://$domain/pagamento_cartao.php";
            $subject = 'Pagamento Recusado - Energia Fácil';

            $emailSent = sendEmail($userEmail, '', $subject, $title, $message, $ctaText, $ctaUrl);
            if ($emailSent) {
                error_log("E-mail de rejeicao enviado para $userEmail, ID $paymentId as " . date('Y-m-d H:i:s'));
            } else {
                error_log("Falha ao enviar e-mail de rejeicao para $userEmail, ID $paymentId: Função sendEmail retornou false as " . date('Y-m-d H:i:s'));
            }
        } catch (Exception $e) {
            error_log("Erro ao enviar e-mail de rejeicao para $userEmail, ID $paymentId: " . $e->getMessage());
        }
    } else {
        error_log("Status de pagamento nao tratado: {$payment->status}, Status Detail=$statusDetail para ID $paymentId as " . date('Y-m-d H:i:s'));
    }

    http_response_code(200);
    echo json_encode(['status' => 'OK']);
} catch (Exception $e) {
    error_log("Erro no webhook: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'Erro', 'message' => $e->getMessage()]);
}