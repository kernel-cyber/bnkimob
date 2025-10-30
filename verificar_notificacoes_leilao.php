<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    error_log("[ERROR] Usuário não autenticado em verificar_notificacoes_leilao.php");
    echo json_encode(['status' => 'erro', 'mensagem' => 'Usuário não autenticado']);
    exit;
}

$jogador_id = intval($_SESSION['user_id']);
error_log("[DEBUG] Verificando notificações de leilão para jogador_id: $jogador_id");

// Verificar se o jogador está na tabela jogando
$stmt_check = $conn->prepare("SELECT 1 FROM jogando WHERE userId = ?");
$stmt_check->bind_param("i", $jogador_id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();
if ($result_check->num_rows === 0) {
    error_log("[ERROR] Jogador $jogador_id não está na tabela jogando");
    echo json_encode(['status' => 'erro', 'mensagem' => 'Jogador não está em uma partida']);
    exit;
}
$stmt_check->close();

// Contar notificações disponíveis
$stmt_count = $conn->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND type = 'leilao' AND viewed = 0");
$stmt_count->bind_param("i", $jogador_id);
$stmt_count->execute();
$result_count = $stmt_count->get_result();
$total_notificacoes = $result_count->fetch_assoc()['total'];
error_log("[DEBUG] Total de notificações de leilão não visualizadas para jogador_id: $jogador_id: $total_notificacoes");
$stmt_count->close();

// Buscar todas as notificações não visualizadas
$stmt = $conn->prepare("SELECT n.message, n.leilao_id, n.id FROM notifications n WHERE n.user_id = ? AND n.type = 'leilao' AND n.viewed = 0 ORDER BY n.created_at DESC");
if (!$stmt) {
    error_log("[ERROR] Erro ao preparar consulta de notificações de leilão: " . $conn->error);
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao preparar consulta']);
    exit;
}
$stmt->bind_param("i", $jogador_id);
if (!$stmt->execute()) {
    error_log("[ERROR] Erro ao executar consulta de notificações de leilão: " . $stmt->error);
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao buscar notificações']);
    exit;
}
$result = $stmt->get_result();

$notificacoes = [];
while ($row = $result->fetch_assoc()) {
    error_log("[DEBUG] Notificação de leilão encontrada para jogador_id: $jogador_id, leilao_id: {$row['leilao_id']}, mensagem: {$row['message']}");
    $notificacoes[] = [
        'mensagem' => $row['message'],
        'leilao_id' => $row['leilao_id'],
        'notificacao_id' => $row['id']
    ];
}
$stmt->close();

if (!empty($notificacoes)) {
    echo json_encode([
        'status' => 'existe',
        'notificacoes' => $notificacoes
    ]);
} else {
    error_log("[DEBUG] Nenhuma notificação de leilão encontrada para jogador_id: $jogador_id");
    echo json_encode(['status' => 'nenhum']);
}
exit;
?>