<?php
// pular_lance.php

require_once 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leilao_id = intval($_POST['leilao_id'] ?? 0);
    $jogador_id = intval($_POST['jogador_id'] ?? 0);

    if ($leilao_id <= 0 || $jogador_id <= 0) {
        http_response_code(400);
        exit;
    }

    // Inserir lance zerado para marcar como pulo (mas manter lógica de rodada)
    $conn->query("INSERT INTO lances (leilao_id, jogador_id, valor, rodada) VALUES ($leilao_id, $jogador_id, 0, 1)");

    echo json_encode(['status' => 'ok']);
    exit;
}

http_response_code(405);