<?php
require_once 'db_connection.php';
require_once 'functions.php';
session_start();

ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método inválido');
    }

    $jogador_id = isset($_POST['jogador_id']) ? intval($_POST['jogador_id']) : 0;
    if ($jogador_id === 0 || !isset($_SESSION['user_id']) || $jogador_id !== intval($_SESSION['user_id'])) {
        throw new Exception('Usuário não autenticado ou ID inválido');
    }
    error_log("[DEBUG] Iniciando leilão para jogador_id: $jogador_id");

    $propriedade = trim($_POST['propriedade'] ?? '');
    $lance_minimo = intval($_POST['lance_minimo'] ?? 0);

    error_log("[DEBUG] Dados recebidos - propriedade: '$propriedade', lance_minimo: $lance_minimo, jogador_id: $jogador_id");

    if (empty($propriedade) || $lance_minimo < 10000 || $lance_minimo > 99999999) {
        throw new Exception('Dados inválidos');
    }

    if ($conn->connect_error) {
        throw new Exception('Erro de conexão com o banco: ' . $conn->connect_error);
    }

    $stmt = $conn->prepare("SELECT cor_conjunto FROM conjunto WHERE nome_propriedade = ? LIMIT 1");
    if (!$stmt) {
        throw new Exception('Erro ao preparar consulta de propriedade: ' . $conn->error);
    }
    $stmt->bind_param("s", $propriedade);
    if (!$stmt->execute()) {
        throw new Exception('Erro ao executar consulta de propriedade: ' . $stmt->error);
    }
    $resCor = $stmt->get_result();
    if (!$resCor->num_rows) {
        throw new Exception('Propriedade não encontrada');
    }
    $cor = $resCor->fetch_assoc()['cor_conjunto'];
    $stmt->close();

    // Corrigir contagem de jogadores ativos
    $result = $conn->query("SELECT COUNT(*) as total FROM jogando WHERE userId IN (SELECT id FROM users WHERE abandonou = 0)");
    if (!$result) {
        throw new Exception('Erro ao contar jogadores: ' . $conn->error);
    }
    $totalJogadoresAtivos = intval($result->fetch_assoc()['total']);
    error_log("[DEBUG] Total de jogadores ativos: $totalJogadoresAtivos");

    $stmt = $conn->prepare("INSERT INTO leiloes (item, cor, propriedade, lance_minimo, jogador_id, lance_atual, rodada_atual, status, jogador_vencedor) VALUES (?, ?, ?, ?, ?, 0.00, 1, 'ativo', '')");
    if (!$stmt) {
        throw new Exception('Erro ao preparar inserção de leilão: ' . $conn->error);
    }
    $stmt->bind_param("sssdi", $propriedade, $cor, $propriedade, $lance_minimo, $jogador_id);
    if (!$stmt->execute()) {
        throw new Exception('Erro ao inserir leilão: ' . $stmt->error);
    }
    $leilao_id = $conn->insert_id;
    $stmt->close();
    error_log("[DEBUG] Leilão criado com ID: $leilao_id");

    // Obter todos os jogadores ativos (incluindo o criador)
    $jogStmt = $conn->prepare("SELECT userId, nickname FROM jogando WHERE userId IN (SELECT id FROM users WHERE abandonou = 0)");
    if (!$jogStmt) {
        throw new Exception('Erro ao preparar consulta de jogadores: ' . $conn->error);
    }
    if (!$jogStmt->execute()) {
        throw new Exception('Erro ao executar consulta de jogadores: ' . $jogStmt->error);
    }
    $resJog = $jogStmt->get_result();

    $jogadores = [];
    while ($row = $resJog->fetch_assoc()) {
        $jogadores[] = $row;
    }
    $jogStmt->close();
    error_log("[DEBUG] Jogadores encontrados: " . json_encode($jogadores));

    // Inserir participantes (exceto o criador) - Comentado devido à tabela 'leilao_participantes' não existir
    /*
    $insertStmt = $conn->prepare("INSERT INTO leilao_participantes (leilao_id, jogador_id, confirmou) VALUES (?, ?, 0)");
    if (!$insertStmt) {
        throw new Exception('Erro ao preparar inserção de participantes: ' . $conn->error);
    }
    $countInserted = 0;
    foreach ($jogadores as $jogador) {
        if ($jogador['userId'] != $jogador_id) {
            $insertStmt->bind_param("ii", $leilao_id, $jogador['userId']);
            if ($insertStmt->execute()) {
                $countInserted++;
            } else {
                throw new Exception('Erro ao inserir participante ' . $jogador['userId'] . ': ' . $insertStmt->error);
            }
        }
    }
    $insertStmt->close();
    error_log("[DEBUG] Participantes inseridos: $countInserted");
    */
    $countInserted = 0; // Definir como 0 para manter consistência na resposta JSON

    // Obter o nickname do criador
    $nickStmt = $conn->prepare("SELECT nickname FROM users WHERE id = ?");
    if (!$nickStmt) {
        throw new Exception('Erro ao preparar consulta de nickname: ' . $conn->error);
    }
    $nickStmt->bind_param("i", $jogador_id);
    if (!$nickStmt->execute()) {
        throw new Exception('Erro ao executar consulta de nickname: ' . $nickStmt->error);
    }
    $nickResult = $nickStmt->get_result();
    if (!$nickResult->num_rows) {
        throw new Exception('Usuário não encontrado');
    }
    $nickname = $nickResult->fetch_assoc()['nickname'];
    $nickStmt->close();

    // Enviar notificações para TODOS os jogadores (incluindo o criador)
    $message = "$nickname iniciou um leilão da propriedade $propriedade com lance mínimo R$ " . number_format($lance_minimo, 0, ',', '.') . ".";
    $notifCount = 0;
    foreach ($jogadores as $jogador) {
        error_log("[DEBUG] Tentando enviar notificação para userId: {$jogador['userId']}, leilao_id: $leilao_id");
        if (enviarNotificacao($message, $jogador['userId'], 'leilao', $leilao_id)) {
            $notifCount++;
        } else {
            error_log("[ERROR] Falha ao enviar notificação para userId: {$jogador['userId']}");
        }
    }
    error_log("[DEBUG] Total de notificações de leilão inseridas: $notifCount");
    if ($notifCount !== count($jogadores)) {
        error_log("[ERROR] Nem todas as notificações foram enviadas. Enviadas: $notifCount, Esperadas: " . count($jogadores));
    }

    echo json_encode([
        'status' => 'sucesso',
        'mensagem' => 'Leilão iniciado com sucesso',
        'leilao_id' => $leilao_id,
        'participantes_inseridos' => $countInserted
    ]);
} catch (Exception $e) {
    error_log("[ERROR] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'erro', 'mensagem' => $e->getMessage()]);
}
exit;
?>