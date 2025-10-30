<?php
session_start();
include 'db_connection.php';
include 'functions.php';

$mensagem = "";
$saldoAtual = 0;
$nickname = "";

// Verifique se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$userId = $_SESSION['user_id'];

// Verificar se o usuário está na tabela 'jogando'
$sqlCheckPlaying = "SELECT 1 FROM jogando WHERE userId = ?";
$stmtCheckPlaying = $conn->prepare($sqlCheckPlaying);
$stmtCheckPlaying->bind_param("i", $userId);
$stmtCheckPlaying->execute();
$resultCheckPlaying = $stmtCheckPlaying->get_result();

if ($resultCheckPlaying->num_rows === 0) {
    echo "<script>alert('Você não está em uma partida. Por favor, entre em uma partida primeiro.'); location.href='dashboard.php';</script>";
    exit;
}
$stmtCheckPlaying->close();

// Obter saldo e nickname do usuário atual
$sql = "SELECT balance, nickname FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $saldoAtual = $row['balance'];
    $nickname = $row['nickname'];
}
$stmt->close();

// Verificar status de abandono
$sql = "SELECT abandonou FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $abandonou = $row['abandonou'];
} else {
    $abandonou = 0;
}
$stmt->close();

if ($abandonou == 1) {
    echo "<script>alert('Você não pode entrar, terá que aguardar uma nova partida.'); window.location.href = 'dashboard.php';</script>";
    exit;
}

// Obter lista de jogadores
$jogadores = [];
$sql = "SELECT userId, nickname FROM jogando";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $jogadores[] = $row;
}

// Obter objetivos
$objetivos = [];
$sql = "SELECT objetivoId FROM jogando WHERE userId = ?";
$stmtObjetivoId = $conn->prepare($sql);
$stmtObjetivoId->bind_param("i", $userId);
$stmtObjetivoId->execute();
$resultObjetivoId = $stmtObjetivoId->get_result();
$objetivoId = $resultObjetivoId->fetch_assoc()['objetivoId'];
$stmtObjetivoId->close();

if ($objetivoId !== null) {
    $sql = "SELECT nome_objetivo, objetivo1, objetivo2, objetivo3, objetivo4 FROM objetivos WHERE id = ?";
    $stmtObjetivos = $conn->prepare($sql);
    $stmtObjetivos->bind_param("i", $objetivoId);
    $stmtObjetivos->execute();
    $resultObjetivos = $stmtObjetivos->get_result();
    while ($row = $resultObjetivos->fetch_assoc()) {
        $objetivos[] = $row;
    }
    $stmtObjetivos->close();
}

// Obter ícone do usuário
$sqlIcon = "SELECT icone FROM users WHERE id = ?";
$stmtIcon = $conn->prepare($sqlIcon);
$stmtIcon->bind_param("i", $userId);
$stmtIcon->execute();
$resultIcon = $stmtIcon->get_result();
if ($rowIcon = $resultIcon->fetch_assoc()) {
    $icone = $rowIcon['icone'] ?? 'fa-user';
}
$stmtIcon->close();

// Funções auxiliares
function getUpdatedBalance($userId) {
    global $conn;
    $sql = "SELECT balance FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['balance'];
    }
    return 0;
}

function registrarTransacao($userId, $mensagem) {
    global $conn;
    $arquivoLog = 'transacoes.log';
    $dataHora = date('d/m/Y H:i:s');
    $mensagemFormatada = "[$dataHora] $mensagem\n";
    file_put_contents($arquivoLog, $mensagemFormatada, FILE_APPEND);
    $sql = "INSERT INTO transactions (user_id, message) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $userId, $mensagem);
    $stmt->execute();
}

function getNicknameById($id) {
    global $conn;
    $sql = "SELECT nickname FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['nickname'];
    }
    return null;
}

// Lógica de POST (mantida como no original, mas simplificada)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['adicionar_2m_usuario_atual'])) {
        $valorAdicionar = 2000000;
        $sql = "SELECT last_reward_time FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->bind_result($lastRewardTime);
        $stmt->fetch();
        $stmt->close();

        $canReceiveReward = true;
        $currentTime = new DateTime();
        if ($lastRewardTime) {
            $lastRewardDateTime = new DateTime($lastRewardTime);
            $interval = $currentTime->getTimestamp() - $lastRewardDateTime->getTimestamp();
            if ($interval < 10) {
                $canReceiveReward = false;
            }
        }

        if ($canReceiveReward) {
            $sql = "UPDATE users SET balance = balance + ?, last_reward_time = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("dsi", $valorAdicionar, $currentTime->format('Y-m-d H:i:s'), $userId);
            $stmt->execute();
            if ($stmt->affected_rows > 0) {
                $mensagem = "Você recebeu R$ " . number_format($valorAdicionar, 0, ',', '.') . " do banco.";
                enviarNotificacao($mensagem, $userId, 'transaction', null);
                registrarTransacao($userId, "$nickname recebeu R$ " . number_format($valorAdicionar, 0, ',', '.') . " do banco.");
                foreach ($jogadores as $jogador) {
                    if ($jogador['userId'] != $userId) {
                        enviarNotificacao("$nickname recebeu R$ " . number_format($valorAdicionar, 0, ',', '.') . " do banco.", $jogador['userId'], 'transaction');
                    }
                }
            }
            echo json_encode([
                'mensagem' => $mensagem,
                'saldoAtual' => number_format(getUpdatedBalance($userId), 0, ',', '.'),
                'status' => 'success'
            ]);
        } else {
            $mensagem = "Espere 5 segundos antes de receber o prêmio novamente.";
            echo json_encode([
                'mensagem' => $mensagem,
                'saldoAtual' => number_format(getUpdatedBalance($userId), 0, ',', '.'),
                'status' => 'alert'
            ]);
        }
        exit;
    }

    if (isset($_POST['valor']) && isset($_POST['destinatario'])) {
        $valor = intval(str_replace(['R$', '.', ','], ['', '', ''], $_POST['valor']));
        $destinatarioId = intval($_POST['destinatario']);
        $tipoOperacao = isset($_POST['tipoOperacao']) ? $_POST['tipoOperacao'] : '';

        if ($valor < 10000) {
            $mensagem = "O valor mínimo para transação é de R$10.000.";
            enviarNotificacao($mensagem, $userId, 'error', null);
        } elseif ($tipoOperacao === 'pagar' && $valor > $saldoAtual) {
            $mensagem = "Saldo insuficiente para realizar esta transação.";
            enviarNotificacao($mensagem, $userId, 'error', null);
        } else {
            if ($destinatarioId === 0) {
                if ($tipoOperacao === 'pagar') {
                    $novoSaldo = $saldoAtual - $valor;
                    if ($novoSaldo < 0) {
                        $mensagem = "Saldo insuficiente para realizar esta transação.";
                        enviarNotificacao($mensagem, $userId, 'error', null);
                        echo json_encode([
                            'mensagem' => $mensagem,
                            'saldoAtual' => number_format(getUpdatedBalance($userId), 0, ',', '.'),
                            'status' => 'error'
                        ]);
                        exit;
                    }
                    $sql = "UPDATE users SET balance = ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("di", $novoSaldo, $userId);
                } elseif ($tipoOperacao === 'receber') {
                    $sql = "UPDATE users SET balance = balance + ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ii", $valor, $userId);
                } else {
                    $mensagem = "Selecione uma operação válida (pagar ou receber).";
                    enviarNotificacao($mensagem, $userId, 'error', null);
                    echo json_encode([
                        'mensagem' => $mensagem,
                        'saldoAtual' => number_format(getUpdatedBalance($userId), 0, ',', '.'),
                        'status' => 'error'
                    ]);
                    exit;
                }
                $stmt->execute();
                if ($stmt->affected_rows > 0) {
                    $mensagem = ($tipoOperacao === 'pagar') ?
                        "Você pagou R$ " . number_format($valor, 0, ',', '.') . " ao banco." :
                        "Você recebeu R$ " . number_format($valor, 0, ',', '.') . " do banco.";
                    $saldoAtual = getUpdatedBalance($userId);
                    enviarNotificacao($mensagem, $userId, 'success', null);
                    registrarTransacao($userId, ($tipoOperacao === 'pagar') ?
                        "$nickname pagou R$ " . number_format($valor, 0, ',', '.') . " ao banco." :
                        "$nickname recebeu R$ " . number_format($valor, 0, ',', '.') . " do banco.");
                    foreach ($jogadores as $jogador) {
                        if ($jogador['userId'] != $userId) {
                            enviarNotificacao("$nickname " . ($tipoOperacao === 'pagar' ? "pagou" : "recebeu") . " R$ " . number_format($valor, 0, ',', '.') . " ao banco.", $jogador['userId'], 'success');
                        }
                    }
                } else {
                    $mensagem = "Erro ao processar a transação.";
                    enviarNotificacao($mensagem, $userId, 'error', null);
                }
            } else {
                $conn->begin_transaction();
                try {
                    if ($saldoAtual < $valor) {
                        throw new Exception("Saldo insuficiente para realizar esta transação.");
                    }
                    $sql = "UPDATE users SET balance = balance - ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("di", $valor, $userId);
                    $stmt->execute();
                    $sql = "UPDATE users SET balance = balance + ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("di", $valor, $destinatarioId);
                    $stmt->execute();
                    $conn->commit();
                    $mensagem = "Você realizou um PIX de R$ " . number_format($valor, 0, ',', '.') . " para " . getNicknameById($destinatarioId) . ".";
                    $saldoAtual = getUpdatedBalance($userId);
                    enviarNotificacao($mensagem, $userId, 'success', null);
                    registrarTransacao($userId, "$nickname realizou um PIX de R$ " . number_format($valor, 0, ',', '.') . " para " . getNicknameById($destinatarioId) . ".");
                    foreach ($jogadores as $jogador) {
                        if ($jogador['userId'] != $userId && $jogador['userId'] != $destinatarioId) {
                            enviarNotificacao("$nickname realizou um PIX de R$ " . number_format($valor, 0, ',', '.') . " para " . getNicknameById($destinatarioId) . ".", $jogador['userId'], 'notification');
                        } elseif ($jogador['userId'] == $destinatarioId) {
                            enviarNotificacao("$nickname realizou um PIX de R$ " . number_format($valor, 0, ',', '.') . " para você.", $jogador['userId'], 'transaction');
                            registrarTransacao($destinatarioId, getNicknameById($destinatarioId) . " recebeu um PIX de R$ " . number_format($valor, 0, ',', '.') . " de " . $nickname . ".");
                        }
                    }
                } catch (Exception $e) {
                    $conn->rollback();
                    $mensagem = $e->getMessage();
                    enviarNotificacao($mensagem, $userId, 'error', null);
                }
            }
        }
        echo json_encode([
            'mensagem' => $mensagem,
            'saldoAtual' => number_format(getUpdatedBalance($userId), 0, ',', '.'),
            'status' => ($mensagem === "O valor mínimo para transação é de R$10.000." || $mensagem === "Saldo insuficiente para realizar esta transação." || $mensagem === "Selecione uma operação válida (pagar ou receber).") ? 'error' : 'success'
        ]);
        exit;
    }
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
    <title>Banco Imobiliário</title>
</head>
<body style="background-color:#000000;">
    <div class="container">
        <?php
        foreach ($objetivos as $objetivo) {
            if (!empty($objetivo['objetivo1']) || !empty($objetivo['objetivo2']) || !empty($objetivo['objetivo3']) || !empty($objetivo['objetivo4'])) {
                echo '<b>~</b> [<font color="purple"><tr><td colspan="4" style="text-align: center; font-weight: bold;"> <b>' . $objetivo['nome_objetivo'] . '</b></font> ] <b>~</b></td></tr><br>';
                echo '<tr>';
                if (!empty($objetivo['objetivo1'])) {
                    if (stripos($objetivo['objetivo1'], "ação") !== false || stripos($objetivo['objetivo1'], "ações") !== false) {
                        echo '<td><i class="fa-solid fa-money-bill-trend-up"></i> ' . $objetivo['objetivo1'] . ' </td>';
                    } elseif (stripos($objetivo['objetivo1'], "conj.") !== false) {
                        echo '<td><i class="fa-solid fa-city"></i> ' . $objetivo['objetivo1'] . ' </td>';
                    } else {
                        echo '<td><i class="fa-solid fa-house-chimney"></i> ' . $objetivo['objetivo1'] . ' </td>';
                    }
                }
                if (!empty($objetivo['objetivo2'])) {
                    if (stripos($objetivo['objetivo2'], "casas") !== false) {
                        echo '<td><i class="fa-solid fa-house-chimney"></i> ' . $objetivo['objetivo2'] . ' </td>';
                    } elseif (stripos($objetivo['objetivo2'], "hotéis") !== false || stripos($objetivo['objetivo2'], "hotel") !== false) {
                        echo '<td><i class="fa-solid fa-hotel"></i> ' . $objetivo['objetivo2'] . ' </td>';
                    } elseif (stripos($objetivo['objetivo2'], "ação") !== false || stripos($objetivo['objetivo2'], "ações") !== false) {
                        echo '<td><i class="fa-solid fa-money-bill-trend-up"></i> ' . $objetivo['objetivo2'] . ' </td>';
                    }
                }
                if (!empty($objetivo['objetivo3']) && stripos($objetivo['objetivo3'], "ações") !== false) {
                    echo '<td><i class="fa-solid fa-money-bill-trend-up"></i> ' . $objetivo['objetivo3'] . ' </td>';
                } elseif (!empty($objetivo['objetivo3']) && stripos($objetivo['objetivo3'], "casas") !== false) {
                    echo '<td><i class="fa-solid fa-house-chimney"></i> ' . $objetivo['objetivo3'] . ' </td>';
                } elseif (!empty($objetivo['objetivo3']) && stripos($objetivo['objetivo3'], "hotéis") !== false) {
                    echo '<td><i class="fa-solid fa-hotel"></i> ' . $objetivo['objetivo3'] . ' </td>';
                }
            }
        }
        ?>
        <hr class="separator">
        <h2>
            <span class="nickname" id="nickname">
                <i class="fa-solid <?= $icone; ?> icon-gradient"></i> <?= $nickname; ?>
            </span>
            <span id="containerSaldo">
                <i class="fa-solid fa-money-check-dollar icon-gradient2"></i>
                <span id="saldoAtual">R$ <?= number_format($saldoAtual, 0, ',', '.'); ?></span>
                <i id="toggleVisibility" class="fa-solid fa-eye icon-gradient" onclick="toggleSaldo();"></i>
            </span>
        </h2>

        <?php if (!empty($mensagem)): ?>
            <p class="alert"><?= $mensagem; ?></p>
        <?php endif; ?>

        <form id="transacaoForm" method="post">
            <input type="text" id="valorTransacao" name="valor" placeholder="R$" readonly>
            <select name="destinatario" id="destinatario" onchange="mostrarOpcoesBanco()">
                <option value="0">Banco</option>
                <?php foreach ($jogadores as $jogador): ?>
                    <?php if ($jogador['userId'] != $userId): ?>
                        <option value="<?= $jogador['userId'] ?>"> <?= $jogador['nickname'] ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <div id="opcoesBanco">
                <label><input type="radio" name="tipoOperacao" value="pagar"> <b><font color="red" size="4"><i class="fa-solid fa-hand-holding-dollar"></i> PAGAR</font></b></label>
                <label><input type="radio" name="tipoOperacao" value="receber"> <b><font color="green" size="4"><i class="fa-solid fa-hand-holding-medical"></i> RECEBER</font></b></label>
            </div><br>
            <div class="teclado">
                <button type="button" class="btn-m" onclick="usarM()">M</button>
                <button type="button" class="btn-arrow" onclick="adicionar2M()"><i class="fa-solid fa-sack-dollar"></i> (2M)</button>
                <button type="button" class="btn-k" onclick="usarK()">K</button>
                <button type="button" onclick="digitar('7')">7</button>
                <button type="button" onclick="digitar('8')">8</button>
                <button type="button" onclick="digitar('9')">9</button>
                <button type="button" onclick="digitar('4')">4</button>
                <button type="button" onclick="digitar('5')">5</button>
                <button type="button" onclick="digitar('6')">6</button>
                <button type="button" onclick="digitar('1')">1</button>
                <button type="button" onclick="digitar('2')">2</button>
                <button type="button" onclick="digitar('3')">3</button>
                <button type="button" class="btn-clear" onclick="apagar()"><i class="fa-solid fa-delete-left"></i></button>
                <button type="button" onclick="digitar('0')">0</button>
                <button type="button" onclick="digitar('.')"><font size="4"><b>.</b></font></button>
                <button type="button" class="btn-back" onclick="voltarDashboard()"><i class="fa-solid fa-circle-arrow-left"></i> Voltar</button>
                <button type="button" class="btn-extrato" onclick="extrato()"><i class="fa-solid fa-file-invoice-dollar"></i> Extrato</button>
                <button type="submit" class="btn-pagar"><i class="fa-solid fa-circle-check"></i> OK</button>
            </div>
        </form>
    </div>

    <div id="leilaoModal" class="modal">
        <div class="modal-content">
            <h2 class="modal-title">Novo leilão iniciado!</h2>
            <p id="leilaoMensagem" class="modal-message"></p>
            <div class="modal-buttons">
                <button id="btnDarLance" class="modal-btn btn-dar-lance">Dar Lance</button>
                <button id="btnAcompanhar" class="modal-btn btn-acompanhar">Acompanhar</button>
                <button id="btnCancelar" class="modal-btn btn-cancelar">Cancelar</button>
            </div>
        </div>
    </div>

    <div id="notificacao" class="notificacao"></div>

    <script>
        const jogador_id = <?php echo isset($_SESSION['user_id']) ? json_encode(intval($_SESSION['user_id'])) : 'null'; ?>;
        if (jogador_id === null) {
            console.error("[ERROR] jogador_id não definido. Usuário não está logado?");
            window.location.href = 'login.php';
        }
    </script>
    <script src="scripts.js"></script>
</body>
</html>

<style>
    .modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.6);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 1000;
        overflow: auto;
    }
    .modal-content {
        background-color: #fff;
        padding: 20px 30px;
        border-radius: 10px;
        text-align: center;
        max-width: 90%;
        width: 350px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        margin: 10px;
    }
    .modal-title {
        font-size: 20px;
        color: #333;
        margin-bottom: 15px;
        font-weight: bold;
        border-bottom: 2px solid #4CAF50;
        padding-bottom: 5px;
    }
    .modal-message {
        font-size: 14px;
        color: #555;
        margin-bottom: 20px;
        word-wrap: break-word;
    }
    .modal-buttons {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-top: 20px;
        flex-wrap: wrap;
    }
    .modal-btn {
        padding: 8px 16px;
        border: none;
        border-radius: 5px;
        font-size: 13px;
        font-weight: bold;
        cursor: pointer;
        transition: background-color 0.3s ease;
        flex: 1;
        min-width: 90px;
    }
    .btn-dar-lance {
        background-color: #4CAF50;
        color: white;
    }
    .btn-dar-lance:hover {
        background-color: #45a049;
    }
    .btn-acompanhar {
        background-color: #2196F3;
        color: white;
    }
    .btn-acompanhar:hover {
        background-color: #1e87db;
    }
    .btn-cancelar {
        background-color: #f44336;
        color: white;
    }
    .btn-cancelar:hover {
        background-color: #da190b;
    }
    .notificacao {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 10px 20px;
        border-radius: 5px;
        color: white;
        font-weight: bold;
        z-index: 1000;
        display: none;
        min-width: 200px;
        text-align: center;
    }
    .notificacao.success, .notificacao.transaction {
        background-color: #4CAF50;
    }
    .notificacao.error, .notificacao.alert {
        background-color: #f44336;
    }
    .notificacao.notification, .notificacao.join {
        background-color: #2196F3;
    }
    .notificacao.leilao {
        background-color: #FF9800;
    }
    @media (max-width: 480px) {
        .modal-content {
            width: 300px;
            padding: 15px 20px;
        }
        .modal-title {
            font-size: 18px;
        }
        .modal-message {
            font-size: 13px;
        }
        .modal-btn {
            padding: 7px 12px;
            font-size: 12px;
            min-width: 80px;
        }
        .modal-buttons {
            gap: 8px;
        }
    }
</style>
</body>
</html>