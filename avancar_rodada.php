<?php
session_start();
require_once 'db_connection.php';
require_once 'functions.php';

header('Content-Type: application/json');

$leilao_id = isset($_POST['leilao_id']) ? intval($_POST['leilao_id']) : 0;
$rodada_atual = isset($_POST['rodada_atual']) ? intval($_POST['rodada_atual']) : 0;

if ($leilao_id === 0 || $rodada_atual === 0) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Parâmetros inválidos']);
    exit;
}

try {
    $conn->begin_transaction();

    // Verificar status do leilão
    $sql = "SELECT propriedade, total_confirmados, status FROM leiloes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $leilao_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result->num_rows) {
        throw new Exception('Leilão não encontrado');
    }
    $leilao = $result->fetch_assoc();
    $stmt->close();

    if ($leilao['status'] !== 'ativo') {
        throw new Exception('Leilão não está ativo');
    }

    // Verificar se todos os jogadores confirmados deram lance ou expiraram na rodada atual
    $sql = "SELECT COUNT(*) as pendentes
            FROM lance_turnos
            WHERE leilao_id = ? AND rodada = ? AND deu_lance = 0 AND expirou = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $leilao_id, $rodada_atual);
    $stmt->execute();
    $result = $stmt->get_result();
    $pendentes = $result->fetch_assoc()['pendentes'];
    $stmt->close();

    if ($pendentes > 0) {
        // Ainda há jogadores com turnos pendentes
        echo json_encode(['status' => 'sucesso', 'finalizado' => false, 'mensagem' => 'Aguardando outros jogadores']);
        $conn->commit();
        exit;
    }

    $nova_rodada = $rodada_atual + 1;

    if ($nova_rodada > 3) {
        // Finalizar leilão após 3 rodadas
        $vencedor_id = null;
        $vencedor_nickname = '';
        $valor_vencedor = 0;

        // Selecionar o maior lance da última rodada, desempatando pelo mais antigo
        $sql = "SELECT l.jogador_id, l.valor, u.nickname
                FROM lances l
                JOIN users u ON l.jogador_id = u.id
                WHERE l.leilao_id = ? AND l.rodada = ?
                ORDER BY l.valor DESC, l.id ASC
                LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $leilao_id, $rodada_atual);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $vencedor_id = $row['jogador_id'];
            $vencedor_nickname = $row['nickname'];
            $valor_vencedor = $row['valor'];
        }
        $stmt->close();

        // Atualizar leilão como finalizado
        $sql = "UPDATE leiloes SET status = 'finalizado', jogador_vencedor = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $vencedor_nickname, $leilao_id);
        $stmt->execute();
        $stmt->close();

        // Notificar jogadores sobre o resultado
        $message = $vencedor_id ? "$vencedor_nickname venceu o leilão de {$leilao['propriedade']} por R$ " . number_format($valor_vencedor, 0, ',', '.') . "!" : "Leilão de {$leilao['propriedade']} finalizado sem vencedor.";
        $sql = "SELECT userId FROM jogando";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            enviarNotificacao($message, $row['userId'], 'leilao', $leilao_id);
        }

        $conn->commit();
        echo json_encode(['status' => 'sucesso', 'finalizado' => true, 'mensagem' => 'Leilão finalizado']);
    } else {
        // Avançar para a próxima rodada
        $sql = "UPDATE leiloes SET rodada_atual = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $nova_rodada, $leilao_id);
        $stmt->execute();
        $stmt->close();

        // Inserir novos turnos para a próxima rodada
        $sql = "INSERT INTO lance_turnos (leilao_id, jogador_id, rodada, inicio_turno, expirou, deu_lance)
                SELECT leilao_id, jogador_id, ?, NOW(), 0, 0
                FROM leilao_participantes
                WHERE leilao_id = ? AND confirmou = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $nova_rodada, $leilao_id);
        $stmt->execute();
        $stmt->close();

        // Notificar jogadores sobre nova rodada
        $message = "Leilão de {$leilao['propriedade']} avançou para a rodada $nova_rodada.";
        $sql = "SELECT userId FROM jogando";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            enviarNotificacao($message, $row['userId'], 'leilao', $leilao_id);
        }

        $conn->commit();
        echo json_encode(['status' => 'sucesso', 'finalizado' => false, 'nova_rodada' => $nova_rodada]);
    }
} catch (Exception $e) {
    $conn->rollback();
    error_log("[ERROR] Erro ao avançar rodada: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => $e->getMessage()]);
}

$conn->close();
?>