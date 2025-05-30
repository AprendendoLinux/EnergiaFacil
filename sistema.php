<?php
// Definir variável para habilitar/desabilitar logs de depuração
$ENABLE_DEBUG_LOGS = false;

// Definir tempo de vida do cookie de sessão (30 dias)
$session_lifetime = 30 * 24 * 60 * 60;
session_set_cookie_params([
    'lifetime' => $session_lifetime,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();
require 'config.db.php';


// Verificar se o usuário está autenticado
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Por favor, faça login para acessar o sistema.";
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user["ativo"]) {
    header('Location: pagamento_cartao.php');
    exit;
}

require 'config.db.php';
function calcularKwh($kwh_atual, $kwh_inicial, $posicoes, $viradas = 0)
{
    // Define o valor máximo do medidor com base no número de posições
    $maximo = (int) str_repeat('9', $posicoes);

    // Calcula o consumo básico
    if ($kwh_atual < $kwh_inicial) {
        // Houve pelo menos uma virada no período
        $kwh_total = ($maximo - $kwh_inicial + 1) + $kwh_atual;
    } else {
        // Sem virada no período
        $kwh_total = $kwh_atual - $kwh_inicial;
    }

    // Adiciona o consumo das viradas completas
    $kwh_total += $viradas * $maximo;

    return $kwh_total;
}
// Obter user_id da sessão
$user_id = $_SESSION['user_id'];
// Verificar se o usuário é administrador
try {
    $stmt = $pdo->prepare("SELECT admin,tipo_medidor FROM usuarios WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $is_admin = $user && $user['admin'] == 1;
    $tipo_medidor = $user ? $user['tipo_medidor'] : '';
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Erro ao verificar status de administrador: " . $e->getMessage();
    $is_admin = false;
}

// Verificar se o usuário tem leitura e taxas de iluminação pública
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM leituras_ativas WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $has_leitura = $stmt->fetchColumn() > 0;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM taxa_iluminacao_publica WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $has_taxas = $stmt->fetchColumn() > 0;

    // Se não tiver ambos, redirecionar para setup.php
    if (!$has_leitura || !$has_taxas) {
        header('Location: setup.php');
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Erro ao verificar configuração inicial: " . $e->getMessage();
    header('Location: setup.php');
    exit;
}

// Inicializar variáveis para evitar erros
$leitura = [];
$afericoes = [];
$taxas = [];
$error_message = '';
$success_message = '';
$ultimo_kwh = null;
$valor_conta = 0;
$media_consumo_diario = 0;
$kwh_consumido_ultima_afericao = 0;
$kwh_total = 0;
$taxa_iluminacao = 'N/A';
$ultima_afericao_data = 'N/A';

try {
    // Buscar última leitura ativa do usuário
    $stmt = $pdo->prepare("SELECT * FROM leituras_ativas WHERE user_id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $leitura = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    if (empty($leitura)) {
        $error_message = "Nenhuma leitura encontrada. Por favor, cadastre uma leitura para começar.";
    } else {
        $leitura_id = $leitura['id'];

        // Buscar aferições do usuário para a última leitura, ordenando por data decrescente
        $stmt = $pdo->prepare("SELECT * FROM afericoes WHERE leitura_id = ? AND user_id = ? ORDER BY data_afericao DESC");
        $stmt->execute([$leitura_id, $user_id]);
        $afericoes = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $stmt = $pdo->prepare("SELECT SUM(kwh_dia) as kwh_soma FROM afericoes WHERE leitura_id = ? AND user_id = ?");
        $stmt->execute([$leitura_id, $user_id]);
        $dado = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if (!empty($afericoes)) {
            $ultima_afericao_data = date('d/m/Y', strtotime($afericoes[0]['data_afericao']));
        }

        if (!empty($afericoes)) {
            $ultimo_kwh = $afericoes[0]['kwh_atual'];
        } else {
            $ultimo_kwh = $leitura['kwh_leitura'];
        }

        if (!empty($afericoes)) {
            $kwh_total = $dado[0]['kwh_soma'];
        } else {
            $kwh_total = 0;
        }

        // Buscar taxas de iluminação pública do usuário
        $stmt = $pdo->prepare("SELECT configuracao FROM taxa_iluminacao_publica WHERE user_id = ? LIMIT 1");
        $stmt->execute([$user_id]);
        $taxa_data = $stmt->fetch(PDO::FETCH_ASSOC);
        $taxas = $taxa_data ? json_decode($taxa_data['configuracao'], true) : [];

        $taxa = 0;
        if (!empty($afericoes) && !empty($taxas) && $kwh_total > 0) {
            foreach ($taxas as $taxa_item) {
                if ($kwh_total >= $taxa_item['kwh_min'] && $kwh_total <= $taxa_item['kwh_max']) {
                    $taxa = $taxa_item['preco'];
                    break;
                }
            }
            $taxa_iluminacao = $taxa !== false ? "R$ " . number_format($taxa, 2, ',', '.') : 'N/A';
        }

        if (!empty($afericoes)) {
            $kwh_consumido = $dado[0]['kwh_soma'];
            $custo_kwh = $kwh_consumido * $leitura['preco_kwh'];
            $valor_conta = $custo_kwh + ($taxa !== false ? $taxa : 0);
            $valor_conta = "R$ " . number_format($valor_conta, 2, ',', '.');
        } else {
            $valor_conta = "R$ 0,00";
        }

        // Calcular Média Consumo Diário (kWh)
        if (!empty($afericoes) && $leitura['leitura_atual'] && $leitura['proxima_leitura']) {
            $data_leitura_atual = new DateTime($leitura['leitura_atual']);
            $data_proxima_leitura = new DateTime($leitura['proxima_leitura']);
            $dias_decorridos = max(1, $data_leitura_atual->diff($data_proxima_leitura)->days);
            $total_kwh_consumido = $dado[0]['kwh_soma'];
            $media_consumo_diario = number_format($total_kwh_consumido / $dias_decorridos, 2, ',', '.');
        } else {
            $media_consumo_diario = '0,00';
        }

        // Calcular kWh Consumido (Última Aferição)
        if (count($afericoes) >= 2) {
            $kwh_consumido_ultima_afericao = calcularKwh($afericoes[0]['kwh_atual'], $afericoes[1]['kwh_atual'], $tipo_medidor);
            $kwh_consumido_ultima_afericao = (int)$kwh_consumido_ultima_afericao; // Garantir valor inteiro
        } else if (count($afericoes) == 1) {
            $kwh_consumido_ultima_afericao = calcularKwh($afericoes[0]['kwh_atual'], $leitura['kwh_leitura'], $tipo_medidor);
            $kwh_consumido_ultima_afericao = (int)$kwh_consumido_ultima_afericao; // Garantir valor inteiro
        } else {
            $kwh_consumido_ultima_afericao = 0;
        }
    }

    // Buscar todos os usuários para o modal de edição (apenas para administradores)
    $usuarios = [];
    if ($is_admin) {
        $stmt = $pdo->prepare("SELECT id, name, mail FROM usuarios ORDER BY mail");
        $stmt->execute();
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    $data_atual = date('Y-m-d');

    if (isset($_SESSION['error_message'])) {
        $error_message = $_SESSION['error_message'];
        unset($_SESSION['error_message']);
    }
    if (isset($_SESSION['success_message'])) {
        $success_message = $_SESSION['success_message'];
        unset($_SESSION['success_message']);
    }
} catch (PDOException $e) {
    $error_message = "Erro ao conectar ao banco de dados: " . $e->getMessage();
}

// Definir labels para as 33 faixas de taxas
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

// Incluir o frontend
include 'sistema-frontend.php';