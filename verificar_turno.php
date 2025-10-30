<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$leilao_id = isset($_GET['leilao_id']) ? intval($_GET['leilao_id']) : 0;
$jogador_id = isset($_GET['jogador_id']) ? intval($_GET['jogador_id']) : 0;
$rodada = isset($_GET['rodada']) ? intval($_GET['rodada']) : 0;

if (!$userId || $userId !== $jogador_id || !$leilao_id || !$rodada) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Parâmetros inválidos']);
    exit;
}

try {
    $conn->begin_transaction();

    // Verificar se há um turno ativo
    $sql = "SELECT lt.jogador_id, lt.inicio_turno, lt.expirou, lt.deu_lance, lt.ativo, u.nickname
            FROM lance_turnos lt
            JOIN users u ON lt.jogador_id = u.id
            WHERE lt.leilao_id = ? AND lt.rodada = ? AND lt.ativo = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $leilao_id, $rodada);
    $stmt->execute();
    $result = $stmt->get_result();
    $turno_ativo = $result->num_rows ? $result->fetch_assoc() : null;
    $stmt->close();

    // Se não houver turno ativo, ativar o próximo jogador pendente
    if (!$turno_ativo) {
        $sql = "SELECT jogador_id
                FROM lance_turnos
                WHERE leilao_id = ? AND rodada = ? AND deu_lance = 0 AND expirou = 0
                ORDER BY id ASC
                LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $leilao_id, $rodada);
        $stmt->execute();
        $result = $stmt->get_result();
        $proximo_jogador = $result->num_rows ? $result->fetch_assoc()['jogador_id'] : null;
        $stmt->close();

        if ($proximo_jogador) {
            $sql = "UPDATE lance_turnos SET ativo = 1, inicio_turno = NOW()
                    WHERE leilao_id = ? AND jogador_id = ? AND rodada = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iii", $leilao_id, $proximo_jogador, $rodada);
            $stmt->execute();
            $stmt->close();

            // Obter informações do novo turno ativo
            $sql = "SELECT lt.jogador_id, lt.inicio_turno, lt.expirou, lt.deu_lance, lt.ativo, u.nickname
                    FROM lance_turnos lt
                    JOIN users u ON lt.jogador_id = u.id
                    WHERE lt.leilao_id = ? AND lt.rodada = ? AND lt.ativo = 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $leilao_id, $rodada);
            $stmt->execute();
            $result = $stmt->get_result();
            $turno_ativo = $result->num_rows ? $result->fetch_assoc() : null;
            $stmt->close();
        }
    }

    // Obter turno do jogador atual
    $sql = "SELECT inicio_turno, expirou, deu_lance, ativo
            FROM lance_turnos
            WHERE leilao_id = ? AND jogador_id = ? AND rodada = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $leilao_id, $userId, $rodada);
    $stmt->execute();
    $result = $stmt->get_result();
    $turno = $result->num_rows ? $result->fetch_assoc() : null;
    $stmt->close();

    $conn->commit();
    echo json_encode([
        'status' => 'sucesso',
        'turno' => $turno,
        'jogador_ativo' => $turno_ativo ? $turno_ativo['nickname'] : ''
    ]);
} catch (Exception $e) {
    $conn->rollback();
    error_log("[ERROR] Erro ao verificar turno: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao verificar turno']);
}

$conn->close();
?>