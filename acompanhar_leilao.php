<?php
session_start();
require_once 'db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$userId = intval($_SESSION['user_id']);

$leilao_id = isset($_GET['leilao_id']) ? intval($_GET['leilao_id']) : 0;
if ($leilao_id === 0) {
    echo "<script>alert('Leilão inválido.'); window.location.href='dashboard.php';</script>";
    exit;
}

// Obter informações do leilão
$sql = "SELECT item, cor, propriedade, lance_minimo, lance_atual, jogador_lance_id, rodada_atual, status, total_jogadores_ativos, total_confirmados
        FROM leiloes WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $leilao_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('Leilão não encontrado.'); window.location.href='dashboard.php';</script>";
    exit;
}

$leilao = $result->fetch_assoc();
$stmt->close();

// Obter nickname do jogador com lance atual (se houver)
$jogador_lance_nickname = '';
if ($leilao['jogador_lance_id']) {
    $sql = "SELECT nickname FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $leilao['jogador_lance_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $jogador_lance_nickname = $row['nickname'];
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://kit.fontawesome.com/4a99debbd4.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="estilo.css">
    <link rel="stylesheet" href="dashboard.css">
    <title>Acompanhar Leilão - Banco Imobiliário</title>
    <style>
        body {
            background-color: #000;
            color: #fff;
            font-family: Arial, sans-serif;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            padding: 20px;
            background-color: #1a1a1a;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 255, 0, 0.3);
        }
        h2 {
            text-align: center;
            color: #2196F3;
            margin-bottom: 20px;
        }
        .leilao-info {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #333;
            border-radius: 5px;
        }
        .leilao-info p {
            margin: 5px 0;
        }
        .status-message {
            text-align: center;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .status-message.waiting {
            background-color: #FF9800;
            color: #fff;
        }
        .status-message.active {
            background-color: #4CAF50;
            color: #fff;
        }
        .status-message.finalizado {
            background-color: #f44336;
            color: #fff;
        }
        .button-container {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .button-container button {
            padding: 10px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .btn-dar-lance {
            background-color: #4CAF50;
            color: #fff;
        }
        .btn-atualizar {
            background-color: #2196F3;
            color: #fff;
        }
        .btn-voltar {
            background-color: #f44336;
            color: #fff;
        }
        .btn-dar-lance:hover, .btn-atualizar:hover, .btn-voltar:hover {
            opacity: 0.9;
        }
        @media (max-width: 480px) {
            .container {
                margin: 10px;
                padding: 15px;
            }
            h2 {
                font-size: 24px;
            }
            .button-container button {
                font-size: 14px;
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Acompanhando Leilão: <?= htmlspecialchars($leilao['propriedade']); ?></h2>
        <div class="leilao-info">
            <p><strong>Propriedade:</strong> <?= htmlspecialchars($leilao['propriedade']); ?></p>
            <p><strong>Cor:</strong> <?= htmlspecialchars($leilao['cor']); ?></p>
            <p><strong>Lance Mínimo:</strong> R$ <?= number_format($leilao['lance_minimo'], 0, ',', '.'); ?></p>
            <p><strong>Lance Atual:</strong> R$ <?= number_format($leilao['lance_atual'], 0, ',', '.'); ?>
                <?= $jogador_lance_nickname ? '(por ' . htmlspecialchars($jogador_lance_nickname) . ')' : ''; ?></p>
            <p><strong>Rodada:</strong> <?= $leilao['rodada_atual']; ?></p>
            <p><strong>Participantes Confirmados:</strong> <?= $leilao['total_confirmados']; ?> de <?= $leilao['total_jogadores_ativos']; ?></p>
            <p><strong>Status:</strong> <?= ucfirst($leilao['status']); ?></p>
        </div>
        <div class="status-message <?= $leilao['status'] === 'finalizado' ? 'finalizado' : ($leilao['total_confirmados'] < 2 ? 'waiting' : 'active'); ?>">
            <?php if ($leilao['status'] === 'finalizado'): ?>
                Leilão finalizado!
            <?php elseif ($leilao['total_confirmados'] < 2): ?>
                Aguardando pelo menos 2 jogadores confirmarem participação...
            <?php else: ?>
                Leilão em andamento!
            <?php endif; ?>
        </div>
        <div class="button-container">
            <?php if ($leilao['status'] === 'ativo' && $leilao['total_confirmados'] >= 2): ?>
                <button class="btn-dar-lance" onclick="window.location.href='lances.php?leilao_id=<?= $leilao_id; ?>'">Dar Lance</button>
            <?php endif; ?>
            <button class="btn-atualizar" onclick="window.location.reload()">Atualizar Status</button>
            <button class="btn-voltar" onclick="window.location.href='banco.php'">Voltar</button>
        </div>
    </div>
</body>
</html>