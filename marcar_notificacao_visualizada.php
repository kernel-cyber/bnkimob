<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$notificacao_id = isset($_POST['notificacao_id']) ? intval($_POST['notificacao_id']) : 0;
$jogador_id = isset($_POST['jogador_id']) ? intval($_POST['jogador_id']) : 0;

if (!$userId || $userId !== $jogador_id || !$notificacao_id) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Parâmetros inválidos']);
    exit;
}

try {
    $sql = "UPDATE notifications SET viewed = 1 WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $notificacao_id, $userId);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $sql = "INSERT INTO notifications_viewed (notification_id, user_id) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $notificacao_id, $userId);
        $stmt->execute();
        echo json_encode(['status' => 'sucesso', 'mensagem' => 'Notificação marcada como visualizada']);
    } else {
        echo json_encode(['status' => 'erro', 'mensagem' => 'Notificação não encontrada ou já visualizada']);
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("[ERROR] Erro ao marcar notificação como visualizada: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao marcar notificação']);
}

$conn->close();
?>