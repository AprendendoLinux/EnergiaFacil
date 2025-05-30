<?php
// Definir variável para habilitar/desabilitar logs de depuração
$ENABLE_DEBUG_LOGS = false;

session_start();

require 'config.db.php';

$error_message = '';
$success_message = '';
$context = 'recuperação'; // Valor padrão
$page_title = 'Redefinir Senha'; // Título padrão da página

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $token = $_POST['token'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($token) || empty($new_password) || empty($confirm_password)) {
            throw new Exception("Todos os campos são obrigatórios.");
        }

        if ($new_password !== $confirm_password) {
            throw new Exception("As senhas não coincidem.");
        }

        if (strlen($new_password) < 8) {
            throw new Exception("A senha deve ter pelo menos 8 caracteres.");
        }

        // Verificar token e contexto
        $stmt = $pdo->prepare("SELECT user_id, expires_at, context FROM password_resets WHERE token = ?");
        $stmt->execute([$token]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$reset) {
            throw new Exception("Token inválido ou expirado.");
        }

        $expires_at = new DateTime($reset['expires_at']);
        if (new DateTime() > $expires_at) {
            throw new Exception("O token expirou. Solicite uma nova recuperação.");
        }

        $context = $reset['context']; // Atualizar contexto com base no token

        // Atualizar senha
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $reset['user_id']]);

        // Remover token usado
        $stmt = $pdo->prepare("DELETE FROM password_resets WHERE token = ?");
        $stmt->execute([$token]);

        // Definir mensagem de sucesso com base no contexto
        $success_message = $context === 'cadastro' 
            ? "Bem-vindo! Sua senha foi criada com sucesso. Você pode fazer login agora." 
            : "Senha redefinida com sucesso! Você pode fazer login agora.";
    } catch (Exception $e) {
        $error_message = $e->getMessage();
        if ($ENABLE_DEBUG_LOGS) {
            error_log("Erro em redefinir_senha.php: " . $e->getMessage());
        }
    }
} else {
    // Verificar token na URL apenas para requisições GET
    $token = $_GET['token'] ?? '';
    if (empty($token)) {
        $error_message = "Token não fornecido.";
        header('Location: esqueceu_sua_senha.php?error=' . urlencode($error_message));
        exit;
    }

    $stmt = $pdo->prepare("SELECT user_id, expires_at, context FROM password_resets WHERE token = ?");
    $stmt->execute([$token]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reset) {
        $error_message = "Token inválido ou expirado.";
        header('Location: esqueceu_sua_senha.php?error=' . urlencode($error_message));
        exit;
    }

    $expires_at = new DateTime($reset['expires_at']);
    if (new DateTime() > $expires_at) {
        $error_message = "O token expirou. Solicite uma nova recuperação.";
        header('Location: esqueceu_sua_senha.php?error=' . urlencode($error_message));
        exit;
    }

    $context = $reset['context']; // Atualizar contexto com base no token
    $page_title = $context === 'cadastro' ? 'Criar Senha' : 'Redefinir Senha'; // Ajustar título da página
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Energia Fácil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/index.css">
</head>
<body class="flex flex-col items-center justify-start min-h-screen">

    <!-- Main Content -->
    <div class="container mx-auto text-center mt-24 sm:mt-28 px-4 sm:px-6 lg:px-8" id="mainContent">
        <img src="pic/logo.png" alt="Energia Fácil Logo" class="h-16 sm:h-32 logo mx-auto mb-8 animate-fade-in">
        <h1 class="text-4xl sm:text-5xl font-bold text-gray-800 mb-5 animate-slide-up"><?php echo htmlspecialchars($page_title); ?></h1>
        <p class="text-lg sm:text-xl text-gray-600 mb-8 max-w-3xl mx-auto animate-slide-up">
            Insira sua nova senha para <?php echo $context === 'cadastro' ? 'criar seu acesso' : 'redefinir seu acesso'; ?>. A senha deve ter pelo menos 8 caracteres.
        </p>
        
        <!-- Formulário de Redefinição de Senha -->
        <div class="max-w-md mx-auto animate-slide-up">
            <?php if ($success_message): ?>
                <div class="bg-green-100 text-green-700 p-3 rounded-lg mb-6 text-sm text-center w-full success-message shadow-sm">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            <?php if (empty($success_message)): ?>
                <form method="POST" class="space-y-4" id="resetForm">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="input-group flex flex-col">
                        <label for="new_password" class="text-sm font-semibold text-gray-700 mb-1 text-left">Nova Senha:</label>
                        <input 
                            type="password" 
                            id="new_password" 
                            name="new_password" 
                            class="p-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 transition-all w-full shadow-sm" 
                            required
                            placeholder="Nova senha"
                        >
                    </div>
                    <div class="input-group flex flex-col">
                        <label for="confirm_password" class="text-sm font-semibold text-gray-700 mb-1 text-left">Confirmar Senha:</label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="p-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 transition-all w-full shadow-sm" 
                            required
                            placeholder="Confirmar senha"
                        >
                    </div>
                    <button type="submit" class="bg-cyan-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-cyan-700 transition-colors w-full shadow-sm">
                        <?php echo $context === 'cadastro' ? 'Criar Senha' : 'Redefinir Senha'; ?>
                    </button>
                </form>
            <?php endif; ?>
            <div class="text-center mt-4">
                <a href="index.php" class="text-cyan-600 hover:underline text-sm">Voltar ao Login</a>
            </div>
            <div id="message-container" data-error-message="<?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>" data-success-message="<?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?>" data-context="<?php echo htmlspecialchars($context, ENT_QUOTES, 'UTF-8'); ?>"></div>
        </div>
    </div>

    <!-- Footer with Credits -->
    <footer class="footer">
        <p>© 2025 Energia Fácil - Desenvolvido por <a href="https://www.henrique.tec.br" target="_blank" title="Esse cara é pica!">Henrique Fagundes</a> - Todos os direitos reservados.</p>
    </footer>

    <!-- Error/Success Modal -->
    <div id="messageModal" class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center hidden opacity-0 transition-opacity duration-300 z-10000">
        <div class="bg-white rounded-xl p-8 max-w-md w-full transform scale-95 transition-transform duration-300 shadow-xl">
            <h3 id="modalTitle" class="text-xl font-bold text-gray-800 mb-4"></h3>
            <p id="modalMessage" class="text-sm text-gray-600 mb-6"></p>
            <div class="flex justify-end">
                <button id="closeModal" class="bg-cyan-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-cyan-700 transition-colors shadow-sm">OK</button>
            </div>
        </div>
    </div>

    <script>
        // Função para mostrar o modal
        function showModal(title, message, isSuccess = false) {
            const modal = document.getElementById('messageModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalMessage = document.getElementById('modalMessage');
            modalTitle.textContent = isSuccess ? title : 'Erro';
            modalMessage.textContent = message;
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                modal.classList.add('opacity-100');
            }, 10);
        }

        // Função para fechar o modal
        function closeModal() {
            const modal = document.getElementById('messageModal');
            const modalTitle = document.getElementById('modalTitle');
            modal.classList.remove('opacity-100');
            modal.classList.add('opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                if (modalTitle.textContent === 'Crie sua Senha' || modalTitle.textContent === 'Redefinir Senha') {
                    window.location.href = 'index.php';
                }
            }, 300);
        }

        // Evento para fechar o modal ao clicar em OK
        document.getElementById('closeModal').addEventListener('click', () => {
            closeModal();
        });

        // Mostrar mensagem de erro ou sucesso ao carregar a página
        document.addEventListener('DOMContentLoaded', () => {
            const messageContainer = document.getElementById('message-container');
            const errorMessage = messageContainer.dataset.errorMessage;
            const successMessage = messageContainer.dataset.successMessage;
            const context = messageContainer.dataset.context;

            if (errorMessage) {
                showModal('Erro', errorMessage);
            } else if (successMessage) {
                const modalTitle = context === 'cadastro' ? 'Crie sua Senha' : 'Redefinir Senha';
                showModal(modalTitle, successMessage, true);
            }
        });
    </script>
</body>
</html>
