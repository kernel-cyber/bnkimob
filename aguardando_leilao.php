<?php
// aguardando_leilao.php

require_once 'db_connection.php';

$leilao_id = intval($_GET['leilao_id'] ?? 0);

if ($leilao_id <= 0) {
    echo "Leilão inválido.";
    exit;
}

// Buscar informações do leilão
$leilao = $conn->query("SELECT propriedade FROM leiloes WHERE id = $leilao_id LIMIT 1")->fetch_assoc();
if (!$leilao) {
    echo "Leilão não encontrado.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Aguardando Confirmações - Banco Imobiliário</title>
    <link rel="stylesheet" href="aguardando_leilao.css">
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        setInterval(async () => {
            const res = await fetch('verificar_confirmacoes.php?leilao_id=<?php echo $leilao_id; ?>');
            const data = await res.json();
            if (data.status === 'pronto') {
                window.location.href = 'lances.php?leilao_id=<?php echo $leilao_id; ?>';
            }
        }, 3000);
    });
    </script>
</head>
<body>
    <header>
        <h1>Aguardando jogadores...</h1>
    </header>

    <div class="container">
        <p>Leilão da propriedade: <strong><?php echo htmlspecialchars($leilao['propriedade']); ?></strong></p>
        <p>Por favor, aguarde todos confirmarem ou recusarem participar.</p>
    </div>
</body>
</html>
