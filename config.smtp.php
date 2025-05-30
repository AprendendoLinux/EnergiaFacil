<?php
// Inclusão das dependências
require_once __DIR__ . '/config.db.php';

// Caminho absoluto para os arquivos do PHPMailer
$phpmailerDir = __DIR__ . '/PHPMailer/src/';
if (!file_exists($phpmailerDir . 'PHPMailer.php')) {
    die('Erro: Arquivo PHPMailer.php não encontrado em ' . $phpmailerDir . '. Verifique a instalação do PHPMailer.');
}
require_once $phpmailerDir . 'Exception.php';
require_once $phpmailerDir . 'PHPMailer.php';
require_once $phpmailerDir . 'SMTP.php';

// Importa os namespaces necessários
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Configurações SMTP para PHPMailer
$settings = [
    'smtp_host' => 'postfix', // Substitua pelo host SMTP do seu provedor
    'smtp_port' => 25, // Porta SMTP (465 para SSL)
    'smtp_auth' => '0', // Autenticação SMTP (1 para ativado, 0 para desativado)
    'smtp_username' => '', // Substitua pelo seu e-mail SMTP
    'smtp_password' => '', // Substitua pela senha ou senha de aplicativo
    'smtp_encryption' => '', // Tipo de segurança (pode ser '', 'ssl' ou 'tls')
    'smtp_from_email' => 'energiafacil@energiafacil.app.br', // Endereço de "de" para os e-mails
    'smtp_from_name' => 'Energia Fácil', // Nome do remetente
    'smtp_reply_to_email' => 'henrique@energiafacil.app.br', // Endereço de "Responder Para"
    'smtp_reply_to_name' => 'Henrique Fagundes',  // Nome do "Responder Para"
];

$settings['smtp_keep_alive'] = true; // Mantém a conexão SMTP ativa
$settings['smtp_debug'] = 0; // Nível de depuração (0 = desativado, 1 = erros, 2 = detalhado) - ativado para depuração
$settings['smtp_debug_output'] = 'html'; // Formato da saída de depuração
$settings['smtp_options'] = [
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
        'allow_self_signed' => true
    ]
]; // Opções para servidores com certificados personalizados

$settings['charset'] = 'UTF-8';
$settings['encoding'] = 'base64';

// Função para configurar e retornar uma instância do PHPMailer
function getConfiguredPHPMailer($settings) {
    $phpMailer = new PHPMailer(true);
    try {
        $phpMailer->isSMTP();
        $phpMailer->Host = $settings['smtp_host'];
        $phpMailer->Port = $settings['smtp_port'];
        $phpMailer->SMTPAuth = (bool)$settings['smtp_auth'];
        $phpMailer->Username = $settings['smtp_username'];
        $phpMailer->Password = $settings['smtp_password'];
        $phpMailer->SMTPSecure = $settings['smtp_encryption'];
        $phpMailer->SMTPOptions = $settings['smtp_options'];
        $phpMailer->CharSet = $settings['charset'];
        $phpMailer->Encoding = $settings['encoding'];
        $phpMailer->setFrom($settings['smtp_from_email'], $settings['smtp_from_name']);
        $phpMailer->addReplyTo($settings['smtp_reply_to_email'], $settings['smtp_reply_to_name']);
        $phpMailer->SMTPKeepAlive = $settings['smtp_keep_alive'];
        $phpMailer->SMTPDebug = $settings['smtp_debug'];
        $phpMailer->Debugoutput = $settings['smtp_debug_output'];
        return $phpMailer;
    } catch (Exception $e) {
        die("Erro ao configurar PHPMailer: " . $e->getMessage());
    }
}

// Função para enviar e-mails com template HTML
function sendEmail($toEmail, $toName, $subject, $title, $message, $ctaText = null, $ctaUrl = null) {
    global $settings;
    $phpMailer = getConfiguredPHPMailer($settings);
    try {
        $phpMailer->addAddress($toEmail, $toName);
        $phpMailer->isHTML(true);
        $phpMailer->Subject = $subject;

        // Costruir a URL dinâmica para a logo
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $domain = $_SERVER['HTTP_HOST'];
        $logo_url = "$protocol://$domain/pic/mail-logo.png"; // URL dinâmica para a logo

        // Template HTML com Tailwind CSS inline
        $html = '
        <!DOCTYPE html>
        <html lang="pt-BR">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
        </head>
        <body style="font-family: Poppins, sans-serif; background-color: #f8fafc; margin: 0; padding: 0;">
            <div style="max-width: 600px; margin: 0 auto; padding: 20px; background-color: #ffffff; border-radius: 8px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                <div style="text-align: center; padding: 20px 0;">
                    <img src="' . $logo_url . '" alt="Energia Fácil Logo" style="height: 64px;">
                </div>
                <div style="padding: 0 20px;">
                    <h1 style="font-size: 24px; font-weight: 700; color: #1f2937; text-align: center; margin-bottom: 20px;">' . htmlspecialchars($title) . '</h1>
                    <p style="font-size: 16px; color: #4b5563; line-height: 1.5; margin-bottom: 20px;">' . htmlspecialchars($message) . '</p>
                    ' . ($ctaText && $ctaUrl ? '
                    <div style="text-align: center; margin-bottom: 20px;">
                        <a href="' . htmlspecialchars($ctaUrl) . '" style="background-color: #06b6d4; color: #ffffff; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">' . htmlspecialchars($ctaText) . '</a>
                    </div>' : '') . '
                </div>
                <div style="text-align: center; padding: 20px; font-size: 12px; color: #6b7280; border-top: 1px solid #e5e7eb;">
                    <p>© 2025 Energia Fácil - Desenvolvido por <a href="https://www.henrique.tec.br" style="color: #06b6d4; text-decoration: none;">Henrique Fagundes</a> - Todos os direitos reservados.</p>
                </div>
            </div>
        </body>
        </html>';

        $phpMailer->Body = $html;
        $phpMailer->send();
        return true;
    } catch (Exception $e) {
        error_log("Erro ao enviar e-mail para $toEmail: " . $e->getMessage());
        return false;
    }
}
?>