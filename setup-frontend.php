<?php
// Garantir que as variáveis sejam definidas
$labels = isset($labels) && is_array($labels) ? $labels : [];
$ENABLE_DEBUG_LOGS = isset($ENABLE_DEBUG_LOGS) ? $ENABLE_DEBUG_LOGS : false;
$error_message = isset($error_message) ? $error_message : '';
$success_message = isset($success_message) ? $success_message : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boas-vindas - Controle de Energia</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 font-sans">
    <!-- Elemento para passar dados do PHP para o JavaScript -->
    <div id="setup-data"
        class="hidden"
        data-labels='<?php echo json_encode($labels); ?>'
        data-enable-debug-logs='<?php echo json_encode($ENABLE_DEBUG_LOGS); ?>'
        data-has-error='<?php echo json_encode(!empty($error_message)); ?>'></div>

    <div class="container mx-auto p-4 sm:p-6">
        <!-- Página de Boas-Vindas -->
        <div id="welcomePage" class="bg-white rounded-lg shadow-lg p-4 sm:p-6 max-w-xl sm:max-w-3xl mx-auto text-center">
            <h1 class="text-2xl sm:text-3xl font-bold mb-4">Bem-vindo(a) <?php echo htmlspecialchars($name); ?>!</h1>
            <p class="text-sm sm:text-base text-gray-700 mb-4 text-justify">
                O <strong>Controle de Energia</strong> é uma ferramenta poderosa projetada para transformar a forma como você gerencia seu consumo de energia elétrica. Com ele, você pode monitorar o consumo mensal em tempo real, calcular custos detalhados com base em taxas específicas, e acompanhar os leituras de faturamento de forma precisa. O sistema oferece relatórios detalhados, histórico de consumo, e alertas para Picos de uso, ajudando você a identificar oportunidades de economia, planejar suas finanças com antecedência e garantir conformidade com regulamentações locais. Seja para uso residencial ou comercial, o Controle de Energia é seu parceiro para uma gestão energética eficiente e sustentável.
            </p>
            <p class="text-sm sm:text-base text-gray-700 mb-4 text-justify">
                Antes de iniciar, é preciso fazer a configuração inicial. Isso envolve definir o <strong>tipo de medidor (4, 5 ou 6 dígitos)</strong>, as <strong>taxas de iluminação pública</strong>, que variam conforme o consumo de energia (kWh) e são exigidas por regulamentações locais, e a <strong>primeira leitura</strong>, que estabelece as datas de início e fim para rastrear seu consumo e custos. As datas de leitura atual e próxima estão na conta de luz, geralmente no campo de período de leitura ou faturamento. Verifique a conta mais recente para confirmar, pois essas datas servem de base para os cálculos do sistema.
            </p>
            <p class="text-sm sm:text-base text-gray-700 mb-4 text-justify">
                Preencher essas informações corretamente é essencial para o funcionamento do sistema. Dados incorretos, como taxas de iluminação pública erradas ou datas de leitura imprecisas, podem levar a cálculos de custos equivocados, relatórios inconsistentes e decisões financeiras inadequadas. Por exemplo, uma data de leitura errada pode distorcer o histórico de consumo, enquanto taxas incorretas afetam o valor total da fatura. Revise cuidadosamente cada campo antes de salvar para garantir que o Controle de Energia forneça resultados confiáveis e úteis para o seu planejamento energético.
            </p>
            <p class="text-sm sm:text-base text-gray-700 mb-6 text-justify">
                Essa configuração inicial é o primeiro passo para desbloquear todas as funcionalidades do Controle de Energia. Sem ela, o sistema não poderá calcular seus custos com precisão ou gerar relatórios úteis. Para entender melhor como o sistema funciona e como preencher os dados, <a href="#" onclick="openVideoModal()" class="text-blue-500 hover:underline">assista ao vídeo explicativo</a> onde eu detalho tudo. Vamos configurar agora para você começar a gerenciar sua energia de forma inteligente!
            </p>
            <div class="flex flex-col sm:flex-row justify-center space-y-2 sm:space-y-0 sm:space-x-4">
                <button id="showSetupForm" class="bg-blue-500 text-white px-4 py-2 rounded text-sm sm:text-base hover:bg-blue-600">Configurar Agora</button>
                <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded text-sm sm:text-base hover:bg-red-600">Sair</a>
            </div>
        </div>

        <!-- Página do Formulário -->
        <div id="setupFormPage" class="bg-white rounded-lg shadow-lg p-4 sm:p-6 max-w-2xl mx-auto hidden">
            <h2 class="text-lg sm:text-xl font-semibold mb-4">Configuração Inicial</h2>

            <?php if ($error_message): ?>
                <div class="bg-red-100 text-red-700 p-4 rounded mb-4 text-sm">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if ($success_message): ?>
                <div class="bg-green-100 text-green-700 p-4 rounded mb-4 text-sm">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4 sm:space-y-6" id="setupForm">
                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">

                <div class="space-y-4">
                    <label class="block text-sm sm:text-base font-medium">Escolha o tipo do medidor</label>
                    <select
                        name="medidor"
                        id="medidor"
                        class="w-full p-2 border border-gray-300 rounded"
                        required
                        oninvalid="this.setCustomValidity('Por favor, selecione o tipo do medidor.')"
                        oninput="this.setCustomValidity('')">
                        <option value="" disabled <?php echo !isset($tipo_medidor) ? 'selected' : ''; ?>>Selecione uma opção</option>
                        <option value="4" <?php echo (isset($tipo_medidor) && $tipo_medidor == '4') ? 'selected' : ''; ?>>4 posições</option>
                        <option value="5" <?php echo (isset($tipo_medidor) && $tipo_medidor == '5') ? 'selected' : ''; ?>>5 posições</option>
                        <option value="6" <?php echo (isset($tipo_medidor) && $tipo_medidor == '6') ? 'selected' : ''; ?>>6 posições</option>
                    </select>
                </div>
                <div class="space-y-4">
                    <h3 class="text-base sm:text-lg font-medium">Taxas de Iluminação Pública</h3>
                    <div class="max-h-64 overflow-y-auto pr-2">
                        <?php
                        $labels = [
                            'Até 80 kWh',
                            '81-100 kWh',
                            '101-140 kWh',
                            '141-200 kWh',
                            '201-300 kWh',
                            '301-400 kWh',
                            '401-500 kWh',
                            '501-600 kWh',
                            '601-700 kWh',
                            '701-800 kWh',
                            '801-900 kWh',
                            '901-1000 kWh',
                            '1001-2000 kWh',
                            '2001-3000 kWh',
                            '3001-4000 kWh',
                            '4001-5000 kWh',
                            '5001-6000 kWh',
                            '6001-7000 kWh',
                            '7001-8000 kWh',
                            '8001-9000 kWh',
                            '9001-10000 kWh',
                            '10001-15000 kWh',
                            '15001-20000 kWh',
                            '20001-25000 kWh',
                            '25001-30000 kWh',
                            '30001-35000 kWh',
                            '35001-40000 kWh',
                            '40001-45000 kWh',
                            '45001-50000 kWh',
                            '50001-75000 kWh',
                            '75001-100000 kWh',
                            '100001-200000 kWh',
                            'Acima de 200000 kWh'
                        ];
                        foreach ($labels as $index => $label):
                        ?>
                            <div class="flex items-center space-x-2 mb-1">
                                <label class="block text-xs sm:text-sm font-medium w-2/3 sm:w-1/2"><?php echo $label; ?></label>
                                <div class="flex items-center w-1/3 sm:w-1/2">
                                    <span class="text-xs sm:text-sm font-medium mr-1">R$</span>
                                    <input
                                        type="number"
                                        step="0.01"
                                        name="preco[<?php echo $index; ?>]"
                                        value="<?php echo number_format($precos_padrao[$index], 2, '.', ''); ?>"
                                        class="w-full p-1 sm:p-2 border rounded text-xs sm:text-sm"
                                        required
                                        min="0"
                                        oninvalid="this.setCustomValidity('Por favor, insira um preço válido maior ou igual a 0.')"
                                        oninput="this.setCustomValidity('')">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="space-y-4">
                    <h3 class="text-base sm:text-lg font-medium">Leitura Inicial</h3>
                    <div>
                        <label class="block text-sm font-medium">Início da Leitura Inicial</label>
                        <input
                            type="date"
                            name="leitura_atual"
                            id="leitura_atual"
                            value="<?php echo $data_atual; ?>"
                            class="w-full p-2 border rounded text-sm"
                            required
                            oninvalid="this.setCustomValidity('Por favor, selecione a data da última leitura.')"
                            oninput="this.setCustomValidity('')">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Fim da Leitura Inicial</label>
                        <input
                            type="date"
                            name="proxima_leitura"
                            value="<?php echo $data_proxima_leitura; ?>"
                            class="w-full p-2 border rounded text-sm"
                            required
                            oninvalid="this.setCustomValidity('Por favor, selecione a data da próxima leitura.')"
                            oninput="this.setCustomValidity('')">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">kWh da Leitura Inicial</label>
                        <input
                            type="number"
                            name="kwh_leitura"
                            id="kwh_leitura"
                            value="0"
                            class="w-full p-2 border rounded text-sm"
                            required
                            min="0"
                            oninvalid="this.setCustomValidity('Por favor, insira um valor de kWh maior ou igual a 0.')"
                            oninput="this.setCustomValidity('')">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Preço do kWh (R$)</label>
                        <input
                            type="number"
                            step="0.00001"
                            name="preco_kwh"
                            value="0.00000"
                            class="w-full p-2 border rounded text-sm"
                            required
                            min="0"
                            oninvalid="this.setCustomValidity('Por favor, insira um preço de kWh maior que 0.')"
                            oninput="this.setCustomValidity('')">
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-2">
                    <button type="button" id="showWelcomePage" class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Cancelar</button>
                    <button type="submit" class="bg-blue-500 text-white px-3 py-2 rounded text-sm hover:bg-blue-600">Salvar Configuração</button>
                </div>
            </form>
        </div>

        <!-- Modal do Vídeo -->
        <div id="videoModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg p-4 max-w-2xl w-full relative">
                <button onclick="closeVideoModal()" class="absolute top-2 right-2 text-gray-600 hover:text-gray-800">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                <iframe id="videoIframe" class="w-full h-96" src="https://www.youtube.com/embed/EhwIGnvngMY?rel=0" frameborder="0" allowfullscreen></iframe>
            </div>
        </div>
    </div>

    <script src="js/setup.js" onerror="console.error('Falha ao carregar js/setup.js. Verifique o caminho, permissões ou tipo MIME.');" onload="console.log('js/setup.js carregado com sucesso.');"></script>
</body>

</html>