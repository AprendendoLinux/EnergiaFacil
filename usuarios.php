<?php
// Declarar a função sendResponse no início
function sendResponse($success, $message) {
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

// Incluir configurações
require_once 'config.db.php';
require_once 'config.smtp.php';

// Importar os namespaces necessários
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_POST['action'] === 'cadastrar') {
    ob_start();

    try {
        if (!$pdo) {
            throw new Exception('Conexão com o banco de dados falhou.');
        }

        $name = trim($_POST['name'] ?? '');
        $mail = trim($_POST['mail'] ?? '');

        if (empty($name)) {
            throw new Exception('O nome completo é obrigatório.');
        }

        if (empty($mail) || !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Por favor, insira um e-mail válido.');
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE mail = ?");
        $stmt->execute([$mail]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception('E-mail já cadastrado.');
        }

        $randomPassword = bin2hex(random_bytes(6));
        $hashedPassword = password_hash($randomPassword, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("INSERT INTO usuarios (mail, name, admin, password) VALUES (?, ?, 0, ?)");
        $stmt->execute([$mail, $name, $hashedPassword]);
        $user_id = $pdo->lastInsertId();

        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+30 days')); // Alterado para 30 dias

        // Armazenar token com contexto 'cadastro'
        $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at, context) VALUES (?, ?, ?, 'cadastro')");
        $stmt->execute([$user_id, $token, $expires_at]);

        // Obter instância configurada do PHPMailer
        $phpMailer = getConfiguredPHPMailer($settings);

        try {
            $phpMailer->addAddress($mail);
            $phpMailer->isHTML(true);
            $phpMailer->Subject = 'Bem-vindo ao Energia Fácil - Defina sua Senha';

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
                    <title>Bem-vindo ao Energia Fácil</title>
                </head>
                <body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
                    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse: collapse;">
                        <tr>
                            <td align="center" style="padding: 20px 0; background-color: #f4f4f4;">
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
                                            <h1 style="color: #333333; font-size: 24px; margin: 0;">Bem-vindo ao Energia Fácil, ' . htmlspecialchars($name) . '!</h1>
                                        </td>
                                    </tr>
                                    <!-- Mensagem -->
                                    <tr>
                                        <td align="center" style="padding: 20px 20px;">
                                            <p style="color: #666666; font-size: 16px; line-height: 1.5; margin: 0;">
                                                Seu cadastro foi realizado com sucesso! Estamos muito felizes em tê-lo(a) conosco. Para começar a usar o sistema, por favor, defina sua senha clicando no botão abaixo:
                                            </p>
                                        </td>
                                    </tr>
                                    <!-- Botão -->
                                    <tr>
                                        <td align="center" style="padding: 20px 20px;">
                                            <a href="' . $reset_link . '" style="display: inline-block; padding: 12px 24px; background-color: #4CAF50; color: #ffffff; text-decoration: none; font-size: 16px; border-radius: 5px; font-weight: bold;">Definir Senha</a>
                                        </td>
                                    </tr>
                                    <!-- Expiração -->
                                    <tr>
                                        <td align="center" style="padding: 0 20px 20px;">
                                            <p style="color: #666666; font-size: 14px; line-height: 1.5; margin: 0;">
                                                Este link expirará em 30 dias (até ' . date('d/m/Y', strtotime('+30 days')) . '). Se o botão acima não funcionar, você pode copiar e colar o seguinte link no seu navegador:
                                            </p>
                                            <p style="color: #4CAF50; font-size: 14px; word-break: break-all; margin: 10px 0 0;">
                                                <a href="' . $reset_link . '" style="color: #4CAF50; text-decoration: none;">' . $reset_link . '</a>
                                            </p>
                                        </td>
                                    </tr>
                                    <!-- Rodapé -->
                                    <tr>
                                        <td align="center" style="padding: 20px; background-color: #f4f4f4; border-bottom-left-radius: 8px; border-bottom-right-radius: 8px;">
                                            <p style="color: #999999; font-size: 12px; margin: 0;">
                                                Se você não solicitou este cadastro, por favor, ignore este e-mail.<br>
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

            if (!$phpMailer->send()) {
                throw new Exception('Falha ao enviar e-mail: ' . $phpMailer->ErrorInfo);
            }

            ob_end_clean();
            sendResponse(true, 'Usuário cadastrado com sucesso. Um e-mail foi enviado para definir a senha.');
        } catch (Exception $e) {
            if (isset($user_id)) {
                $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
                $stmt->execute([$user_id]);
            }
            ob_end_clean();
            throw new Exception('Erro ao enviar e-mail: ' . $e->getMessage());
        }
    } catch (Exception $e) {
        if (isset($user_id)) {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmt->execute([$user_id]);
        }
        ob_end_clean();
        error_log("Erro ao processar cadastro: " . $e->getMessage());
        sendResponse(false, 'Erro ao processar a solicitação: ' . $e->getMessage());
    } catch (Throwable $e) {
        if (isset($user_id)) {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmt->execute([$user_id]);
        }
        ob_end_clean();
        error_log("Erro fatal ao processar cadastro: " . $e->getMessage());
        sendResponse(false, 'Erro interno ao processar cadastro: ' . $e->getMessage());
    }
}

if ($_POST['action'] === 'excluir') {
    ob_start();

    try {
        if (!$pdo) {
            throw new Exception('Conexão com o banco de dados falhou.');
        }

        $user_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($user_id <= 0) {
            throw new Exception('ID de usuário inválido.');
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE id = ?");
        $stmt->execute([$user_id]);
        if ($stmt->fetchColumn() == 0) {
            throw new Exception('Usuário não encontrado.');
        }

        $stmt = $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?");
        $stmt->execute([$user_id]);

        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->execute([$user_id]);

        ob_end_clean();
        sendResponse(true, 'Usuário excluído com sucesso.');
    } catch (Exception $e) {
        ob_end_clean();
        error_log("Erro ao excluir usuário: " . $e->getMessage());
        sendResponse(false, 'Erro ao excluir usuário: ' . $e->getMessage());
    } catch (Throwable $e) {
        ob_end_clean();
        error_log("Erro fatal ao excluir usuário: " . $e->getMessage());
        sendResponse(false, 'Erro interno ao excluir usuário: ' . $e->getMessage());
    }
}

if ($_POST['action'] === 'editar') {
    ob_start();

    try {
        if (!$pdo) {
            throw new Exception('Conexão com o banco de dados falhou.');
        }

        $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        $name = trim($_POST['name'] ?? '');
        $mail = trim($_POST['mail'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $medidor = trim($_POST['edit_medidor'] ?? '');

        if ($user_id <= 0) {
            throw new Exception('ID de usuário inválido.');
        }

        if (empty($name)) {
            throw new Exception('O nome completo é obrigatório.');
        }

        if (empty($mail) || !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Por favor, insira um e-mail válido.');
        }

        // Verificar se o e-mail já existe para outro usuário
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE mail = ? AND id != ?");
        $stmt->execute([$mail, $user_id]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception('E-mail já está em uso por outro usuário.');
        }

        // Preparar a query de atualização
        $query = "UPDATE usuarios SET name = ?, mail = ?, tipo_medidor = ?";
        $params = [$name, $mail, $medidor];

        if (!empty($password)) {
            if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&^#()_+\-=\[\]{}|;:,.<>])[A-Za-z\d@$!%*?&^#()_+\-=\[\]{}|;:,.<>]{8,}$/', $password)) {
                throw new Exception('A senha deve ter no mínimo 8 caracteres, com pelo menos uma letra maiúscula, uma minúscula, um número e um caractere especial.');
            }
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $query .= ", password = ?";
            $params[] = $hashedPassword;
        }

        $query .= " WHERE id = ?";
        $params[] = $user_id;

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);

        ob_end_clean();
        sendResponse(true, 'Usuário atualizado com sucesso.');
    } catch (Exception $e) {
        ob_end_clean();
        error_log("Erro ao editar usuário: " . $e->getMessage());
        sendResponse(false, 'Erro ao editar usuário: ' . $e->getMessage());
    } catch (Throwable $e) {
        ob_end_clean();
        error_log("Erro fatal ao editar usuário: " . $e->getMessage());
        sendResponse(false, 'Erro interno ao editar usuário: ' . $e->getMessage());
    }
}
?>