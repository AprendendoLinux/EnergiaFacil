<?php
header('Content-Type: text/html; charset=utf-8');
date_default_timezone_set('America/Sao_Paulo');
session_start();
require __DIR__ . '/vendor/autoload.php';

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Customer\CustomerClient;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\Net\MPSearchRequest;

// Definir protocolo e domínio dinamicamente
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$domain = $_SERVER['HTTP_HOST'];

MercadoPagoConfig::setAccessToken('APP_USR-7370143900578729-052416-1a7fe50765e67c197dc2951f5d0091e0-30676904');

if (!isset($_SESSION['user_id'])) {
    header('Location: logout.php');
    exit;
}

require 'config.db.php';
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (isset($user["ativo"]) && $user["ativo"]) {
    header('Location: sistema.php');
    exit;
}

$mp_public_key = 'APP_USR-f0097d90-ab89-4407-bee7-60b4d485e2dc';
$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        error_log('Dados recebidos as ' . date('Y-m-d H:i:s') . ': ' . print_r($_POST, true));

        $card_token = $_POST['card_token'] ?? '';
        $token_payment = $_POST['tokenPayment'] ?? '';
        $cpf = $_POST['cpf'] ?? '';
        $payment_method_id = $_POST['paymentMethodId'] ?? '';
        $issuer_id = $_POST['issuerId'] ?? '';
        $installments = $_POST['installments'] ?? 1;
        $amount = $_POST['amount'] ?? 9.99;
        $identification_type = $_POST['identificationType'] ?? 'CPF';

        // Forçar o uso do email do usuário logado
        $email = $user['mail'] ?? '';
        if (empty($email)) {
            throw new Exception("Email do usuário não encontrado na sessão.");
        }
        error_log("Email forcado do usuario logado: $email as " . date('Y-m-d H:i:s'));

        error_log('CPF recebido antes da validacao: "' . $cpf . '" (length: ' . strlen($cpf) . ')');

        $cpf = trim($cpf);
        if (!preg_match('/^\d{11}$/', $cpf)) {
            throw new Exception("CPF inválido. Deve conter exatamente 11 dígitos numéricos. Valor recebido: '$cpf'");
        }

        if (empty($card_token) || empty($token_payment) || empty($cpf)) {
            throw new Exception("Os campos token, tokenPayment e CPF são obrigatórios.");
        }

        $customerClient = new CustomerClient();
        try {
            $customer = $customerClient->create([
                "email" => $email,
                "identification" => ["type" => $identification_type, "number" => $cpf]
            ]);
            error_log("Cliente criado: ID=" . $customer->id . ' as ' . date('Y-m-d H:i:s'));
        } catch (MPApiException $e) {
            $errorDetails = json_encode($e->getApiResponse()->getContent());
            error_log("Erro ao criar cliente: $errorDetails as " . date('Y-m-d H:i:s'));
            $searchRequest = new MPSearchRequest(10, 0, ["email" => $email]);
            $customers = $customerClient->search($searchRequest);
            if (!empty($customers->results)) {
                $customer = $customers->results[0];
                error_log("Cliente existente encontrado: ID=" . $customer->id . ' as ' . date('Y-m-d H:i:s'));
            } else {
                throw new Exception("Não foi possível criar ou encontrar o cliente: $errorDetails");
            }
        }

        $paymentClient = new PaymentClient();
        $payment = null;
        try {
            $payment = $paymentClient->create([
                "transaction_amount" => floatval($amount),
                "token" => $card_token,
                "description" => 'Assinatura Energia Fácil - 1º pagamento',
                "installments" => intval($installments),
                "payment_method_id" => $payment_method_id,
                "issuer_id" => $issuer_id,
                "external_reference" => $cpf,
                "payer" => ["email" => $email, "identification" => ["type" => $identification_type, "number" => $cpf]]
            ]);
            error_log("Pagamento criado: ID=" . $payment->id . ", Status=" . $payment->status . ", Detalhes=" . ($payment->status_detail ?? 'N/A') . ', Email enviado: ' . $email . ' as ' . date('Y-m-d H:i:s'));
        } catch (MPApiException $e) {
            $apiResponse = $e->getApiResponse();
            $errorDetails = $apiResponse ? $apiResponse->getContent() : ['message' => $e->getMessage()];
            $statusDetail = $errorDetails['status_detail'] ?? ($payment ? $payment->status_detail : 'unknown');
            error_log("Erro ao criar pagamento: " . json_encode($errorDetails) . " as " . date('Y-m-d H:i:s'));
            if ($payment && isset($payment->id)) {
                $_SESSION['payment_id'] = $payment->id;
            }
            throw new Exception("Pagamento falhou: $statusDetail");
        }

        // Armazenar payment_id na sessão
        $_SESSION['payment_id'] = $payment->id;

        // Registrar o pagamento no historico_pagamentos imediatamente
        $stmt = $pdo->prepare("
            INSERT INTO historico_pagamentos (user_id, data, status, obs, pagamento_id)
            VALUES (?, NOW(), ?, ?, ?)
            ON DUPLICATE KEY UPDATE status = ?, obs = ?, data = NOW()
        ");
        $obs = $payment->status === 'approved' ? '1ª Parcela Paga' : 'Pagamento em Processamento: ' . ($payment->status_detail ?? $payment->status);
        $params = [
            $_SESSION['user_id'],
            $payment->status,
            $obs,
            $payment->id,
            $payment->status,
            $obs
        ];
        error_log("Inserindo/atualizando historico_pagamentos: pagamento_id={$payment->id}, user_id={$_SESSION['user_id']}, status={$payment->status}, obs=$obs as " . date('Y-m-d H:i:s'));
        $stmt->execute($params);

        // Se o status for in_process, consultar novamente o pagamento após um curto intervalo
        if ($payment->status === 'in_process') {
            sleep(2); // Aguarda 2 segundos para permitir atualização do status
            try {
                $payment = $paymentClient->get($payment->id);
                error_log("Pagamento atualizado: ID=" . $payment->id . ", Status=" . $payment->status . ", Detalhes=" . ($payment->status_detail ?? 'N/A') . ' as ' . date('Y-m-d H:i:s'));
                // Atualizar historico_pagamentos com o status mais recente
                $stmt = $pdo->prepare("
                    UPDATE historico_pagamentos
                    SET status = ?, obs = ?, data = NOW()
                    WHERE pagamento_id = ?
                ");
                $obs = $payment->status === 'approved' ? '1ª Parcela Paga' : 'Pagamento em Processamento: ' . ($payment->status_detail ?? $payment->status);
                $stmt->execute([$payment->status, $obs, $payment->id]);
                error_log("Atualizando historico_pagamentos após consulta: pagamento_id={$payment->id}, status={$payment->status}, obs=$obs as " . date('Y-m-d H:i:s'));
            } catch (MPApiException $e) {
                error_log("Erro ao consultar pagamento: " . json_encode($e->getApiResponse()->getContent()) . " as " . date('Y-m-d H:i:s'));
            }
        }

        if ($payment->status === 'rejected') {
            $_SESSION['error_message'] = "Pagamento falhou: " . ($payment->status_detail ?? 'unknown');
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => $_SESSION['error_message']]);
            exit;
        }

        if ($payment->status === 'in_process' || $payment->status === 'pending') {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'pending',
                'payment_id' => $payment->id,
                'message' => 'Pagamento em processamento.'
            ]);
            exit;
        }

        if (!in_array($payment->status, ['approved', 'authorized'])) {
            throw new Exception("Pagamento falhou: " . ($payment->status_detail ?? $payment->status));
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://api.mercadopago.com/preapproval');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'reason' => 'Assinatura Energia Fácil',
            'external_reference' => $_SESSION['user_id'],
            'preapproval_plan_id' => '2c93808497030fc701970490fbb80049',
            'card_token_id' => $token_payment,
            'auto_recurring' => [
                'frequency' => 1,
                'frequency_type' => 'months',
                'transaction_amount' => floatval($amount),
                'currency_id' => 'BRL',
            ],
            'payer_email' => $email,
            'back_url' => "$protocol://$domain/pagamento_realizado.php"
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer APP_USR-7370143900578729-052416-1a7fe50765e67c197dc2951f5d0091e0-30676904',
            'Content-Type: application/json'
        ]);

        $response = curl_exec($ch);
        if (curl_errno($ch)) {
            throw new Exception('Erro na chamada da API: ' . curl_error($ch));
        }
        $preapproval = json_decode($response, true);
        curl_close($ch);


        $stmt = $pdo->prepare("
        INSERT INTO assinaturas (user_id, preapproval_id, status, data_criacao) VALUES (?, ?, ?, NOW())");
        $params = [
            $_SESSION['user_id'],
            $preapproval['id'],
            $preapproval['status']
        ];

        error_log("Parameters: user_id=" . ($_SESSION['user_id'] ?? 'N/A') .
            ", preapproval_id=" . ($preapproval['id'] ?? 'N/A') .
            ", status=" . ($preapproval['status'] ?? 'N/A'));


        $stmt->execute($params);
        error_log("Assinatura criada: ID=" . ($preapproval['id'] ?? 'N/A') . ", Status=" . ($preapproval['status'] ?? 'N/A') . ' as ' . date('Y-m-d H:i:s'));



        $stmt = $pdo->prepare("UPDATE usuarios SET ativo = 1 WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'],]);
        error_log("Usuario Ativo: ID=" . ($_SESSION['user_id'] ?? 'N/A') . ' as ' . date('Y-m-d H:i:s'));
        if (isset($preapproval['id'])) {
            unset($_SESSION['cadastro']);
            unset($_SESSION['payment_id']);
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'payment_id' => $payment->id,
                'preapproval_id' => $preapproval['id'],
                'init_point' => $preapproval['init_point'] ?? '',
                'message' => 'Assinatura criada e primeira cobrança realizada.'
            ]);
            exit;
        } else {
            throw new Exception("Falha ao criar assinatura: " . json_encode($preapproval));
        }
    } catch (Exception $e) {
        error_log("Erro ao processar pagamento/assinatura às " . date('Y-m-d H:i:s') . ': ' . $e->getMessage());
        $_SESSION['error_message'] = $e->getMessage();
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamento - Energia Fácil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/index.css">
    <script src="https://sdk.mercadopago.com/js/v2"></script>

    <style>
    #form-checkout {
        display: flex;
        flex-direction: column;
        max-width: 600px;
        margin: 0 auto;
    }

    .dev {
        border-width: 1px;
        border-color: rgb(209 213 219);
        border-radius: 0.5rem;
        font-family: inherit;
        font-size: 100%;
        padding: 0.5rem;
        height: 40px;
        margin-bottom: 14px;
        background-color: white;
    }

    #form-checkout__submit {
        background-color: #00bcd4;
        color: white;
        padding: 10px;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    #form-checkout__submit:hover:not(:disabled) {
        background-color: #00acc1;
    }

    #form-checkout__submit:disabled {
        background-color: #b0bec5;
        cursor: not-allowed;
    }

    .spinner {
        display: none;
        margin: 10px auto;
        width: 40px;
        height: 40px;
        border: 4px solid #f3f3f3;
        border-top: 4px solid #00bcd4;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }
    </style>
</head>

<body class="flex flex-col items-center justify-start min-h-screen">
    <div class="container mx-auto text-center mt-5 px-4 sm:px-6 lg:px-8" id="mainContent">
        <img src="pic/logo.png" alt="Energia Fácil Logo" class="h-16 sm:h-32 logo mx-auto mb-8 animate-fade-in">
        <h1 class="text-4xl sm:text-5xl font-bold text-gray-800 mb-5 animate-slide-up">Finalizar Pagamento</h1>
        <p class="text-lg sm:text-xl text-gray-600 mb-8 max-w-3xl mx-auto animate-slide-up">
            Insira os dados do seu cartão para ativar sua assinatura do Energia Fácil.
        </p>

        <form id="form-checkout">
            <div id="form-checkout__cardNumber" class="dev"></div>
            <div id="form-checkout__expirationDate" class="dev"></div>
            <div id="form-checkout__securityCode" class="dev"></div>
            <input type="text" id="form-checkout__cardholderName" placeholder="Titular do cartão"
                class="p-2 border border-gray-300 rounded-lg mb-4" />
            <select id="form-checkout__issuer" class="p-2 border border-gray-300 rounded-lg mb-4"></select>
            <select id="form-checkout__installments" class="p-2 border border-gray-300 rounded-lg mb-4"></select>
            <select id="form-checkout__identificationType" class="p-2 border border-gray-300 rounded-lg mb-4"></select>
            <input type="text" id="form-checkout__identificationNumber" placeholder="Número do documento"
                class="p-2 border border-gray-300 rounded-lg mb-4" />
            <input type="email" id="form-checkout__cardholderEmail" placeholder="E-mail"
                class="p-2 border border-gray-300 rounded-lg mb-4"
                value="<?php echo htmlspecialchars($user['mail']); ?>" disabled />
            <input type="hidden" id="form-checkout__amount" value="9.99" />
            <button type="submit" id="form-checkout__submit">Pagar</button>
            <div class="spinner" id="loading-spinner"></div>
        </form>

        <div class="text-center mt-4">
            <a href="logout.php" class="text-cyan-600 hover:underline text-sm">Voltar ao Login</a>
        </div>
        <div id="message-container"
            data-error-message="<?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>"></div>
    </div>

    <div id="messageModal"
        class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center hidden opacity-0 transition-opacity duration-300 z-10000">
        <div
            class="bg-white rounded-xl p-8 max-w-md w-full transform scale-95 transition-transform duration-300 shadow-xl">
            <h3 id="modalTitle" class="text-xl font-bold text-gray-800 mb-4"></h3>
            <p id="modalMessage" class="text-sm text-gray-600 mb-6"></p>
            <div class="flex justify-end">
                <button id="closeModal"
                    class="bg-cyan-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-cyan-700 transition-colors shadow-sm">OK</button>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>© 2025 Energia Fácil - Desenvolvido por <a href="https://www.henrique.tec.br" target="_blank"
                title="Esse cara é pica!">Henrique Fagundes</a> - Todos os direitos reservados.</p>
    </footer>

    <script>
    const mp = new MercadoPago("<?php echo $mp_public_key; ?>");
    const cardForm = mp.cardForm({
        amount: "9.99",
        iframe: true,
        form: {
            id: "form-checkout",
            cardNumber: {
                id: "form-checkout__cardNumber",
                placeholder: "Número do cartão"
            },
            expirationDate: {
                id: "form-checkout__expirationDate",
                placeholder: "MM/AA"
            },
            securityCode: {
                id: "form-checkout__securityCode",
                placeholder: "CVV"
            },
            cardholderName: {
                id: "form-checkout__cardholderName",
                placeholder: "Nome no cartão"
            },
            issuer: {
                id: "form-checkout__issuer",
                placeholder: "Banco emissor"
            },
            installments: {
                id: "form-checkout__installments",
                placeholder: "Parcelas"
            },
            identificationType: {
                id: "form-checkout__identificationType",
                placeholder: "Tipo de documento"
            },
            identificationNumber: {
                id: "form-checkout__identificationNumber",
                placeholder: "Número do documento"
            },
            cardholderEmail: {
                id: "form-checkout__cardholderEmail",
                placeholder: "E-mail"
            }
        },
        callbacks: {
            onFormMounted: error => {
                if (error) console.error("Erro ao carregar formulário:", error);
            },
            onSubmit: async (event) => {
                event.preventDefault();
                const submitButton = document.getElementById('form-checkout__submit');
                const spinner = document.getElementById('loading-spinner');
                const cpfInput = document.getElementById('form-checkout__identificationNumber');

                console.log('CPF no frontend antes do envio:', cpfInput.value);

                if (!cpfInput.value || !/^\d{11}$/.test(cpfInput.value)) {
                    showModal('Erro', 'Por favor, insira um CPF válido com 11 dígitos numéricos.');
                    submitButton.disabled = false;
                    submitButton.textContent = 'Pagar';
                    spinner.style.display = 'none';
                    return;
                }

                submitButton.disabled = true;
                submitButton.textContent = 'Processando pagamento...';
                spinner.style.display = 'block';

                try {
                    const cardData = cardForm.getCardFormData();
                    const tokenPayment = await cardForm.createCardToken();
                    const formData = new FormData();
                    formData.append("card_token", cardData.token);
                    formData.append("tokenPayment", tokenPayment.token);
                    formData.append("cpf", cpfInput.value);
                    formData.append("email", cardData.cardholderEmail);
                    formData.append("paymentMethodId", cardData.paymentMethodId);
                    formData.append("issuerId", cardData.issuerId);
                    formData.append("installments", cardData.installments);
                    formData.append("amount", document.getElementById('form-checkout__amount').value);
                    formData.append("identificationType", cardData.identificationType);

                    const response = await fetch('pagamento_cartao.php', {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    submitButton.disabled = false;
                    submitButton.textContent = 'Pagar';
                    spinner.style.display = 'none';

                    if (result.status === 'success') {
                        window.location.href = "pagamento_realizado.php";
                    } else if (result.status === 'pending') {
                        window.location.href = "pagamento_em_processo.php?id=" + result.payment_id;
                    } else {
                        window.location.href = "pagamento_nao_realizado.php";
                    }
                } catch (error) {
                    submitButton.disabled = false;
                    submitButton.textContent = 'Pagar';
                    spinner.style.display = 'none';
                    showModal('Erro', error.message || "Falha ao processar pagamento. Tente novamente.",
                        false, () => {
                            window.location.href = "pagamento_nao_realizado.php";
                        });
                }
            },
            onError: (error) => {
                console.error("Erro no cartão:", error);
                const submitButton = document.getElementById('form-checkout__submit');
                const spinner = document.getElementById('loading-spinner');
                submitButton.disabled = false;
                submitButton.textContent = 'Pagar';
                spinner.style.display = 'none';
                showModal('Erro', "Verifique os dados do cartão.", false, () => {
                    window.location.href = "pagamento_nao_realizado.php";
                });
            }
        }
    });

    function showModal(title, message, isSuccess = false, callback = null) {
        const modal = document.getElementById('messageModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalMessage = document.getElementById('modalMessage');
        modalTitle.textContent = isSuccess ? 'Sucesso' : 'Erro';
        modalMessage.textContent = message;
        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            modal.classList.add('opacity-100');
        }, 10);

        // Adicionar callback ao fechar o modal
        const closeModalButton = document.getElementById('closeModal');
        const closeHandler = () => {
            closeModal();
            if (callback) callback();
            closeModalButton.removeEventListener('click', closeHandler);
        };
        closeModalButton.addEventListener('click', closeHandler);
    }

    function closeModal() {
        const modal = document.getElementById('messageModal');
        modal.classList.remove('opacity-100');
        modal.classList.add('opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const messageContainer = document.getElementById('message-container');
        const errorMessage = messageContainer.dataset.errorMessage;
        if (errorMessage) {
            showModal('Erro', errorMessage, false, () => {
                window.location.href = "pagamento_nao_realizado.php";
            });
        }
    });
    </script>
</body>

</html>