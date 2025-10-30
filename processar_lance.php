<?php
session_start();
require_once 'db_connection.php';
require_once 'functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Usuário não autenticado']);
    exit;
}
$userId = intval($_SESSION['user_id']);

$leilao_id = isset($_POST['leilao_id']) ? intval($_POST['leilao_id']) : 0;
$rodada = isset($_POST['rodada']) ? intval($_POST['rodada']) : 0;
$valor = isset($_POST['valor']) ? intval(str_replace(['R$', '.', ','], ['', '', ''], $_POST['valor'])) : 0;

if ($leilao_id === 0 || $rodada === 0 || $valor <= 0) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Dados inválidos']);
    exit;
}

try {
    $conn->begin_transaction();

    // Verificar status do leilão
    $sql = "SELECT lance_minimo, lance_atual, total_confirmados, status, propriedade FROM leiloes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $leilao_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        throw new Exception('Leilão não encontrado');
    }
    $leilao = $result->fetch_assoc();
    $stmt->close();

    if ($leilao['status'] !== 'ativo') {
        throw new Exception('Leilão não está ativo');
    }
    if ($leilao['total_confirmados'] < 2) {
        throw new Exception('Aguardando pelo menos 2 jogadores confirmarem participação');
    }
    if ($valor <= $leilao['lance_atual'] || $valor < $leilao['lance_minimo']) {
        throw new Exception('O lance deve ser maior que o lance atual e o lance mínimo');
    }

    // Verificar turno do jogador
    $sql = "SELECT expirou, deu_lance, ativo FROM lance_turnos WHERE leilao_id = ? AND jogador_id = ? AND rodada = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $leilao_id, $userId, $rodada);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result->num_rows) {
        throw new Exception('Turno não encontrado');
    }
    $turno = $result->fetch_assoc();
    $stmt->close();

    if ($turno['expirou']) {
        throw new Exception('Seu tempo para dar lance expirou');
    }
    if ($turno['deu_lance']) {
        throw new Exception('Você já deu um lance nesta rodada');
    }
    if (!$turno['ativo']) {
        throw new Exception('Não é seu turno');
    }

    // Verificar saldo do jogador
    $sql = "SELECT balance FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $saldo = $result->fetch_assoc()['balance'];
    $stmt->close();

    if ($saldo < $valor) {
        throw new Exception('Saldo insuficiente para o lance');
    }

    // Atualizar lance atual e jogador no leilão
    $sql = "UPDATE leiloes SET lance_atual = ?, jogador_lance_id = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("dii", $valor, $userId, $leilao_id);
    $stmt->execute();
    $stmt->close();

    // Registrar o lance
    $sql = "INSERT INTO lances (leilao_id, jogador_id, valor, rodada) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iidi", $leilao_id, $userId, $valor, $rodada);
    $stmt->execute();
    $stmt->close();

    // Marcar turno como concluído
    $sql = "UPDATE lance_turnos SET deu_lance = 1, ativo = 0 WHERE leilao_id = ? AND jogador_id = ? AND rodada = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $leilao_id, $userId, $rodada);
    $stmt->execute();
    $stmt->close();

    // Notificar outros jogadores
    $sql = "SELECT nickname FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $nickname = $result->fetch_assoc()['nickname'];
    $stmt->close();

    $message = "$nickname deu um lance de R$ " . number_format($valor, 0, ',', '.') . " no leilão de {$leilao['propriedade']}.";
    $sql = "SELECT userId FROM jogando WHERE userId != ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        enviarNotificacao($message, $row['userId'], 'leilao', $leilao_id);
    }
    $stmt->close();

    $conn->commit();
    echo json_encode(['status' => 'sucesso', 'mensagem' => 'Lance registrado com sucesso']);
} catch (Exception $e) {
    $conn->rollback();
    error_log("[ERROR] Erro ao processar lance: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => $e->getMessage()]);
}

$conn->close();
?>