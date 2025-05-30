<?php
session_start();
require 'config.db.php';

$error_message = '';
$success_message = '';

function validateCPF($cpf)
{
    // Remove caracteres não numéricos
    $cpf = preg_replace('/[^0-9]/', '', $cpf);

    // Verifica se tem 11 dígitos
    if (strlen($cpf) !== 11 || !ctype_digit($cpf)) {
        return false;
    }

    // Verifica se todos os dígitos são iguais
    if (preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

    // Cálculo do primeiro dígito verificador
    $sum = 0;
    for ($i = 0; $i < 9; $i++) {
        $sum += (int)$cpf[$i] * (10 - $i);
    }
    $remainder = $sum % 11;
    $digit1 = ($remainder < 2) ? 0 : 11 - $remainder;

    if ((int)$cpf[9] !== $digit1) {
        return false;
    }

    // Cálculo do segundo dígito verificador
    $sum = 0;
    for ($i = 0; $i < 10; $i++) {
        $sum += (int)$cpf[$i] * (11 - $i);
    }
    $remainder = $sum % 11;
    $digit2 = ($remainder < 2) ? 0 : 11 - $remainder;

    return (int)$cpf[10] === $digit2;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $name = trim($_POST['name'] ?? '');
        $cpf = trim($_POST['cpf'] ?? ''); // Mantém o CPF com pontos e traço
        $mail = trim($_POST['mail'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Validações no backend
        if (empty($name) || empty($cpf) || empty($mail) || empty($password) || empty($confirm_password)) {
            throw new Exception("Todos os campos são obrigatórios.");
        }

        if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("E-mail inválido.");
        }

        if (!validateCPF($cpf)) {
            throw new Exception("CPF inválido.");
        }

        if ($password !== $confirm_password) {
            throw new Exception("As senhas não coincidem.");
        }

        // Verificar se o e-mail já existe
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE mail = ?");
        $stmt->execute([$mail]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("E-mail já cadastrado.");
        }

        // Verificar se o CPF já existe
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE cpf = ?");
        $stmt->execute([$cpf]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("CPF já cadastrado.");
        }

        // Hash da senha
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // Inserir usuário no banco
        $stmt = $pdo->prepare("
            INSERT INTO usuarios (name, cpf, mail, password, admin, ativo)
            VALUES (?, ?, ?, ?, 0, 0)
        ");
        $stmt->execute([$name, $cpf, $mail, $password_hash]);

        $user_id = $pdo->lastInsertId();
        $_SESSION['user_id'] = $user_id;
        // Armazenar dados na sessão
        $_SESSION['cadastro'] = [
            'name' => $name,
            'cpf' => $cpf,
            'mail' => $mail
        ];

        // Redirecionar para a página de pagamento
        header('Location: pagamento_cartao.php');
        exit;
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - Energia Fácil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/index.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    <script src="js/cadastro.js"></script>
</head>

<body class="flex flex-col items-center justify-start min-h-screen">

    <!-- Main Content -->
    <div class="container mx-auto text-center mt-16 px-4 sm:px-6 lg:px-8" id="mainContent">
        <img src="pic/logo.png" alt="Energia Fácil Logo" class="h-16 sm:h-32 logo mx-auto mb-8 animate-fade-in">
        <h1 class="text-4xl sm:text-5xl font-bold text-gray-800 mb-5 animate-slide-up">Crie sua Conta</h1>
        <p class="text-lg sm:text-xl text-gray-600 mb-8 max-w-3xl mx-auto animate-slide-up">
            Preencha seus dados para começar a usar o Energia Fácil e gerenciar seu consumo de energia.
        </p>

        <!-- Formulário de Cadastro -->
        <div class="max-w-md mx-auto animate-slide-up">
            <form method="POST" class="space-y-4" id="cadastroForm">
                <div class="input-group flex flex-col">
                    <label for="name" class="text-sm font-semibold text-gray-700 mb-1 text-left">Nome Completo:</label>
                    <input type="text" id="name" name="name"
                        class="p-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 transition-all w-full shadow-sm"
                        required placeholder="Seu nome completo">
                    <p id="nameError" class="text-red-500 text-xs mt-1 hidden">Nome é obrigatório.</p>
                </div>
                <div class="input-group flex flex-col">
                    <label for="cpf" class="text-sm font-semibold text-gray-700 mb-1 text-left">CPF:</label>
                    <input type="text" id="cpf" name="cpf"
                        class="p-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 transition-all w-full shadow-sm"
                        required placeholder="000.000.000-00">
                    <p id="cpfError" class="text-red-500 text-xs mt-1 hidden">CPF inválido.</p>
                </div>
                <div class="input-group flex flex-col">
                    <label for="mail" class="text-sm font-semibold text-gray-700 mb-1 text-left">E-mail:</label>
                    <input type="email" id="mail" name="mail"
                        class="p-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 transition-all w-full shadow-sm"
                        required placeholder="seu@email.com">
                    <p id="mailError" class="text-red-500 text-xs mt-1 hidden">E-mail inválido.</p>
                </div>
                <div class="input-group flex flex-col">
                    <label for="password" class="text-sm font-semibold text-gray-700 mb-1 text-left">Senha:</label>
                    <input type="password" id="password" name="password"
                        class="p-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 transition-all w-full shadow-sm"
                        required placeholder="Crie sua senha">
                    <p id="passwordError" class="text-red-500 text-xs mt-1 hidden">A senha deve ter pelo menos 8
                        caracteres, com 1 letra maiúscula, 1 minúscula, 1 número e 1 caractere especial.</p>
                </div>
                <div class="input-group flex flex-col">
                    <label for="confirm_password" class="text-sm font-semibold text-gray-700 mb-1 text-left">Confirmar
                        Senha:</label>
                    <input type="password" id="confirm_password" name="confirm_password"
                        class="p-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 transition-all w-full shadow-sm"
                        required placeholder="Confirme sua senha">
                    <p id="confirmPasswordError" class="text-red-500 text-xs mt-1 hidden">As senhas não coincidem.</p>
                </div>
                <button type="submit"
                    class="bg-cyan-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-cyan-700 transition-colors w-full shadow-sm">
                    Efetuar Pagamento
                </button>
            </form>
            <div class="text-center mt-4">
                <a href="index.php" class="text-cyan-600 hover:underline text-sm">Voltar ao Login</a>
            </div>
            <div id="message-container"
                data-error-message="<?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>"></div>
        </div>
    </div>

    <!-- Error/Success Modal -->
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

    <!-- Footer with Credits -->
    <footer class="footer">
        <p>© 2025 Energia Fácil - Desenvolvido por <a href="https://www.henrique.tec.fr" target="_blank"
                title="Esse cara é pica!">Henrique Fagundes</a> - Todos os direitos reservados.</p>
    </footer>
</body>

</html>