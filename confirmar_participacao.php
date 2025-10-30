<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$leilao_id = isset($_POST['leilao_id']) ? intval($_POST['leilao_id']) : 0;
$jogador_id = isset($_POST['jogador_id']) ? intval($_POST['jogador_id']) : 0;
$confirmou = isset($_POST['confirmou']) ? intval($_POST['confirmou']) : 0;

if (!$userId || $userId !== $jogador_id || !$leilao_id) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Parâmetros inválidos']);
    exit;
}

try {
    $conn->begin_transaction();

    // Verificar se o leilão existe e está ativo
    $sql = "SELECT status FROM leiloes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $leilao_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result->num_rows) {
        $stmt->close();
        $conn->rollback();
        echo json_encode(['status' => 'erro', 'mensagem' => 'Leilão não encontrado']);
        exit;
    }
    $leilao = $result->fetch_assoc();
    $stmt->close();

    if ($leilao['status'] !== 'ativo') {
        $conn->rollback();
        echo json_encode(['status' => 'erro', 'mensagem' => 'Leilão não está ativo']);
        exit;
    }

    // Verificar se o jogador já confirmou
    $sql = "SELECT confirmou FROM leilao_participantes WHERE leilao_id = ? AND jogador_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $leilao_id, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result->num_rows) {
        $stmt->close();
        $conn->rollback();
        echo json_encode(['status' => 'erro', 'mensagem' => 'Jogador não é participante deste leilão']);
        exit;
    }
    $participante = $result->fetch_assoc();
    $stmt->close();

    if ($participante['confirmou'] == 1) {
        $conn->rollback();
        echo json_encode(['status' => 'erro', 'mensagem' => 'Jogador já confirmou participação']);
        exit;
    }

    // Atualizar confirmação na tabela leilao_participantes
    $sql = "UPDATE leilao_participantes SET confirmou = ? WHERE leilao_id = ? AND jogador_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $confirmou, $leilao_id, $userId);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        $stmt->close();
        $conn->rollback();
        echo json_encode(['status' => 'erro', 'mensagem' => 'Falha ao atualizar confirmação do participante']);
        exit;
    }
    $stmt->close();

    // Incrementar total_confirmados
    $sql = "UPDATE leiloes SET total_confirmados = total_confirmados + 1 WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $leilao_id);
    $stmt->execute();
    $stmt->close();

    // Obter total_confirmados atualizado
    $sql = "SELECT total_confirmados FROM leiloes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $leilao_id);
    $stmt->execute();
    $total_confirmados = $stmt->get_result()->fetch_assoc()['total_confirmados'];
    $stmt->close();

    // Verificar se o jogador já tem um turno registrado na rodada 1
    $sql = "SELECT id FROM lance_turnos WHERE leilao_id = ? AND jogador_id = ? AND rodada = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $leilao_id, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $turno_existe = $result->num_rows > 0;
    $stmt->close();

    if (!$turno_existe) {
        // Inserir turno na tabela lance_turnos para a rodada 1
        $ativo = 0;
        $sql = "INSERT INTO lance_turnos (leilao_id, jogador_id, rodada, inicio_turno, expirou, deu_lance, ativo)
                VALUES (?, ?, 1, NOW(), 0, 0, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $leilao_id, $userId, $ativo);
        $stmt->execute();
        $stmt->close();
    }

    // Ativar o primeiro jogador quando total_confirmados atinge 2
    if ($total_confirmados == 2) {
        $sql = "UPDATE lance_turnos SET ativo = 1, inicio_turno = NOW()
                WHERE leilao_id = ? AND rodada = 1 AND jogador_id = (
                    SELECT jogador_id FROM leilao_participantes
                    WHERE leilao_id = ? AND confirmou = 1
                    ORDER BY id ASC LIMIT 1
                )";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $leilao_id, $leilao_id);
        $stmt->execute();
        $stmt->close();
    }

    $conn->commit();
    echo json_encode(['status' => 'sucesso', 'mensagem' => 'Participação confirmada']);
} catch (Exception $e) {
    $conn->rollback();
    error_log("[ERROR] Erro ao confirmar participação para leilao_id=$leilao_id, jogador_id=$userId: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao confirmar participação. Tente novamente.']);
}

$conn->close();
?>