<?php
// Definir variável para habilitar/desabilitar logs de depuração
$ENABLE_DEBUG_LOGS = false;

header('Content-Type: application/json');
session_start();

// Verificar se o usuário está autenticado
if (!isset($_SESSION['user_id'])) {
    $response = [
        'success' => false,
        'message' => 'Por favor, faça login para acessar o sistema.'
    ];
    echo json_encode($response);
    exit;
}

require 'config.db.php';

// Função para calcular o kWh considerando a virada do medidor
function calcularKwh($kwh_atual, $kwh_inicial, $posicoes, &$virada)
{
    // Define o valor máximo do medidor com base no número de posições
    $maximo = (int) str_repeat('9', $posicoes);

    // Inicializa a flag de virada como false
    $virada = false;

    // Verifica se houve virada do medidor
    if ($kwh_atual < $kwh_inicial) {
        $ini = $maximo - $kwh_inicial;
        // Houve virada: calcula o consumo até o máximo + o restante
        $kwh_total = ($ini + 1) + $kwh_atual;
        $virada = true;
    } else {
        // Sem virada: cálculo simples
        $kwh_total = $kwh_atual - $kwh_inicial;
    }

    return $kwh_total;
}

// Obter user_id da sessão
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Inicializa a resposta padrão
    $response = [
        'success' => false,
        'message' => 'Ação inválida'
    ];

    try {
        // Filtra os inputs
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        $leitura_id = isset($_POST['leitura_id']) ? (int)$_POST['leitura_id'] : 0;

        // Verifica se é ação de excluir e se o ID é válido
        if ($action === 'excluir' && $leitura_id > 0) {
            try {
                // Obter a data da aferição a ser excluída
                $stmt = $pdo->prepare("SELECT data_afericao FROM afericoes WHERE id = ? AND user_id = ?");
                $stmt->execute([$leitura_id, $user_id]);
                $afericao = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$afericao) {
                    $response = [
                        'success' => false,
                        'message' => 'Aferição não encontrada ou não pertence ao usuário.'
                    ];
                    echo json_encode($response);
                    exit;
                }

                $data_afericao = $afericao['data_afericao'];

                // Iniciar transação para garantir consistência
                $pdo->beginTransaction();

                if (isset($_POST['delete_subsequent']) && $_POST['delete_subsequent'] === 'true') {
                    // Excluir aferições posteriores e a atual
                    $stmt = $pdo->prepare("DELETE FROM afericoes WHERE user_id = ? AND data_afericao >= ?");
                    $stmt->execute([$user_id, $data_afericao]);
                } else {
                    // Excluir apenas a aferição atual
                    $stmt = $pdo->prepare("DELETE FROM afericoes WHERE id = ? AND user_id = ?");
                    $stmt->execute([$leitura_id, $user_id]);
                }

                // Verifica se alguma linha foi afetada
                if ($stmt->rowCount() > 0) {
                    $pdo->commit();
                    $response = [
                        'success' => true,
                        'message' => 'Aferição' . (isset($_POST['delete_subsequent']) && $_POST['delete_subsequent'] === 'true' ? ' e posteriores' : '') . ' removida(s) com sucesso!'
                    ];
                } else {
                    $pdo->rollBack();
                    $response = [
                        'success' => false,
                        'message' => 'Nenhuma aferição encontrada para exclusão.'
                    ];
                }
            } catch (PDOException $e) {
                $pdo->rollBack();
                $response = [
                    'success' => false,
                    'message' => 'Erro ao excluir aferição: ' . $e->getMessage()
                ];
                if ($ENABLE_DEBUG_LOGS) {
                    error_log("Erro ao excluir aferição em afericao.php: " . $e->getMessage());
                }
            }
        } else {
            $data_afericao = $_POST['data_afericao'] ?? '';
            $kwh_atual = isset($_POST['kwh_atual']) ? (int)$_POST['kwh_atual'] : null;

            if (empty($leitura_id) || empty($data_afericao) || $kwh_atual === null) {
                throw new Exception("Todos os campos são obrigatórios.");
            }

            if ($kwh_atual < 0) {
                throw new Exception("O kWh atual não pode ser negativo.");
            }

            // Buscar a leitura ativa
            $stmt = $pdo->prepare("SELECT id, leitura_atual, proxima_leitura, kwh_leitura, preco_kwh 
                                 FROM leituras_ativas 
                                 WHERE id = ? AND user_id = ?");
            $stmt->execute([$leitura_id, $user_id]);
            $leitura = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$leitura) {
                throw new Exception("Leitura não encontrada ou não pertence ao usuário.");
            }

            // Validar data da aferição
            $data_afericao_date = new DateTime($data_afericao);
            $leitura_atual_date = new DateTime($leitura['leitura_atual']);
            $proxima_leitura_date = new DateTime($leitura['proxima_leitura']);

            if ($data_afericao_date < $leitura_atual_date || $data_afericao_date > $proxima_leitura_date) {
                throw new Exception("A data da aferição deve estar entre " .
                    $leitura_atual_date->format('d/m/Y') .
                    " e " .
                    $proxima_leitura_date->format('d/m/Y') . ".");
            }

            // Verificar se já existe aferição na mesma data
            $stmt = $pdo->prepare("SELECT COUNT(*) 
                                 FROM afericoes 
                                 WHERE user_id = ? AND data_afericao = ?");
            $stmt->execute([$user_id, $data_afericao]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Já existe uma aferição registrada para esta data.");
            }

            // Buscar última aferição ou usar kWh da leitura
            $stmt = $pdo->prepare("SELECT kwh_atual 
                                 FROM afericoes 
                                 WHERE user_id = ? AND leitura_id = ? 
                                 ORDER BY data_afericao DESC 
                                 LIMIT 1");
            $stmt->execute([$user_id, $leitura_id]);
            $ultima_afericao = $stmt->fetch(PDO::FETCH_ASSOC);
            $ultimo_kwh = $ultima_afericao ? $ultima_afericao['kwh_atual'] : $leitura['kwh_leitura'];

            $virada = false;
            $virada_dia = false;

            // Obter tipo de medidor do usuário
            $stmt = $pdo->prepare("SELECT tipo_medidor 
                                 FROM usuarios 
                                 WHERE id = ? 
                                 LIMIT 1");
            $stmt->execute([$user_id]);
            $userSearch = $stmt->fetch(PDO::FETCH_ASSOC);
            $posicoes = $userSearch ? (int)$userSearch['tipo_medidor'] : 4;

            // Calcular kWh consumido
            $kwh_dia = calcularKwh($kwh_atual, $ultimo_kwh, $posicoes, $virada_dia);
            $kwh_total = calcularKwh($kwh_atual, $leitura['kwh_leitura'], $posicoes, $virada);

            // Buscar taxas de iluminação pública
            $stmt = $pdo->prepare("SELECT configuracao 
                                 FROM taxa_iluminacao_publica 
                                 WHERE user_id = ? 
                                 LIMIT 1");
            $stmt->execute([$user_id]);
            $taxa_data = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$taxa_data) {
                throw new Exception("Taxas de iluminação pública não configuradas.");
            }

            $taxas = json_decode($taxa_data['configuracao'], true);
            $taxa_iluminacao = 0;
            $faixa_consumo = 'Não definida';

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

            foreach ($taxas as $index => $taxa) {
                if ($kwh_total >= $taxa['kwh_min'] && $kwh_total <= $taxa['kwh_max']) {
                    $taxa_iluminacao = $taxa['preco'];
                    $faixa_consumo = $labels[$index];
                    break;
                }
            }

            // Calcular total em reais
            $custo_kwh = $kwh_total * $leitura['preco_kwh'];
            $total_reais = $custo_kwh + $taxa_iluminacao;

            // Inserir aferição
            $stmt = $pdo->prepare("INSERT INTO afericoes 
                                 (user_id, leitura_id, data_afericao, kwh_atual, kwh_dia, total_reais, faixa_consumo, virada) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id,
                $leitura_id,
                $data_afericao,
                $kwh_atual,
                $kwh_dia,
                $total_reais,
                $faixa_consumo,
                $virada_dia ? 1 : 0
            ]);

            $response = [
                'success' => true,
                'message' => 'Aferição adicionada com sucesso!'
            ];
        }
    } catch (Exception $e) {
        $response = [
            'success' => false,
            'message' => 'Erro ao adicionar aferição: ' . $e->getMessage()
        ];
        if ($ENABLE_DEBUG_LOGS) {
            error_log("Erro em afericao.php: " . $e->getMessage());
        }
    }
} else {
    $response = [
        'success' => false,
        'message' => 'Método de requisição inválido.'
    ];
}

echo json_encode($response);
?>