<?php
// Definir variável para habilitar/desabilitar logs de depuração
$ENABLE_DEBUG_LOGS = false;

session_start();

// Incluir configurações
require 'config.db.php';
require 'config.smtp.php';

// Importar os namespaces necessários
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $userEmail = $_POST['mail'] ?? '';
        if (empty($userEmail)) {
            throw new Exception("O e-mail é obrigatório.");
        }

        // Verificar se o e-mail existe
        $stmt = $pdo->prepare("SELECT id, mail FROM usuarios WHERE mail = ?");
        $stmt->execute([$userEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            throw new Exception("Nenhum usuário encontrado com esse e-mail.");
        }

        // Gerar token único e temporário
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token válido por 1 hora

        // Armazenar token no banco de dados com contexto 'recuperação'
        $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at, context) VALUES (?, ?, ?, 'recuperação')");
        $stmt->execute([$user['id'], $token, $expires_at]);

        // Obter instância configurada do PHPMailer
        $phpMailer = getConfiguredPHPMailer($settings);

        try {
            $phpMailer->addAddress($user['mail']);
            $phpMailer->isHTML(true);
            $phpMailer->Subject = 'Recuperação de Senha - Energia Fácil';

            // Construir o link dinamicamente usando o domínio atual
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $domain = $_SERVER['HTTP_HOST'];
            $reset_link = "$protocol://$domain/redefinir_senha.php?token=" . $token;
            $logo_url = "$protocol://$domain/pic/mail-logo.png"; // URL dinâmica para a logo

            $phpMailer->Body = '
                <!DOCTYPE html>
                <html lang="pt-BR">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Recuperação de Senha - Energia Fácil</title>
                </head>
                <body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f6;">
                    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse: collapse;">
                        <tr>
                            <td align="center" style="padding: 20px 0; background-color: #f4f4f6;">
                                <table role="presentation" cellpadding="0" cellspacing="0" width="600" style="border-collapse: collapse; background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);">
                                    <!-- Logo -->
                                    <tr>
                                        <td align="center" style="padding: 30px 20px;">
                                            <img src="' . $logo_url . '" alt="Energia Fácil Logo" style="max-width: 150px; height: auto;" />
                                        </td>
                                    </tr>
                                    <!-- Título -->
                                    <tr>
                                        <td align="center" style="padding: 0 20px;">
                                            <h1 style="color: #333333; font-size: 24px; margin: 0;">Recuperação de Senha</h1>
                                        </td>
                                    </tr>
                                    <!-- Mensagem -->
                                    <tr>
                                        <td align="center" style="padding: 20px 20px;">
                                            <p style="color: #666666; font-size: 16px; line-height: 1.5; margin: 0;">
                                                Você solicitou a recuperação de sua senha no sistema Energia Fácil. Clique no botão abaixo para redefinir sua senha:
                                            </p>
                                        </td>
                                    </tr>
                                    <!-- Botão -->
                                    <tr>
                                        <td align="center" style="padding: 20px 20px;">
                                            <a href="' . $reset_link . '" style="display: inline-block; padding: 12px 24px; background-color: #4CAF50; color: #ffffff; text-decoration: none; font-size: 16px; border-radius: 5px; font-weight: bold;">Redefinir Senha</a>
                                        </td>
                                    </tr>
                                    <!-- Expiração -->
                                    <tr>
                                        <td align="center" style="padding: 0 20px 20px;">
                                            <p style="color: #666666; font-size: 14px; line-height: 1.5; margin: 0;">
                                                Este link expirará em 1 hora (até ' . date('H:i', strtotime('+1 hour')) . ' de hoje, ' . date('d/m/Y') . '). Se o botão acima não funcionar, você pode copiar e colar o seguinte link no seu navegador:
                                            </p>
                                            <p style="color: #4CAF50; font-size: 14px; word-break: break-all; margin: 10px 0 0;">
                                                <a href="' . $reset_link . '" style="color: #4CAF50; text-decoration: none;">' . $reset_link . '</a>
                                            </p>
                                        </td>
                                    </tr>
                                    <!-- Rodapé -->
                                    <tr>
                                        <td align="center" style="padding: 20px; background-color: #f4f4f6; border-bottom-left-radius: 8px; border-bottom-right-radius: 8px;">
                                            <p style="color: #999999; font-size: 12px; margin: 0;">
                                                Se você não solicitou esta recuperação, por favor, ignore este e-mail.<br>
                                                © 2025 Energia Fácil. Todos os direitos reservados.
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </body>
                </html>
            ';
            $phpMailer->send();
            $success_message = "Um e-mail de recuperação foi enviado para $userEmail. Verifique sua caixa de entrada.";
        } catch (Exception $e) {
            throw new Exception("Erro ao enviar e-mail: " . $e->getMessage());
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
        if ($ENABLE_DEBUG_LOGS) {
            error_log("Erro em esqueceu_sua_senha.php: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha - Energia Fácil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/index.css">
</head>
<body class="flex flex-col items-center justify-start min-h-screen">

    <!-- Main Content -->
    <div class="container mx-auto text-center mt-24 sm:mt-28 px-4 sm:px-6 lg:px-8" id="mainContent">
        <img src="pic/logo.png" alt="Energia Fácil Logo" class="h-16 sm:h-32 logo mx-auto mb-8 animate-fade-in">
        <h1 class="text-4xl sm:text-5xl font-bold text-gray-800 mb-5 animate-slide-up">Recuperar Senha</h1>
        <p class="text-lg sm:text-xl text-gray-600 mb-8 max-w-3xl mx-auto animate-slide-up">Insira seu e-mail para receber um link de redefinição de senha. O link será válido por 1 hora.</p>
        
        <!-- Formulário de Recuperação de Senha -->
        <div class="max-w-md mx-auto animate-slide-up">
            <?php if ($success_message): ?>
                <div class="bg-green-100 text-green-700 p-3 rounded-lg mb-6 text-sm text-center w-full success-message shadow-sm">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            <form method="POST" class="space-y-4" id="recoverForm">
                <div class="input-group flex flex-col">
                    <label for="mail" class="text-sm font-semibold text-gray-700 mb-1 text-left">Insira seu endereço de E-mail:</label>
                    <input 
                        type="email" 
                        id="mail" 
                        name="mail" 
                        class="p-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 transition-all w-full shadow-sm" 
                        required
                        oninvalid="this.setCustomValidity('Por favor, insira o e-mail.')"
                        oninput="this.setCustomValidity('')"
                        placeholder="Seu e-mail"
                    >
                </div>
                <button type="submit" class="bg-cyan-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-cyan-700 transition-colors w-full shadow-sm">Enviar Solicitação</button>
            </form>
            <div class="text-center mt-4">
                <a href="index.php" class="text-cyan-600 hover:underline text-sm">Voltar ao Login</a>
            </div>
            <div id="error-message-container" data-error-message="<?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>"></div>
        </div>
    </div>

    <!-- Footer with Credits -->
    <footer class="footer">
        <p>© 2025 Energia Fácil - Desenvolvido por <a href="https://www.henrique.tec.br" target="_blank" title="Esse cara é pica!">Henrique Fagundes</a> - Todos os direitos reservados.</p>
    </footer>

    <!-- Error Modal -->
    <div id="errorModal" class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center hidden opacity-0 transition-opacity duration-300 z-10000">
        <div class="bg-white rounded-xl p-8 max-w-md w-full transform scale-95 transition-transform duration-300 shadow-xl">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Erro</h3>
            <p id="errorMessage" class="text-sm text-gray-600 mb-6"></p>
            <div class="flex justify-end">
                <button id="closeErrorModal" class="bg-cyan-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-cyan-700 transition-colors shadow-sm">OK</button>
            </div>
        </div>
    </div>

    <script src="js/esqueceu_sua_senha.js"></script>
</body>
</html>