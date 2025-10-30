<?php
// dar_lance.php

require_once 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leilao_id = intval($_POST['leilao_id'] ?? 0);
    $jogador_id = intval($_POST['jogador_id'] ?? 0);
    $valor = intval($_POST['valor'] ?? 0);

    if ($leilao_id <= 0 || $jogador_id <= 0 || $valor <= 0) {
        http_response_code(400);
        exit;
    }

    // Buscar lance atual
    $result = $conn->query("SELECT lance_atual FROM leiloes WHERE id = $leilao_id LIMIT 1");
    $dados = $result->fetch_assoc();

    if ($valor <= $dados['lance_atual']) {
        http_response_code(400);
        exit;
    }

    // Inserir o lance
    $conn->query("INSERT INTO lances (leilao_id, jogador_id, valor, rodada) VALUES ($leilao_id, $jogador_id, $valor, 1)");

    // Atualizar lance atual
    $conn->query("UPDATE leiloes SET lance_atual = $valor, jogador_lance_id = $jogador_id WHERE id = $leilao_id");

    echo json_encode(['status' => 'ok']);
    exit;
}

http_response_code(405);
