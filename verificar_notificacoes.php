<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
if (!$userId) {
    echo json_encode(['status' => 'error', 'mensagem' => 'Usuário não autenticado']);
    exit;
}

try {
    $sql = "SELECT n.id AS notificacao_id, n.message AS mensagem, n.type AS tipo, n.leilao_id
            FROM notifications n
            LEFT JOIN notifications_viewed nv ON n.id = nv.notification_id AND nv.user_id = ?
            WHERE n.user_id = ? AND n.viewed = 0 AND nv.notification_id IS NULL
            ORDER BY n.created_at ASC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Erro ao preparar consulta: ' . $conn->error);
    }
    $stmt->bind_param("ii", $userId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $notificacoes = [];
    while ($row = $result->fetch_assoc()) {
        $notificacoes[] = [
            'notificacao_id' => $row['notificacao_id'],
            'mensagem' => $row['mensagem'],
            'tipo' => $row['tipo'],
            'leilao_id' => $row['leilao_id']
        ];
    }
    $stmt->close();

    echo json_encode([
        'status' => !empty($notificacoes) ? 'existe' : 'nenhuma',
        'notificacoes' => $notificacoes
    ]);
} catch (Exception $e) {
    error_log("[ERROR] Erro ao verificar notificações: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'mensagem' => 'Erro ao verificar notificações']);
}

$conn->close();
?>