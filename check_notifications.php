<?php
session_start();
include 'db_connection.php';

$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
if (!$userId) {
    echo json_encode(['status' => 'error', 'mensagem' => 'Usuário não autenticado']);
    exit;
}

// Consultar saldo atual
$sql = "SELECT balance FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$balance = $result->fetch_assoc()['balance'] ?? 0;
$stmt->close();

// Consultar notificações não visualizadas
$sql = "SELECT n.id AS notificacao_id, n.message AS mensagem, n.type AS tipo, n.leilao_id
        FROM notifications n
        LEFT JOIN notifications_viewed nv ON n.id = nv.notification_id AND nv.user_id = ?
        WHERE nv.notification_id IS NULL AND (n.user_id = ? OR n.user_id IS NULL)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $userId, $userId);
$stmt->execute();
$result = $stmt->get_result();

$notificacoes = [];
while ($row = $result->fetch_assoc()) {
    $notificacoes[] = [
        'notificacao_id' => $row['notificacao_id'],
        'message' => $row['mensagem'],
        'type' => $row['tipo'],
        'leilao_id' => $row['leilao_id']
    ];
}

$conn->close();

echo json_encode([
    'notifications' => $notificacoes,
    'balance' => number_format($balance, 0, ',', '.')
]);
?>