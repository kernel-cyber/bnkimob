<?php
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $leilao_id = $_POST['leilao_id'];

    // Obtém o lance vencedor
    $result = $conn->query("SELECT jogador_id, valor FROM lances WHERE leilao_id = $leilao_id ORDER BY valor DESC LIMIT 1");
    $vencedor = $result->fetch_assoc();

    if ($vencedor) {
        // Atualiza o leilão como encerrado e define o vencedor
        $stmt = $conn->prepare("UPDATE leiloes SET status = 'encerrado', jogador_vencedor_id = ?, valor_vencedor = ? WHERE id = ?");
        $stmt->bind_param("idi", $vencedor['jogador_id'], $vencedor['valor'], $leilao_id);
        $stmt->execute();

        echo json_encode(["success" => "Leilão encerrado com sucesso.", "vencedor" => $vencedor['jogador_id'], "valor" => $vencedor['valor']]);
    } else {
        echo json_encode(["error" => "Nenhum lance encontrado para este leilão."]);
    }
}
?>
