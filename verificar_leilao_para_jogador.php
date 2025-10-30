<?php
session_start();
require_once 'db_connection.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'erro']);
    exit;
}

$jogador_id = intval($_SESSION['user_id']);

// Procurar um leilão ativo
$leilao = $conn->query("SELECT * FROM leiloes WHERE status = 'ativo' ORDER BY id DESC LIMIT 1")->fetch_assoc();

if (!$leilao) {
    echo json_encode(['status' => 'nenhum']);
    exit;
}

// Verificar se o jogador já respondeu ao convite
$check = $conn->prepare("SELECT confirmou FROM leilao_participantes WHERE leilao_id = ? AND jogador_id = ?");
$check->bind_param("ii", $leilao['id'], $jogador_id);
$check->execute();
$result = $check->get_result();
$resposta = $result->fetch_assoc();
$check->close();

if ($resposta !== null) {
    // Já respondeu (aceitou ou recusou), então não mostra mais
    echo json_encode(['status' => 'nenhum']);
    exit;
}

// Se ainda não respondeu, envia dados do leilão
echo json_encode([
    'status' => 'existe',
    'leilao_id' => $leilao['id'],
    'propriedade' => $leilao['propriedade'],
    'jogador_id' => $jogador_id
]);
