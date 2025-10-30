<?php
// verificar_confirmacoes.php

require_once 'db_connection.php';

$leilao_id = intval($_GET['leilao_id'] ?? 0);

if ($leilao_id <= 0) {
    echo json_encode(['status' => 'erro']);
    exit;
}

// Buscar total de jogadores esperados e confirmados
$dados = $conn->query("SELECT total_jogadores_ativos, total_confirmados FROM leiloes WHERE id = $leilao_id LIMIT 1")->fetch_assoc();

if (!$dados) {
    echo json_encode(['status' => 'erro']);
    exit;
}

if (intval($dados['total_confirmados']) >= intval($dados['total_jogadores_ativos'])) {
    echo json_encode(['status' => 'pronto']);
} else {
    echo json_encode(['status' => 'aguardando']);
}
