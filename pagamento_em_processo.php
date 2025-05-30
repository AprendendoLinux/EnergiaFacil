<?php
session_start();

// Verifica se há um ID de pagamento na sessão ou GET
$paymentId = $_SESSION['payment_id'] ?? $_GET['id'] ?? null;
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamento Em Processamento - Energia Fácil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/index.css">
    <script>
        // Mapeamento de status_detail para mensagens amigáveis
        const statusDetailMessages = {
            'pending_waiting_payment': {
                message: 'Aguardando a confirmação do seu pagamento. Isso pode levar alguns minutos para Pix ou até 2 dias úteis para boleto.',
                action: 'Por favor, conclua o pagamento conforme as instruções enviadas.'
            },
            'pending_waiting_transfer': {
                message: 'Aguardando a confirmação da sua transferência bancária.',
                action: 'Certifique-se de que a transferência foi realizada corretamente.'
            },
            'pending_contingency': {
                message: 'Seu pagamento está em análise para validação de segurança.',
                action: 'Aguarde a conclusão da análise. Isso geralmente leva alguns minutos.'
            },
            'pending_review_manual': {
                message: 'Seu pagamento está sob revisão manual pela equipe do Mercado Pago.',
                action: 'Aguarde a conclusão da revisão. Entraremos em contato se necessário.'
            },
            'default': {
                message: 'Seu pagamento está sendo processado.',
                action: 'Aguarde alguns instantes enquanto verificamos o status.'
            }
        };

        // Função para verificar o status do pagamento periodicamente
        function checkPaymentStatus(paymentId) {
            if (!paymentId) {
                console.error("ID de pagamento não encontrado");
                document.getElementById('pending-message').innerHTML = `
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                        <strong class="font-bold">Erro!</strong>
                        <span class="block sm:inline">ID de pagamento não encontrado. Tente novamente ou entre em contato.</span>
                    </div>
                `;
                return;
            }

            // Exibir mensagem inicial de espera
            let initialMessageDisplayed = false;

            const interval = setInterval(async () => {
                try {
                    const response = await fetch(`check-payment.php?id=${paymentId}`);
                    const data = await response.json();

                    // Determinar a mensagem com base no status_detail
                    const statusDetail = data.status_detail || data.message || 'default';
                    const pendingMessage = statusDetailMessages[statusDetail] || statusDetailMessages['default'];

                    if (!initialMessageDisplayed) {
                        // Exibir a mensagem inicial de pendência
                        document.getElementById('pending-message').innerHTML = `
                            <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded relative mb-4" role="alert">
                                <strong class="font-bold">Motivo da espera:</strong>
                                <span class="block sm:inline">${pendingMessage.message}</span>
                                <p class="mt-2 text-sm">${pendingMessage.action}</p>
                            </div>
                        `;
                        initialMessageDisplayed = true;
                    }

                    if (data.status === 'approved') {
                        clearInterval(interval);
                        window.location.href = 'pagamento_realizado.php';
                    } else if (data.status === 'rejected') {
                        clearInterval(interval);
                        window.location.href = 'pagamento_nao_realizado.php';
                    }
                    // Se ainda estiver pending, continua verificando
                } catch (error) {
                    console.error("Erro ao verificar status:", error);
                    document.getElementById('message-container').innerHTML = `
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                            <strong class="font-bold">Erro!</strong>
                            <span class="block sm:inline">Não foi possível verificar o status do pagamento. Tente novamente mais tarde.</span>
                        </div>
                    `;
                }
            }, 2000); // Verifica a cada 2 segundos
        }

        // Inicia a verificação quando a página carrega
        document.addEventListener('DOMContentLoaded', () => {
            const paymentId = '<?php echo htmlspecialchars($paymentId ?? '', ENT_QUOTES, 'UTF-8'); ?>';
            if (paymentId) {
                checkPaymentStatus(paymentId);
            } else {
                document.getElementById('pending-message').innerHTML = `
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                        <strong class="font-bold">Erro!</strong>
                        <span class="block sm:inline">ID de pagamento não encontrado. Tente novamente ou entre em contato.</span>
                    </div>
                `;
            }
        });
    </script>
</head>
<body class="flex flex-col items-center justify-start min-h-screen bg-gray-50">
    <!-- Main Content -->
    <div class="container mx-auto text-center mt-24 sm:mt-28 px-4 sm:px-6 lg:px-8" id="mainContent">
        <img src="pic/logo.png" alt="Energia Fácil Logo" class="h-16 sm:h-32 logo mx-auto mb-8 animate-fade-in">

        <!-- Loading Animation -->
        <div class="flex justify-center mb-6">
            <div class="animate-spin rounded-full h-12 w-12 border-t-2 border-b-2 border-cyan-600"></div>
        </div>

        <h1 class="text-4xl sm:text-5xl font-bold text-gray-800 mb-5 animate-slide-up">Pagamento Em Processamento</h1>
        <p class="text-lg sm:text-xl text-gray-600 mb-4 max-w-3xl mx-auto animate-slide-up">
            Estamos verificando o status do seu pagamento. Esta página será atualizada automaticamente.
        </p>
        <p class="text-base sm:text-lg text-gray-500 mb-4 max-w-3xl mx-auto animate-slide-up">
            Você será notificado por e-mail assim que o pagamento for processado.
        </p>
        <p class="text-base sm:text-lg text-gray-500 mb-8 max-w-3xl mx-auto animate-slide-up">
            Você pode fechar esta página. Enviaremos um e-mail com o resultado do pagamento.
        </p>

        <!-- Pending Reason Message -->
        <div id="pending-message" class="max-w-3xl mx-auto mb-4"></div>

        <!-- Call-to-Action -->
        <div class="max-w-md mx-auto animate-slide-up">
            <div class="text-center mt-4 space-y-2">
                <p>
                    <a href="mailto:henrique@henrique.tec.br" class="text-cyan-600 hover:underline text-sm">Entrar em Contato</a>
                </p>
                <p>
                    <a href="logout.php" class="text-cyan-600 hover:underline text-sm">Voltar ao Login</a>
                </p>
            </div>
            <div id="message-container" class="mt-4"></div>
        </div>
    </div>

    <!-- Footer with Credits -->
    <footer class="mt-auto py-4 w-full text-center text-sm text-gray-500">
        <p>© 2025 Energia Fácil - Desenvolvido por <a href="https://www.henrique.tec.br" target="_blank"
                class="text-cyan-600 hover:underline" title="Esse cara é pica!">Henrique Fagundes</a> - Todos os direitos reservados.</p>
    </footer>
</body>
</html>