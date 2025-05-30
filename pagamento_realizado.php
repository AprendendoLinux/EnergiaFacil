<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamento Realizado - Energia Fácil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/index.css">
</head>
<body class="flex flex-col items-center justify-start min-h-screen">

    <!-- Main Content -->
    <div class="container mx-auto text-center mt-24 sm:mt-28 px-4 sm:px-6 lg:px-8" id="mainContent">
        <img src="pic/logo.png" alt="Energia Fácil Logo" class="h-16 sm:h-32 logo mx-auto mb-8 animate-fade-in">
        <h1 class="text-4xl sm:text-5xl font-bold text-gray-800 mb-5 animate-slide-up">Bem-vindo ao Energia Fácil! 🎉</h1>
        <p class="text-lg sm:text-xl text-gray-600 mb-8 max-w-3xl mx-auto animate-slide-up">
            Obrigado por assinar o Energia Fácil. Agora você pode desfrutar do melhor sistema de controle de energia.
        </p>
        
        <!-- Call-to-Action -->
        <div class="max-w-md mx-auto animate-slide-up">
            <a href="index.php">
                <button class="bg-cyan-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-cyan-700 transition-colors w-full max-w-xs shadow-sm">
                    Acessar o Sistema
                </button>
            </a>
            <div class="text-center mt-4">
                <a href="logout.php" class="text-cyan-600 hover:underline text-sm">Voltar ao Login</a>
            </div>
            <div id="message-container"></div>
        </div>
    </div>

    <!-- Footer with Credits -->
    <footer class="footer">
        <p>© 2025 Energia Fácil - Desenvolvido por <a href="https://www.henrique.tec.br" target="_blank" title="Esse cara é pica!">Henrique Fagundes</a> - Todos os direitos reservados.</p>
    </footer>
</body>
</html>