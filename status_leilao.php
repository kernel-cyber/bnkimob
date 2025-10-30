<?php
// status_leilao.php

require_once 'db_connection.php';
session_start();

$leilao_id = intval($_GET['leilao_id'] ?? 0);
if ($leilao_id <= 0 || !isset($_SESSION['user_id'])) {
    http_response_code(400);
    exit;
}

$userId = intval($_SESSION['user_id']);

// Buscar dados do leilão
$leilao = $conn->query("SELECT * FROM leiloes WHERE id = $leilao_id LIMIT 1")->fetch_assoc();
if (!$leilao) {
    http_response_code(404);
    exit;
}

// Buscar ordem de participantes
$participantes = [];
$resultParticipantes = $conn->query("SELECT jogador_id FROM leilao_participantes WHERE leilao_id = $leilao_id AND confirmou = 1 ORDER BY jogador_id ASC");
while ($row = $resultParticipantes->fetch_assoc()) {
    $participantes[] = intval($row['jogador_id']);
}

// Buscar lances desta rodada
$lances = [];
$resultLances = $conn->query("SELECT l.*, u.nickname FROM lances l JOIN users u ON u.id = l.jogador_id WHERE l.leilao_id = $leilao_id AND l.rodada = {$leilao['rodada_atual']} ORDER BY l.id ASC");
while ($row = $resultLances->fetch_assoc()) {
    $lances[] = [
        'nickname' => $row['nickname'],
        'valor' => intval($row['valor'])
    ];
}

// Identificar quem deve jogar agora
$ids_que_ja_jogaram = array_map(function($lance) { return $lance['jogador_id']; }, $conn->query("SELECT jogador_id FROM lances WHERE leilao_id = $leilao_id AND rodada = {$leilao['rodada_atual']}")->fetch_all(MYSQLI_ASSOC));

$proximo_jogador_id = null;
foreach ($participantes as $participante_id) {
    if (!in_array($participante_id, $ids_que_ja_jogaram)) {
        $proximo_jogador_id = $participante_id;
        break;
    }
}

// Verifica se o leilão acabou
$vencedor = null;
if ($leilao['status'] !== 'ativo' && $leilao['jogador_lance_id']) {
    $nick = $conn->query("SELECT nickname FROM users WHERE id = {$leilao['jogador_lance_id']} LIMIT 1")->fetch_assoc();
    $vencedor = [
        'nickname' => $nick['nickname'],
        'valor' => intval($leilao['lance_atual'])
    ];
}

// Buscar nickname do próximo jogador
$proximo_nickname = null;
if ($proximo_jogador_id) {
    $res = $conn->query("SELECT nickname FROM users WHERE id = $proximo_jogador_id LIMIT 1");
    if ($res) {
        $nick = $res->fetch_assoc();
        $proximo_nickname = $nick['nickname'];
    }
}

// Responder
echo json_encode([
    'rodada_atual' => intval($leilao['rodada_atual']),
    'vez_jogador_id' => $proximo_jogador_id,
    'vez_nickname' => $proximo_nickname,
    'lance_minimo' => intval($leilao['lance_minimo']),
    'ultimo_lance' => intval($leilao['lance_atual']),
    'lances' => $lances,
    'vencedor' => $vencedor
]);