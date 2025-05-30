<?php
// Iniciar a sessão
session_start();

// Incluir configuração do banco de dados
require_once __DIR__ . '/config.db.php';

// Verificar se o usuário está autenticado
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user["ativo"]) {
    header('Location: pagamento_cartao.php');
    exit;
}

// Garantir que as variáveis sejam definidas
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
$ENABLE_DEBUG_LOGS = false;
$error_message = '';
$success_message = '';
$tipo_medidor = null;
$precos_padrao = array_fill(0, count($labels), 0.00);
$user_id = $_SESSION['user_id'];

// Obter o nome do usuário do banco de dados
try {
    $stmt = $pdo->prepare("SELECT name FROM usuarios WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    $name = $user && !empty($user['name']) ? htmlspecialchars($user['name']) : 'Usuário';
} catch (PDOException $e) {
    if ($ENABLE_DEBUG_LOGS) {
        error_log("Erro ao consultar nome do usuário: " . $e->getMessage());
    }
    $name = 'Usuário';
    $_SESSION['error_message'] = "Erro ao carregar informações do usuário.";
    header('Location: index.php');
    exit;
}

// Processar o formulário se for enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validar dados do formulário
        $tipo_medidor = filter_input(INPUT_POST, 'medidor', FILTER_VALIDATE_INT);
        $leitura_atual = filter_input(INPUT_POST, 'leitura_atual', FILTER_SANITIZE_STRING);
        $proxima_leitura = filter_input(INPUT_POST, 'proxima_leitura', FILTER_SANITIZE_STRING);
        $kwh_leitura = filter_input(INPUT_POST, 'kwh_leitura', FILTER_VALIDATE_INT);
        $preco_kwh = filter_input(INPUT_POST, 'preco_kwh', FILTER_VALIDATE_FLOAT);
        $precos = isset($_POST['preco']) && is_array($_POST['preco']) ? $_POST['preco'] : [];

        // Validações no backend
        if (!$tipo_medidor || !in_array($tipo_medidor, [4, 5, 6])) {
            throw new Exception("Tipo de medidor inválido.");
        }
        if (!$leitura_atual || !$proxima_leitura || strtotime($proxima_leitura) <= strtotime($leitura_atual)) {
            throw new Exception("A data da próxima leitura deve ser posterior à data da última leitura.");
        }
        if ($kwh_leitura === false || $kwh_leitura < 0 || !preg_match('/^\d+$/', $kwh_leitura)) {
            throw new Exception("O kWh da leitura deve ser um número inteiro não negativo.");
        }
        // Validar número de dígitos com base no tipo de medidor
        $max_digits = $tipo_medidor;
        $max_value = (int) str_repeat('9', $max_digits);
        if ($kwh_leitura > $max_value) {
            throw new Exception("O kWh da leitura excede o limite de $max_digits dígitos para o medidor selecionado.");
        }
        if ($preco_kwh === false || $preco_kwh <= 0) {
            throw new Exception("O preço do kWh deve ser maior que 0.");
        }
        foreach ($precos as $index => $preco) {
            $preco = floatval($preco);
            if ($preco < 0 || is_nan($preco)) {
                throw new Exception("O preço para o intervalo {$labels[$index]} deve ser maior ou igual a 0.");
            }
            $precos[$index] = $preco;
        }

        // Iniciar transação
        $pdo->beginTransaction();

        // Salvar tipo_medidor na tabela usuarios
        $stmt = $pdo->prepare("UPDATE usuarios SET tipo_medidor = ? WHERE id = ?");
        $stmt->execute([$tipo_medidor, $user_id]);

        // Salvar leitura inicial na tabela leituras_ativas
        $stmt = $pdo->prepare("
            INSERT INTO leituras_ativas (user_id, leitura_atual, proxima_leitura, kwh_leitura, preco_kwh)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $leitura_atual, $proxima_leitura, $kwh_leitura, $preco_kwh]);

        // Salvar taxas de iluminação pública
        $taxas = [];
        foreach ($labels as $index => $label) {
            $kwh_min = 0;
            $kwh_max = 0;

            // Verificar se é o último label ("Acima de 200000 kWh")
            if ($label === 'Acima de 200000 kWh') {
                $kwh_min = 200001; // Definir explicitamente para o último intervalo
                $kwh_max = PHP_INT_MAX;
            } else {
                // Usar expressão regular para os outros labels
                preg_match('/(\d+)?-?(\d+)?/', $label, $matches);
                $kwh_min = $index === 0 ? 0 : (isset($matches[1]) ? intval($matches[1]) : 0);
                $kwh_max = isset($matches[2]) ? intval($matches[2]) : $kwh_min;
            }

            $taxas[] = [
                'kwh_min' => $kwh_min,
                'kwh_max' => $kwh_max,
                'preco' => $precos[$index]
            ];
        }
        $stmt = $pdo->prepare("
            INSERT INTO taxa_iluminacao_publica (user_id, configuracao)
            VALUES (?, ?)
        ");
        $stmt->execute([$user_id, json_encode($taxas)]);

        // Confirmar transação
        $pdo->commit();

        $success_message = "Configuração salva com sucesso!";
        $_SESSION['success_message'] = $success_message;
        header('Location: sistema.php');
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = $e->getMessage();
        if ($ENABLE_DEBUG_LOGS) {
            error_log("Erro ao salvar configuração: " . $error_message);
        }
    }
}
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
    <div id="setup-data" class="hidden" data-labels='<?php echo json_encode($labels); ?>'
        data-enable-debug-logs='<?php echo json_encode($ENABLE_DEBUG_LOGS); ?>'
        data-has-error='<?php echo json_encode(!empty($error_message)); ?>'></div>

    <div class="container mx-auto p-4 sm:p-6">
        <!-- Página de Boas-Vindas -->
        <div id="welcomePage"
            class="bg-white rounded-lg shadow-lg p-4 sm:p-6 max-w-xl sm:max-w-3xl mx-auto text-center">
            <h1 class="text-2xl sm:text-3xl font-bold mb-4">Bem-vindo(a) <?php echo htmlspecialchars($name); ?>!</h1>
            <p class="text-sm sm:text-base text-gray-700 mb-4 text-justify">
                O <strong>Controle de Energia</strong> é uma ferramenta poderosa projetada para transformar a forma como
                você gerencia seu consumo de energia elétrica. Com ele, você pode monitorar o consumo mensal em tempo
                real, calcular custos detalhados com base em taxas específicas, e acompanhar os leituras de faturamento
                de forma precisa. O sistema oferece relatórios detalhados, histórico de consumo, e alertas para Picos de
                uso, ajudando você a identificar oportunidades de economia, planejar suas finanças com antecedência e
                garantir conformidade com regulamentações locais. Seja para uso residencial ou comercial, o Controle de
                Energia é seu parceiro para uma gestão energética eficiente e sustentável.
            </p>
            <p class="text-sm sm:text-base text-gray-700 mb-4 text-justify">
                Antes de iniciar, é preciso fazer a configuração inicial. Isso envolve definir o <strong>tipo de medidor
                    (4, 5 ou 6 dígitos)</strong>, as <strong>taxas de iluminação pública</strong>, que variam conforme o
                consumo de energia (kWh) e são exigidas por regulamentações locais, e a <strong>primeira
                    leitura</strong>, que estabelece as datas de início e fim para rastrear seu consumo e custos. As
                datas de leitura atual e próxima estão na conta de luz, geralmente no campo de período de leitura ou
                faturamento. Verifique a conta mais recente para confirmar, pois essas datas servem de base para os
                cálculos do sistema.
            </p>
            <p class="text-sm sm:text-base text-gray-700 mb-4 text-justify">
                Preencher essas informações corretamente é essencial para o funcionamento do sistema. Dados incorretos,
                como taxas de iluminação pública erradas ou datas de leitura imprecisas, podem levar a cálculos de
                custos equivocados, relatórios inconsistentes e decisões financeiras inadequadas. Por exemplo, uma data
                de leitura errada pode distorcer o histórico de consumo, enquanto taxas incorretas afetam o valor total
                da fatura. Revise cuidadosamente cada campo antes de salvar para garantir que o Controle de Energia
                forneça resultados confiáveis e úteis para o seu planejamento energético.
            </p>
            <p class="text-sm sm:text-base text-gray-700 mb-6 text-justify">
                Essa configuração inicial é o primeiro passo para desbloquear todas as funcionalidades do Controle de
                Energia. Sem ela, o sistema não poderá calcular seus custos com precisão ou gerar relatórios úteis. Para
                entender melhor como o sistema funciona e como preencher os dados, <a href="#"
                    onclick="openVideoModal()" class="text-blue-500 hover:underline">assista ao vídeo explicativo</a>
                onde eu detalho tudo. Vamos configurar agora para você começar a gerenciar sua energia de forma
                inteligente!
            </p>
            <div class="flex flex-col sm:flex-row justify-center space-y-2 sm:space-y-0 sm:space-x-4">
                <button id="showSetupForm"
                    class="bg-blue-500 text-white px-4 py-2 rounded text-sm sm:text-base hover:bg-blue-600">Configurar
                    Agora</button>
                <a href="logout.php"
                    class="bg-red-500 text-white px-4 py-2 rounded text-sm sm:text-base hover:bg-red-600">Sair</a>
            </div>
        </div>

        <!-- Página do Formulário -->
        <div id="setupFormPage"
            class="bg-white rounded-lg shadow-lg p-4 sm:p-6 max-w-2xl mx-auto <?php echo !empty($error_message) ? '' : 'hidden'; ?>">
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

            <form method="POST" action="setup.php" class="space-y-4 sm:space-y-6" id="setupForm">
                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">

                <div class="space-y-4">
                    <label class="block text-sm sm:text-base font-medium">Escolha o tipo do medidor</label>
                    <select name="medidor" id="medidor" class="w-full p-2 border border-gray-300 rounded" required
                        oninvalid="this.setCustomValidity('Por favor, selecione o tipo do medidor.')"
                        oninput="this.setCustomValidity('')">
                        <option value="" disabled <?php echo !isset($tipo_medidor) ? 'selected' : ''; ?>>Selecione uma
                            opção</option>
                        <option value="4"
                            <?php echo (isset($tipo_medidor) && $tipo_medidor == '4') ? 'selected' : ''; ?>>4 posições
                        </option>
                        <option value="5"
                            <?php echo (isset($tipo_medidor) && $tipo_medidor == '5') ? 'selected' : ''; ?>>5 posições
                        </option>
                        <option value="6"
                            <?php echo (isset($tipo_medidor) && $tipo_medidor == '6') ? 'selected' : ''; ?>>6 posições
                        </option>
                    </select>
                </div>
                <div class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <h3 class="text-base sm:text-lg font-medium">Taxas de Iluminação Pública</h3>
                        <button type="button" id="autoFillButton"
                            class="bg-green-500 text-white px-3 py-1 sm:px-4 sm:py-2 rounded text-xs sm:text-sm hover:bg-green-600 w-full sm:w-auto">Preencher
                            Taxas Light Rio</button>
                    </div>
                    <div class="max-h-64 overflow-y-auto pr-2">
                        <?php foreach ($labels as $index => $label): ?>
                        <div class="flex items-center space-x-2 mb-1">
                            <label
                                class="block text-xs sm:text-sm font-medium w-2/3 sm:w-1/2"><?php echo $label; ?></label>
                            <div class="flex items-center w-1/3 sm:w-1/2">
                                <span class="text-xs sm:text-sm font-medium mr-1">R$</span>
                                <input type="number" step="0.01" name="preco[<?php echo $index; ?>]"
                                    value="<?php echo number_format($precos_padrao[$index], 2, '.', ''); ?>"
                                    class="w-full p-1 sm:p-2 border rounded text-xs sm:text-sm auto-fill-input" required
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
                        <input type="date" name="leitura_atual" id="leitura_atual" value=""
                            class="w-full p-2 border rounded text-sm" required
                            oninvalid="this.setCustomValidity('Por favor, selecione a data da última leitura.')"
                            oninput="this.setCustomValidity('')">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Fim da Leitura Inicial</label>
                        <input type="date" name="proxima_leitura" value="" class="w-full p-2 border rounded text-sm"
                            required
                            oninvalid="this.setCustomValidity('Por favor, selecione a data da próxima leitura.')"
                            oninput="this.setCustomValidity('')">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">kWh da Leitura Inicial</label>
                        <input type="number" name="kwh_leitura" id="kwh_leitura" value="0"
                            class="w-full p-2 border rounded text-sm" required min="0" pattern="\d+"
                            oninvalid="this.setCustomValidity('Por favor, insira um número inteiro não negativo (apenas dígitos).')"
                            oninput="this.setCustomValidity('')">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Preço do kWh (R$)</label>
                        <input type="number" step="0.00001" name="preco_kwh" value="0.00000"
                            class="w-full p-2 border rounded text-sm" required min="0"
                            oninvalid="this.setCustomValidity('Por favor, insira um preço de kWh maior que 0.')"
                            oninput="this.setCustomValidity('')">
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-2">
                    <button type="button" id="showWelcomePage"
                        class="bg-gray-500 text-white px-3 py-2 rounded text-sm hover:bg-gray-600">Cancelar</button>
                    <button type="submit"
                        class="bg-blue-500 text-white px-3 py-2 rounded text-sm hover:bg-blue-600">Salvar
                        Configuração</button>
                </div>
            </form>
        </div>

        <!-- Modal do Vídeo -->
        <div id="videoModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg p-4 max-w-2xl w-full relative">
                <button onclick="closeVideoModal()" class="absolute top-2 right-2 text-gray-600 hover:text-gray-800">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                <iframe id="videoIframe" class="w-full h-96" src="https://www.youtube.com/embed/EhwIGnvngMY?rel=0"
                    frameborder="0" allowfullscreen></iframe>
            </div>
        </div>
    </div>

    <script src="js/setup.js"
        onerror="console.error('Falha ao carregar js/setup.js. Verifique o caminho, permissões ou tipo MIME.');"
        onload="console.log('js/setup.js carregado com sucesso.');"></script>
</body>

</html>