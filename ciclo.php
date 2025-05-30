<?php
// Definir variável para habilitar/desabilitar logs de depuração
$ENABLE_DEBUG_LOGS = false;

session_start();

// Verificar se o usuário está autenticado
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Por favor, faça login para acessar o sistema.";
    header('Location: index.php');
    exit;
}

require 'config.db.php';

// Obter user_id da sessão
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validar dados recebidos
        $leitura_id = isset($_POST['leitura_id']) ? intval($_POST['leitura_id']) : null;
        $leitura_atual = $_POST['leitura_atual'] ?? '';
        $proxima_leitura = $_POST['proxima_leitura'] ?? '';
        $kwh_leitura = isset($_POST['kwh_leitura']) ? intval($_POST['kwh_leitura']) : null;
        $preco_kwh = isset($_POST['preco_kwh']) ? floatval(str_replace(',', '.', $_POST['preco_kwh'])) : null;

        if (empty($leitura_atual) || empty($proxima_leitura) || $kwh_leitura === null || $preco_kwh === null) {
            throw new Exception("Todos os campos são obrigatórios.");
        }

        if ($kwh_leitura < 0) {
            throw new Exception("O kWh da leitura não pode ser negativo.");
        }

        if ($preco_kwh <= 0) {
            throw new Exception("O preço do kWh deve ser maior que zero.");
        }

        $leitura_atual_date = new DateTime($leitura_atual);
        $proxima_leitura_date = new DateTime($proxima_leitura);

        if ($proxima_leitura_date <= $leitura_atual_date) {
            throw new Exception("A data da próxima leitura deve ser posterior à data da última leitura.");
        }

        // Iniciar transação
        $pdo->beginTransaction();

        // Verificar unicidade das datas em leituras_ativas e historico_leituras
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) 
             FROM (
                 SELECT leitura_atual, proxima_leitura 
                 FROM leituras_ativas 
                 WHERE user_id = ? AND id != ?
                 UNION
                 SELECT leitura_atual, proxima_leitura 
                 FROM historico_leituras 
                 WHERE user_id = ?
             ) AS datas
             WHERE leitura_atual = ? OR proxima_leitura = ?"
        );
        $stmt->execute([$user_id, $leitura_id ?? 0, $user_id, $leitura_atual, $proxima_leitura]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("As datas de leitura já estão em uso.");
        }

        // Verificar unicidade do kWh
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) 
             FROM (
                 SELECT kwh_leitura 
                 FROM leituras_ativas 
                 WHERE user_id = ? AND id != ?
                 UNION
                 SELECT kwh_leitura 
                 FROM historico_leituras 
                 WHERE user_id = ?
             ) AS kwhs
             WHERE kwh_leitura = ?"
        );
        $stmt->execute([$user_id, $leitura_id ?? 0, $user_id, $kwh_leitura]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("O kWh da leitura já está em uso.");
        }

        if ($leitura_id) {
            // Edição de leitura existente
            $stmt = $pdo->prepare("SELECT id FROM leituras_ativas WHERE id = ? AND user_id = ?");
            $stmt->execute([$leitura_id, $user_id]);
            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                throw new Exception("Leitura não encontrada ou não pertence ao usuário.");
            }

            $stmt = $pdo->prepare(
                "UPDATE leituras_ativas 
                 SET leitura_atual = ?, proxima_leitura = ?, kwh_leitura = ?, preco_kwh = ?
                 WHERE id = ? AND user_id = ?"
            );
            $stmt->execute([
                $leitura_atual,
                $proxima_leitura,
                $kwh_leitura,
                $preco_kwh,
                $leitura_id,
                $user_id
            ]);

            $_SESSION['success_message'] = "Leitura atualizada com sucesso!";
        } else {
            // Nova leitura
            // Buscar último kWh registrado (de aferições ou leitura ativa)
            $stmt = $pdo->prepare(
                "SELECT kwh_atual 
                 FROM afericoes 
                 WHERE user_id = ? AND leitura_id = (
                     SELECT id FROM leituras_ativas WHERE user_id = ?
                 )
                 ORDER BY data_afericao DESC 
                 LIMIT 1"
            );
            $stmt->execute([$user_id, $user_id]);
            $ultima_afericao = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($ultima_afericao) {
                $ultimo_kwh = $ultima_afericao['kwh_atual'];
            } else {
                $stmt = $pdo->prepare("SELECT kwh_leitura FROM leituras_ativas WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $leitura_ativa = $stmt->fetch(PDO::FETCH_ASSOC);
                $ultimo_kwh = $leitura_ativa ? $leitura_ativa['kwh_leitura'] : 0;
            }

            if ($kwh_leitura < $ultimo_kwh) {
                throw new Exception("O kWh da leitura deve ser maior ou igual ao último kWh registrado ($ultimo_kwh).");
            }

            // Mover leitura ativa atual para histórico, se existir
            $stmt = $pdo->prepare("SELECT * FROM leituras_ativas WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $leitura_ativa = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($leitura_ativa) {
                $stmt = $pdo->prepare(
                    "INSERT INTO historico_leituras 
                     (user_id, leitura_atual, proxima_leitura, kwh_leitura, preco_kwh)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $user_id,
                    $leitura_ativa['leitura_atual'],
                    $leitura_ativa['proxima_leitura'],
                    $leitura_ativa['kwh_leitura'],
                    $leitura_ativa['preco_kwh']
                ]);

                // Deletar a leitura ativa atual
                $stmt = $pdo->prepare("DELETE FROM leituras_ativas WHERE id = ? AND user_id = ?");
                $stmt->execute([$leitura_ativa['id'], $user_id]);
            }

            // Inserir nova leitura ativa
            $stmt = $pdo->prepare(
                "INSERT INTO leituras_ativas 
                 (user_id, leitura_atual, proxima_leitura, kwh_leitura, preco_kwh)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $user_id,
                $leitura_atual,
                $proxima_leitura,
                $kwh_leitura,
                $preco_kwh
            ]);

            $_SESSION['success_message'] = "Nova leitura criada com sucesso!";
        }

        // Confirmar transação
        $pdo->commit();

        header('Location: sistema.php');
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error_message'] = "Erro ao processar leitura: " . $e->getMessage();
        if ($ENABLE_DEBUG_LOGS) {
            error_log("Erro em leitura.php: " . $e->getMessage());
        }
        header('Location: sistema.php');
        exit;
    }
} else {
    // Método não permitido
    $_SESSION['error_message'] = "Método de requisição inválido.";
    header('Location: sistema.php');
    exit;
}