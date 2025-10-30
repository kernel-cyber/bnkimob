<?php
require_once 'db_connection.php';

// Função para enviar notificações
function enviarNotificacao($mensagem, $userId, $tipo, $leilao_id = null) {
    global $conn;
    $sql = "INSERT INTO notifications (user_id, message, type, leilao_id, viewed) VALUES (?, ?, ?, ?, 0)";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("[ERROR] Erro na preparação da consulta INSERT INTO notifications: " . $conn->error);
        return false;
    }
    $stmt->bind_param("issi", $userId, $mensagem, $tipo, $leilao_id);
    if ($stmt->execute()) {
        $notificacao_id = $conn->insert_id;
        error_log("[DEBUG] Notificação inserida com ID: $notificacao_id, userId: $userId, tipo: $tipo, leilao_id: " . ($leilao_id ?? 'null'));
        $stmt->close();
        return true;
    } else {
        error_log("[ERROR] Erro ao inserir notificação para userId: $userId: " . $stmt->error);
        $stmt->close();
        return false;
    }
}
?>