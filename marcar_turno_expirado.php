<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$leilao_id = isset($_POST['leilao_id']) ? intval($_POST['leilao_id']) : 0;
$jogador_id = isset($_POST['jogador_id']) ? intval($_POST['jogador_id']) : 0;
$rodada = isset($_POST['rodada']) ? intval($_POST['rodada']) : 0;

if (!$userId || $userId !== $jogador_id || !$leilao_id || !$rodada) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Parâmetros inválidos']);
    exit;
}

try {
    $conn->begin_transaction();

    // Verificar se o turno ainda está ativo
    $sql = "SELECT ativo FROM lance_turnos WHERE leilao_id = ? AND jogador_id = ? AND rodada = ? AND deu_lance = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $leilao_id, $userId, $rodada);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result->num_rows || !$result->fetch_assoc()['ativo']) {
        $stmt->close();
        $conn->rollback();
        echo json_encode(['status' => 'erro', 'mensagem' => 'Turno já processado']);
        exit;
    }
    $stmt->close();

    // Marcar turno como expirado
    $sql = "UPDATE lance_turnos SET expirou = 1, ativo = 0
            WHERE leilao_id = ? AND jogador_id = ? AND rodada = ? AND deu_lance = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $leilao_id, $userId, $rodada);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $conn->commit();
        echo json_encode(['status' => 'sucesso', 'mensagem' => 'Turno marcado como expirado']);
    } else {
        $conn->rollback();
        echo json_encode(['status' => 'erro', 'mensagem' => 'Turno não encontrado ou já processado']);
    }
    $stmt->close();
} catch (Exception $e) {
    $conn->rollback();
    error_log("[ERROR] Erro ao marcar turno como expirado: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao marcar turno']);
}

$conn->close();
?>