<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

$leilao_id = isset($_GET['leilao_id']) ? intval($_GET['leilao_id']) : 0;

if (!$leilao_id) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Leilão inválido']);
    exit;
}

try {
    $sql = "SELECT total_confirmados, status, rodada_atual FROM leiloes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $leilao_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        echo json_encode(['status' => 'erro', 'mensagem' => 'Leilão não encontrado']);
        exit;
    }
    $leilao = $result->fetch_assoc();
    $stmt->close();

    echo json_encode([
        'status' => 'sucesso',
        'total_confirmados' => $leilao['total_confirmados'],
        'status_leilao' => $leilao['status'],
        'rodada_atual' => $leilao['rodada_atual']
    ]);
} catch (Exception $e) {
    error_log("[ERROR] Erro ao verificar leilão: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao verificar leilão']);
}

$conn->close();
?>