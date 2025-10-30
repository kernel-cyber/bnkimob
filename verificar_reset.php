<?php
session_start();
require_once 'db_connection.php';

// Suprimir erros de saída direta para evitar quebra do JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');

try {
    // Verificar se o usuário está logado
    if (!isset($_SESSION['user_id'])) {
        error_log("[ERROR] Usuário não autenticado em verificar_reset.php");
        echo json_encode(['error' => 'Usuário não autenticado']);
        exit;
    }

    $user_id = intval($_SESSION['user_id']);
    error_log("[DEBUG] Verificando reset para user_id: $user_id");

    // Consultar o status de reset do jogo
    $sql = "SELECT reset_status FROM game_status WHERE id = 1 LIMIT 1";
    $result = $conn->query($sql);
    if ($result === false) {
        error_log("[ERROR] Erro ao consultar game_status: " . $conn->error);
        echo json_encode(['error' => 'Erro ao consultar status do jogo']);
        exit;
    }

    $row = $result->fetch_assoc();
    if ($row === null) {
        error_log("[DEBUG] Nenhum registro encontrado em game_status, retornando gameReset: 0");
        echo json_encode(['gameReset' => 0]);
    } else {
        $gameReset = intval($row['reset_status']);
        error_log("[DEBUG] Status de gameReset: $gameReset");
        echo json_encode(['gameReset' => $gameReset]);
    }
} catch (Exception $e) {
    error_log("[ERROR] Exceção em verificar_reset.php: " . $e->getMessage());
    echo json_encode(['error' => 'Erro interno no servidor']);
}

$conn->close();
exit;
?>