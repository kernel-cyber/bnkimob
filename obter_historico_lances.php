<?php
require_once 'db_connection.php';

header('Content-Type: application/json');

$leilao_id = isset($_GET['leilao_id']) ? intval($_GET['leilao_id']) : 0;

if ($leilao_id === 0) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Leilão inválido']);
    exit;
}

try {
    $lances = [];
    $sql = "SELECT l.rodada, u.nickname, l.valor, l.created_at
            FROM lances l
            JOIN users u ON l.jogador_id = u.id
            WHERE l.leilao_id = ?
            ORDER BY l.rodada ASC, l.created_at ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $leilao_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $lances[] = $row;
    }
    $stmt->close();

    echo json_encode(['status' => 'sucesso', 'lances' => $lances]);
} catch (Exception $e) {
    error_log("[ERROR] Erro ao obter histórico de lances: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao obter histórico']);
}

$conn->close();
?>