<?php
session_start();
require_once 'db_connection.php';
require_once 'functions.php';

header('Content-Type: application/json');

$leilao_id = isset($_POST['leilao_id']) ? intval($_POST['leilao_id']) : 0;
$rodada_atual = isset($_POST['rodada_atual']) ? intval($_POST['rodada_atual']) : 0;

if ($leilao_id === 0 || $rodada_atual === 0) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Parâmetros inválidos']);
    exit;
}

try {
    $conn->begin_transaction();

    // Verificar status do leilão
    $sql = "SELECT propriedade, total_confirmados, status FROM leiloes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $leilao_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result->num_rows) {
        throw new Exception('Leilão não encontrado');
    }
    $leilao = $result->fetch_assoc();
    $stmt->close();

    if ($leilao['status'] !== 'ativo') {
        throw new Exception('Leilão não está ativo');
    }

    // Desativar qualquer turno ativo (por segurança)
    $sql = "UPDATE lance_turnos SET ativo = 0 WHERE leilao_id = ? AND rodada = ? AND ativo = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $leilao_id, $rodada_atual);
    $stmt->execute();
    $stmt->close();

    // Verificar se há jogadores pendentes na rodada atual
    $sql = "SELECT jogador_id
            FROM lance_turnos
            WHERE leilao_id = ? AND rodada = ? AND deu_lance = 0 AND expirou = 0
            ORDER BY id ASC
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $leilao_id, $rodada_atual);
    $stmt->execute();
    $result = $stmt->get_result();
    $proximo_jogador = $result->num_rows ? $result->fetch_assoc()['jogador_id'] : null;
    $stmt->close();

    if ($proximo_jogador) {
        // Ativar próximo jogador
        $sql = "UPDATE lance_turnos SET ativo = 1, inicio_turno = NOW()
                WHERE leilao_id = ? AND jogador_id = ? AND rodada = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $leilao_id, $proximo_jogador, $rodada_atual);
        $stmt->execute();
        $stmt->close();

        // Notificar jogadores sobre novo turno
        $sql = "SELECT nickname FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $proximo_jogador);
        $stmt->execute();
        $result = $stmt->get_result();
        $nickname = $result->fetch_assoc()['nickname'];
        $stmt->close();

        $message = "Turno de $nickname no leilão de {$leilao['propriedade']} (Rodada $rodada_atual).";
        $sql = "SELECT userId FROM jogando";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            enviarNotificacao($message, $row['userId'], 'leilao', $leilao_id);
        }

        $conn->commit();
        echo json_encode(['status' => 'sucesso', 'finalizado' => false, 'nova_rodada' => false]);
    } else {
        // Todos os jogadores deram lance ou expiraram, avançar rodada
        $nova_rodada = $rodada_atual + 1;
        if ($nova_rodada > 3) {
            // Finalizar leilão
            $vencedor_id = null;
            $vencedor_nickname = '';
            $valor_vencedor = 0;

            $sql = "SELECT l.jogador_id, l.valor, u.nickname
                    FROM lances l
                    JOIN users u ON l.jogador_id = u.id
                    WHERE l.leilao_id = ? AND l.rodada = ?
                    ORDER BY l.valor DESC, l.id ASC
                    LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $leilao_id, $rodada_atual);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $vencedor_id = $row['jogador_id'];
                $vencedor_nickname = $row['nickname'];
                $valor_vencedor = $row['valor'];
            }
            $stmt->close();

            $sql = "UPDATE leiloes SET status = 'finalizado', jogador_vencedor = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $vencedor_nickname, $leilao_id);
            $stmt->execute();
            $stmt->close();

            $message = $vencedor_id ? "$vencedor_nickname venceu o leilão de {$leilao['propriedade']} por R$ " . number_format($valor_vencedor, 0, ',', '.') . "!" : "Leilão de {$leilao['propriedade']} finalizado sem vencedor.";
            $sql = "SELECT userId FROM jogando";
            $result = $conn->query($sql);
            while ($row = $result->fetch_assoc()) {
                enviarNotificacao($message, $row['userId'], 'leilao', $leilao_id);
            }

            $conn->commit();
            echo json_encode(['status' => 'sucesso', 'finalizado' => true, 'nova_rodada' => false]);
        } else {
            // Avançar para a próxima rodada
            $sql = "UPDATE leiloes SET rodada_atual = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $nova_rodada, $leilao_id);
            $stmt->execute();
            $stmt->close();

            // Inserir novos turnos para a próxima rodada
            $sql = "INSERT INTO lance_turnos (leilao_id, jogador_id, rodada, inicio_turno, expirou, deu_lance, ativo)
                    SELECT leilao_id, jogador_id, ?, NOW(), 0, 0, 0
                    FROM leilao_participantes
                    WHERE leilao_id = ? AND confirmou = 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $nova_rodada, $leilao_id);
            $stmt->execute();
            $stmt->close();

            // Ativar o primeiro jogador da nova rodada
            $sql = "UPDATE lance_turnos SET ativo = 1, inicio_turno = NOW()
                    WHERE leilao_id = ? AND rodada = ? AND jogador_id = (
                        SELECT jogador_id FROM lance_turnos
                        WHERE leilao_id = ? AND rodada = ?
                        ORDER BY id ASC LIMIT 1
                    )";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiii", $leilao_id, $nova_rodada, $leilao_id, $nova_rodada);
            $stmt->execute();
            $stmt->close();

            $message = "Leilão de {$leilao['propriedade']} avançou para a rodada $nova_rodada.";
            $sql = "SELECT userId FROM jogando";
            $result = $conn->query($sql);
            while ($row = $result->fetch_assoc()) {
                enviarNotificacao($message, $row['userId'], 'leilao', $leilao_id);
            }

            $conn->commit();
            echo json_encode(['status' => 'sucesso', 'finalizado' => false, 'nova_rodada' => true, 'rodada_atual' => $nova_rodada]);
        }
    }
} catch (Exception $e) {
    $conn->rollback();
    error_log("[ERROR] Erro ao avançar turno: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => $e->getMessage()]);
}

$conn->close();
?>