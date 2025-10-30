<?php
// finalizar_leilao.php

require_once 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leilao_id = intval($_POST['leilao_id'] ?? 0);

    if ($leilao_id <= 0) {
        http_response_code(400);
        exit;
    }

    $leilao = $conn->query("SELECT * FROM leiloes WHERE id = $leilao_id LIMIT 1")->fetch_assoc();

    if (!$leilao) {
        http_response_code(404);
        exit;
    }

    if ($leilao['lance_atual'] <= 0) {
        // Ninguém deu lance, cancela leilão
        $conn->query("UPDATE leiloes SET status = 'cancelado' WHERE id = $leilao_id");
    } else {
        // Finaliza com o vencedor atual
        $conn->query("UPDATE leiloes SET status = 'encerrado' WHERE id = $leilao_id");
    }

    echo json_encode(['status' => 'ok']);
    exit;
}

http_response_code(405);
