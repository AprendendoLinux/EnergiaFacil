<?php
// Definir variável para habilitar/desabilitar logs de depuração
$ENABLE_DEBUG_LOGS = false;

session_start();

// Verificar se o usuário já está autenticado
if (isset($_SESSION['user_id'])) {
    header('Location: sistema.php');
    exit;
}

require 'config.db.php';

$error_message = '';
$success_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $mail = $_POST['mail'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($mail) || empty($password)) {
            throw new Exception("E-mail e senha são obrigatórios.");
        }

        // Buscar usuário
        $stmt = $pdo->prepare("SELECT id, password FROM usuarios WHERE mail = ?");
        $stmt->execute([$mail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            throw new Exception("E-mail ou senha inválidos.");
        }

        // Criar sessão
        $_SESSION['user_id'] = $user['id'];

        // Verificar se o usuário tem configuração inicial
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM leituras_ativas WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $has_leitura = $stmt->fetchColumn() > 0;

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM taxa_iluminacao_publica WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $has_taxas = $stmt->fetchColumn() > 0;
        if (!$user['ativo']) {
            header('Location: pagamento_cartao.php');
        } else
        if ($has_leitura && $has_taxas) {
            header('Location: sistema.php');
        } else {
            header('Location: setup.php');
        }
        exit;
    } catch (Exception $e) {
        $error_message = $e->getMessage();
        if ($ENABLE_DEBUG_LOGS) {
            error_log("Erro em index.php: " . $e->getMessage());
        }
    }
}

// Exibir mensagens de sessão
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bem-vindo ao Energia Fácil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/index.css">

    <!-- Meta Tags Gerais -->
    <meta name="description"
        content="Tenha o controle da sua conta de energia elétrica na palma da sua mão com o Energia Fácil!">

    <!-- Meta Tags Open Graph para Redes Sociais -->
    <meta property="og:title" content="Energia Fácil - Controle de consumo de Energia">
    <meta property="og:description"
        content="Tenha o controle da sua conta de energia elétrica na palma da sua mão com o Energia Fácil!">
    <meta property="og:image"
        content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/pic/card.jpg'; ?>">
    <meta property="og:url"
        content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/index.php'; ?>">
    <meta property="og:type" content="website">

    <!-- Meta Tags para Twitter (opcional, mas recomendado) -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Energia Fácil - Controle de consumo de Energia">
    <meta name="twitter:description"
        content="Tenha o controle da sua conta de energia elétrica na palma da sua mão com o Energia Fácil!">
    <meta name="twitter:image"
        content="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/pic/card.jpg'; ?>">
</head>

<body class="flex flex-col items-center justify-start min-h-screen">
    <!-- Login Frame Horizontal -->
    <div class="login-frame" id="loginFrame">
        <div class="form-container">
            <!-- Botão de Login para telas pequenas -->
            <button id="loginButton"
                class="bg-cyan-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-cyan-700 transition-colors w-full sm:hidden shadow-sm">Login</button>
            <!-- Formulário de Login para telas maiores -->
            <form method="POST" class="hidden sm:flex items-center space-x-4 sm:space-x-3 flex-wrap" id="loginForm">
                <div class="input-group flex items-center space-x-3 flex-grow">
                    <label for="mail" class="text-sm font-semibold text-gray-700 hidden sm:block">E-mail:</label>
                    <input type="text" id="mail" name="mail"
                        class="p-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 transition-all w-full sm:w-48 md:w-64 shadow-sm"
                        required oninvalid="this.setCustomValidity('Por favor, insira o e-mail.')"
                        oninput="this.setCustomValidity('')" placeholder="Seu e-mail">
                </div>
                <div class="input-group flex items-center space-x-3 flex-grow">
                    <label for="password" class="text-sm font-semibold text-gray-700 hidden sm:block">Senha:</label>
                    <input type="password" id="password" name="password"
                        class="p-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 transition-all w-full sm:w-48 md:w-64 shadow-sm"
                        required oninvalid="this.setCustomValidity('Por favor, insira a senha.')"
                        oninput="this.setCustomValidity('')" placeholder="Sua senha">
                </div>
                <button type="submit"
                    class="bg-cyan-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-cyan-700 transition-colors w-full sm:w-auto shadow-sm">Entrar</button>
            </form>
            <a href="esqueceu_sua_senha.php"
                class="text-cyan-600 hover:underline text-sm block sm:inline mt-3 sm:mt-0 hidden sm:block">Esqueci minha
                senha</a>
            <?php if ($success_message): ?>
            <div
                class="bg-green-100 text-green-700 p-3 rounded-lg mt-3 text-sm text-center w-full success-message shadow-sm hidden sm:block">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
            <?php endif; ?>
            <div id="error-message-container"
                data-error-message="<?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>"></div>
        </div>
    </div>

    <!-- Login Modal para telas pequenas -->
    <div id="loginModal"
        class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center hidden opacity-0 transition-opacity duration-300 z-1001">
        <div
            class="modal-content bg-white rounded-xl p-8 max-w-md w-full transform scale-95 transition-transform duration-300 shadow-xl">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Login</h3>
            <form method="POST" id="loginModalForm" class="flex flex-col space-y-4">
                <div class="input-group flex flex-col">
                    <label for="modalMail" class="text-sm font-semibold text-gray-700 mb-1">E-mail:</label>
                    <input type="text" id="modalMail" name="mail"
                        class="p-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 transition-all w-full shadow-sm"
                        required oninvalid="this.setCustomValidity('Por favor, insira o e-mail.')"
                        oninput="this.setCustomValidity('')" placeholder="Seu e-mail">
                </div>
                <div class="input-group flex flex-col">
                    <label for="modalPassword" class="text-sm font-semibold text-gray-700 mb-1">Senha:</label>
                    <input type="password" id="modalPassword" name="password"
                        class="p-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500 transition-all w-full shadow-sm"
                        required oninvalid="this.setCustomValidity('Por favor, insira a senha.')"
                        oninput="this.setCustomValidity('')" placeholder="Sua senha">
                </div>
                <button type="submit"
                    class="bg-cyan-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-cyan-700 transition-colors shadow-sm">Entrar</button>
                <a href="esqueceu_sua_senha.php" class="text-cyan-600 hover:underline text-sm text-center">Esqueci minha
                    senha</a>
                <?php if ($success_message): ?>
                <div class="bg-green-100 text-green-700 p-3 rounded-lg text-sm text-center success-message shadow-sm">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
                <?php endif; ?>
            </form>
            <div class="flex justify-end mt-4">
                <button id="closeLoginModal"
                    class="bg-gray-300 text-gray-700 px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-gray-400 transition-colors shadow-sm">Cancelar</button>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container mx-auto text-center mt-24 sm:mt-28 px-4 sm:px-6 lg:px-8" id="mainContent">
        <img src="pic/logo.png" alt="Energia Fácil Logo" class="h-16 sm:h-32 logo mx-auto mb-8 animate-fade-in">
        <h1 class="text-4xl sm:text-5xl font-bold text-gray-800 mb-5 animate-slide-up">Bem-vindo ao Energia Fácil!</h1>
        <p class="text-lg sm:text-xl text-gray-600 mb-10 max-w-3xl mx-auto animate-slide-up">Controle sua energia como
            nunca antes! Economize, monitore e simplifique sua vida com uma plataforma moderna e intuitiva.</p>

        <!-- Promotional Banner -->
        <div class="banner relative">
            <h2 class="text-3xl sm:text-4xl font-bold mb-5">Assine por apenas <span class="text-yellow-300">R$
                    9,99/mês</span>!</h2>
            <p class="text-lg sm:text-xl mb-6 max-w-2xl mx-auto">Desbloqueie ferramentas poderosas para gerenciar seu
                consumo de energia e economizar com nossa oferta promocional exclusiva!</p>
            <button id="subscribeButton">Assine Agora</button>
        </div>

        <!-- Benefits Section -->
        <div class="mt-16">
            <h2 class="text-3xl sm:text-4xl font-bold text-gray-800 mb-8 animate-slide-up">Por que escolher o Energia
                Fácil?</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-8 mb-16">
                <div class="p-8 bg-white rounded-xl shadow-lg benefit-card">
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Controle Total</h3>
                    <p class="text-gray-600">Monitore seu consumo em tempo real com gráficos interativos e alertas
                        personalizados.</p>
                </div>
                <div class="p-8 bg-white rounded-xl shadow-lg benefit-card">
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Economia Garantida</h3>
                    <p class="text-gray-600">Receba dicas personalizadas para reduzir sua conta com base no seu uso de
                        energia.</p>
                </div>
                <div class="p-8 bg-white rounded-xl shadow-lg benefit-card">
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Acesso Multiplataforma</h3>
                    <p class="text-gray-600">Use no celular, tablet ou desktop com uma interface fluida e amigável.</p>
                </div>
            </div>
        </div>

        <!-- Screenshots Section -->
        <div class="mt-16">
            <h2 class="text-3xl sm:text-4xl font-bold text-gray-800 mb-8 animate-slide-up">Explore nossa plataforma</h2>
            <p class="text-lg sm:text-xl text-gray-600 mb-10 max-w-3xl mx-auto animate-slide-up">Veja como o Energia
                Fácil funciona em qualquer dispositivo, com um design moderno e fácil de usar.</p>
            <div class="screenshot-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-16">
                <img src="pic/desktop1.png" alt="Tela Desktop 1" class="rounded-lg shadow-md animate-fade-in desktop"
                    onclick="openImageModal(this)">
                <img src="pic/desktop2.png" alt="Tela Desktop 2" class="rounded-lg shadow-md animate-fade-in desktop"
                    onclick="openImageModal(this)">
                <img src="pic/desktop3.png" alt="Tela Desktop 3" class="rounded-lg shadow-md animate-fade-in desktop"
                    onclick="openImageModal(this)">
                <img src="pic/desktop4.png" alt="Tela Desktop 4" class="rounded-lg shadow-md animate-fade-in desktop"
                    onclick="openImageModal(this)">
                <img src="pic/mobile1.png" alt="Tela Mobile 1" class="rounded-lg shadow-md animate-fade-in mobile"
                    onclick="openImageModal(this)">
                <img src="pic/mobile2.png" alt="Tela Mobile 2" class="rounded-lg shadow-md animate-fade-in mobile"
                    onclick="openImageModal(this)">
                <img src="pic/mobile3.png" alt="Tela Mobile 3" class="rounded-lg shadow-md animate-fade-in mobile"
                    onclick="openImageModal(this)">
                <img src="pic/mobile4.png" alt="Tela Mobile 4" class="rounded-lg shadow-md animate-fade-in mobile"
                    onclick="openImageModal(this)">
            </div>
        </div>
    </div>

    <!-- Footer with Credits -->
    <footer class="footer">
        <p>© 2025 Energia Fácil - Desenvolvido por <a href="https://www.henrique.tec.br" target="_blank"
                title="Esse cara é pica!">Henrique Fagundes</a> - Todos os direitos reservados.</p>
    </footer>

    <!-- Error Modal -->
    <div id="errorModal"
        class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center hidden opacity-0 transition-opacity duration-300">
        <div
            class="bg-white rounded-xl p-8 max-w-md w-full transform scale-95 transition-transform duration-300 shadow-xl">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Erro</h3>
            <p id="errorMessage" class="text-sm text-gray-600 mb-6"></p>
            <div class="flex justify-end">
                <button id="closeErrorModal"
                    class="bg-cyan-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-cyan-700 transition-colors shadow-sm">OK</button>
            </div>
        </div>
    </div>

    <!-- Image Modal -->
    <div id="imageModal"
        class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center hidden opacity-0 transition-opacity duration-300 z-1002">
        <div class="modal-content transform scale-95 transition-transform duration-300 flex flex-col items-center">
            <span id="closeImageModal" class="close-btn"></span>
            <img id="modalImage" src="" alt="Imagem Ampliada">
        </div>
    </div>

    <script src="js/index.js"></script>
</body>

</html>