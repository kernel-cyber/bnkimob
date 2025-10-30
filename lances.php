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
$sql = "SELECT item, propriedade, lance_minimo, total_jogadores_ativos, total_confirmados, status, rodada_atual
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

// Verificar se o usuário é participante ou criador
$sql = "SELECT 1 FROM leilao_participantes WHERE leilao_id = ? AND jogador_id = ? AND confirmou = 1
        UNION SELECT 1 FROM leiloes WHERE id = ? AND jogador_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iiii", $leilao_id, $userId, $leilao_id, $userId);
$stmt->execute();
$result = $stmt->get_result();
$isParticipante = $result->num_rows > 0;
$stmt->close();

if (!$isParticipante) {
    echo "<script>alert('Você não é participante deste leilão.'); window.location.href='dashboard.php';</script>";
    exit;
}

// Obter participantes confirmados
$participantes = [];
$sql = "SELECT u.nickname
        FROM leilao_participantes lp
        JOIN users u ON lp.jogador_id = u.id
        WHERE lp.leilao_id = ? AND lp.confirmou = 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $leilao_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $participantes[] = $row['nickname'];
}
$stmt->close();

// Obter histórico de lances
$lances = [];
$sql = "SELECT l.rodada, u.nickname, l.valor, l.created_at
        FROM lances l
        JOIN users u ON l.jogador_id = u.id
        WHERE l.leilao_id = ?
        ORDER BY l.rodada ASC, l.created_at ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $leilao_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $lances[] = $row;
}
$stmt->close();

// Verificar turno atual e corrigir se necessário
$turno_atual = null;
$jogador_ativo_nickname = '';
$sql = "SELECT lt.jogador_id, lt.inicio_turno, lt.expirou, lt.deu_lance, lt.ativo, u.nickname
        FROM lance_turnos lt
        JOIN users u ON lt.jogador_id = u.id
        WHERE lt.leilao_id = ? AND lt.rodada = ? AND lt.ativo = 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $leilao_id, $leilao['rodada_atual']);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $turno_atual = $row;
    $jogador_ativo_nickname = $row['nickname'];
}
$stmt->close();

// Corrigir turno ativo se não houver nenhum
if (!$turno_atual && $leilao['status'] === 'ativo' && $leilao['total_confirmados'] >= 2) {
    $sql = "SELECT jogador_id
            FROM lance_turnos
            WHERE leilao_id = ? AND rodada = ? AND deu_lance = 0 AND expirou = 0
            ORDER BY id ASC
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $leilao_id, $leilao['rodada_atual']);
    $stmt->execute();
    $result = $stmt->get_result();
    $proximo_jogador = $result->num_rows ? $result->fetch_assoc()['jogador_id'] : null;
    $stmt->close();

    if ($proximo_jogador) {
        $sql = "UPDATE lance_turnos SET ativo = 1, inicio_turno = NOW()
                WHERE leilao_id = ? AND jogador_id = ? AND rodada = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $leilao_id, $proximo_jogador, $leilao['rodada_atual']);
        $stmt->execute();
        $stmt->close();

        // Reconsultar turno ativo
        $sql = "SELECT lt.jogador_id, lt.inicio_turno, lt.expirou, lt.deu_lance, lt.ativo, u.nickname
                FROM lance_turnos lt
                JOIN users u ON lt.jogador_id = u.id
                WHERE lt.leilao_id = ? AND lt.rodada = ? AND lt.ativo = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $leilao_id, $leilao['rodada_atual']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $turno_atual = $row;
            $jogador_ativo_nickname = $row['nickname'];
        }
        $stmt->close();
    }
}

// Verificar status do turno do jogador
$turno_jogador = null;
$sql = "SELECT inicio_turno, expirou, deu_lance, ativo
        FROM lance_turnos
        WHERE leilao_id = ? AND jogador_id = ? AND rodada = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $leilao_id, $userId, $leilao['rodada_atual']);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $turno_jogador = $row;
}
$stmt->close();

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
    <title>Leilão - Banco Imobiliário</title>
    <style>
        body {
            background: linear-gradient(135deg, #1a1a1a, #2c2c2c);
            color: #fff;
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            max-width: 700px;
            width: 90%;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(0, 255, 0, 0.2);
            animation: fadeIn 0.5s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        h2 {
            text-align: center;
            color: #4CAF50;
            font-size: 28px;
            margin-bottom: 20px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        .leilao-info {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .leilao-info p {
            margin: 8px 0;
            font-size: 16px;
            display: flex;
            justify-content: space-between;
        }
        .leilao-info p strong {
            color: #4CAF50;
        }
        .participantes, .historico, .turno-atual {
            margin-bottom: 20px;
        }
        .participantes ul {
            list-style: none;
            padding: 0;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .participantes li {
            background: #4CAF50;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        .historico table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            overflow: hidden;
        }
        .historico th, .historico td {
            padding: 12px;
            text-align: left;
            font-size: 14px;
        }
        .historico th {
            background: #4CAF50;
            color: #fff;
        }
        .historico tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.05);
        }
        .turno-atual {
            text-align: center;
            font-size: 18px;
            color: #FF9800;
            background: rgba(0, 0, 0, 0.3);
            padding: 10px;
            border-radius: 8px;
        }
        .status-message {
            text-align: center;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 18px;
            font-weight: bold;
        }
        .status-message.waiting {
            background: #FF9800;
            color: #fff;
        }
        .status-message.active {
            background: #4CAF50;
            color: #fff;
        }
        .status-message.finalizado {
            background: #f44336;
            color: #fff;
        }
        .timer-container {
            text-align: center;
            margin-bottom: 20px;
        }
        .timer {
            font-size: 24px;
            color: #FF9800;
            background: rgba(0, 0, 0, 0.3);
            padding: 10px 20px;
            border-radius: 8px;
            display: inline-block;
            animation: pulse 1s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .form-container {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .form-container input {
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            transition: background 0.3s ease;
        }
        .form-container input:focus {
            background: rgba(255, 255, 255, 0.2);
            outline: none;
        }
        .form-container button {
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-lance {
            background: linear-gradient(45deg, #4CAF50, #66BB6A);
            color: #fff;
        }
        .btn-lance:disabled {
            background: #666;
            cursor: not-allowed;
            opacity: 0.7;
        }
        .btn-acompanhar {
            background: linear-gradient(45deg, #2196F3, #42A5F5);
            color: #fff;
        }
        .btn-voltar {
            background: linear-gradient(45deg, #f44336, #EF5350);
            color: #fff;
        }
        .btn-lance:hover:not(:disabled), .btn-acompanhar:hover, .btn-voltar:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }
        @media (max-width: 480px) {
            .container {
                padding: 20px;
            }
            h2 {
                font-size: 24px;
            }
            .leilao-info p, .status-message, .timer, .historico th, .historico td, .turno-atual {
                font-size: 14px;
            }
            .form-container input, .form-container button {
                font-size: 14px;
                padding: 10px;
            }
            .participantes li {
                font-size: 12px;
                padding: 6px 12px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Leilão: <?= htmlspecialchars($leilao['propriedade']); ?></h2>
        <div class="leilao-info">
            <p><strong>Propriedade:</strong> <span><?= htmlspecialchars($leilao['propriedade']); ?></span></p>
            <p><strong>Lance Mínimo:</strong> <span>R$ <?= number_format($leilao['lance_minimo'], 0, ',', '.'); ?></span></p>
        </div>
        <div class="participantes">
            <h3>Participantes Confirmados (<span id="totalConfirmados"><?= $leilao['total_confirmados']; ?></span>)</h3>
            <ul>
                <?php foreach ($participantes as $participante): ?>
                    <li><?= htmlspecialchars($participante); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="historico">
            <h3>Histórico de Lances</h3>
            <table>
                <thead>
                    <tr>
                        <th>Rodada</th>
                        <th>Jogador</th>
                        <th>Valor</th>
                        <th>Data/Hora</th>
                    </tr>
                </thead>
                <tbody id="historicoLances">
                    <?php if (empty($lances)): ?>
                        <tr><td colspan="4" style="text-align: center;">Nenhum lance registrado.</td></tr>
                    <?php else: ?>
                        <?php foreach ($lances as $lance): ?>
                            <tr>
                                <td><?= $lance['rodada']; ?></td>
                                <td><?= htmlspecialchars($lance['nickname']); ?></td>
                                <td>R$ <?= number_format($lance['valor'], 0, ',', '.'); ?></td>
                                <td><?= date('d/m/Y H:i:s', strtotime($lance['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="status-message <?= $leilao['status'] === 'finalizado' ? 'finalizado' : ($leilao['total_confirmados'] < 2 ? 'waiting' : 'active'); ?>">
            <?php if ($leilao['status'] === 'finalizado'): ?>
                Leilão finalizado!
            <?php elseif ($leilao['total_confirmados'] < 2): ?>
                Aguardando pelo menos 2 jogadores confirmarem...
            <?php else: ?>
                Leilão ativo! Faça seu lance.
            <?php endif; ?>
        </div>
        <div class="turno-atual" id="turnoAtual">
            <?php if ($leilao['status'] === 'ativo' && $leilao['total_confirmados'] >= 2 && $jogador_ativo_nickname): ?>
                Turno atual: <?= htmlspecialchars($jogador_ativo_nickname); ?> (Rodada <?= $leilao['rodada_atual']; ?>/3)
            <?php else: ?>
                Aguardando turno...
            <?php endif; ?>
        </div>
        <?php if ($leilao['status'] === 'ativo' && $leilao['total_confirmados'] >= 2 && $turno_jogador && $turno_jogador['ativo'] && !$turno_jogador['expirou'] && !$turno_jogador['deu_lance']): ?>
            <div class="timer-container">
                <div class="timer" id="timer">30</div>
            </div>
        <?php endif; ?>
        <form id="lanceForm" class="form-container" method="post" action="processar_lance.php">
            <input type="hidden" name="leilao_id" value="<?= $leilao_id; ?>">
            <input type="hidden" name="rodada" value="<?= $leilao['rodada_atual']; ?>" id="rodadaInput">
            <input type="text" id="valorLance" name="valor" placeholder="Digite seu lance (R$)" required>
            <button type="submit" class="btn-lance" id="btnDarLance"
                <?= $leilao['total_confirmados'] < 2 || $leilao['status'] !== 'ativo' || !$turno_jogador || !$turno_jogador['ativo'] || $turno_jogador['expirou'] || $turno_jogador['deu_lance'] ? 'disabled' : ''; ?>>
                Dar Lance
            </button>
            <button type="button" class="btn-acompanhar" onclick="window.location.href='acompanhar_leilao.php?leilao_id=<?= $leilao_id; ?>'">Acompanhar Leilão</button>
            <button type="button" class="btn-voltar" onclick="window.location.href='banco.php'">Voltar</button>
        </form>
    </div>
    <script>
        const leilaoId = <?= $leilao_id; ?>;
        const userId = <?= $userId; ?>;
        const totalConfirmados = <?= $leilao['total_confirmados']; ?>;
        const statusLeilao = '<?= $leilao['status']; ?>';
        let rodadaAtual = <?= $leilao['rodada_atual']; ?>;
        let timeLeft = 30;
        let timerInterval;

        // Formatação do campo de lance
        document.getElementById('valorLance').addEventListener('input', function(e) {
            let value = e.target.value.replace(/[^0-9]/g, '');
            e.target.value = value ? 'R$ ' + parseInt(value).toLocaleString('pt-BR') : '';
        });

        // Função para calcular o tempo restante com base no início do turno
        function calcularTempoRestante(inicioTurno) {
            if (!inicioTurno) return 30;
            const start = new Date(inicioTurno).getTime();
            const now = new Date().getTime();
            const elapsed = (now - start) / 1000; // Tempo decorrido em segundos
            return Math.max(0, 30 - elapsed);
        }

        // Função para atualizar o timer
        function startTimer(inicioTurno) {
            const timerElement = document.getElementById('timer');
            const btnDarLance = document.getElementById('btnDarLance');
            if (!timerElement || !btnDarLance) return;
            timeLeft = calcularTempoRestante(inicioTurno);
            timerElement.textContent = Math.ceil(timeLeft);
            timerInterval = setInterval(() => {
                timeLeft--;
                timerElement.textContent = Math.ceil(timeLeft);
                if (timeLeft <= 0) {
                    clearInterval(timerInterval);
                    btnDarLance.disabled = true;
                    marcarTurnoExpirado();
                }
            }, 1000);
        }

        // Função para marcar turno como expirado
        function marcarTurnoExpirado() {
            fetch('marcar_turno_expirado.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `leilao_id=${leilaoId}&jogador_id=${userId}&rodada=${rodadaAtual}`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'sucesso') {
                        verificarFimTurno();
                    } else {
                        console.error('[ERROR] Erro ao marcar turno como expirado:', data.mensagem);
                    }
                })
                .catch(error => console.error('[ERROR] Erro ao marcar turno expirado:', error));
        }

        // Função para verificar fim do turno e avançar
        function verificarFimTurno() {
            fetch('avancar_turno.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `leilao_id=${leilaoId}&rodada_atual=${rodadaAtual}`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'sucesso') {
                        if (data.finalizado) {
                            document.querySelector('.status-message').classList.remove('waiting', 'active');
                            document.querySelector('.status-message').classList.add('finalizado');
                            document.querySelector('.status-message').textContent = 'Leilão finalizado!';
                            document.getElementById('btnDarLance').disabled = true;
                            clearInterval(timerInterval);
                        } else if (data.nova_rodada) {
                            rodadaAtual = data.rodada_atual; // Atualizar rodada atual
                            document.getElementById('rodadaInput').value = rodadaAtual;
                            atualizarTurno();
                            atualizarHistoricoLances();
                        } else {
                            atualizarTurno();
                            atualizarHistoricoLances();
                        }
                    } else {
                        console.error('[ERROR] Erro ao verificar fim do turno:', data.mensagem);
                    }
                })
                .catch(error => console.error('[ERROR] Erro ao verificar fim do turno:', error));
        }

        // Função para atualizar histórico de lances
        function atualizarHistoricoLances() {
            fetch(`obter_historico_lances.php?leilao_id=${leilaoId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'sucesso') {
                        const historicoElement = document.getElementById('historicoLances');
                        historicoElement.innerHTML = '';
                        if (data.lances.length === 0) {
                            historicoElement.innerHTML = '<tr><td colspan="4" style="text-align: center;">Nenhum lance registrado.</td></tr>';
                        } else {
                            data.lances.forEach(lance => {
                                const tr = document.createElement('tr');
                                tr.innerHTML = `
                                    <td>${lance.rodada}</td>
                                    <td>${lance.nickname}</td>
                                    <td>R$ ${parseInt(lance.valor).toLocaleString('pt-BR')}</td>
                                    <td>${new Date(lance.created_at).toLocaleString('pt-BR')}</td>
                                `;
                                historicoElement.appendChild(tr);
                            });
                        }
                    }
                })
                .catch(error => console.error('[ERROR] Erro ao atualizar histórico de lances:', error));
        }

        // Função para atualizar estado do leilão e turno
        function atualizarEstadoLeilao() {
            fetch(`verificar_leilao.php?leilao_id=${leilaoId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'sucesso') {
                        const totalConfirmadosElement = document.getElementById('totalConfirmados');
                        totalConfirmadosElement.textContent = data.total_confirmados;
                        if (data.status_leilao === 'finalizado') {
                            document.querySelector('.status-message').classList.remove('waiting', 'active');
                            document.querySelector('.status-message').classList.add('finalizado');
                            document.querySelector('.status-message').textContent = 'Leilão finalizado!';
                            document.getElementById('btnDarLance').disabled = true;
                            clearInterval(timerInterval);
                            return;
                        }
                        if (data.total_confirmados >= 2 && data.status_leilao === 'ativo') {
                            document.querySelector('.status-message').classList.remove('waiting');
                            document.querySelector('.status-message').classList.add('active');
                            document.querySelector('.status-message').textContent = 'Leilão ativo! Faça seu lance.';
                            // Atualizar rodada atual
                            if (data.rodada_atual !== rodadaAtual) {
                                rodadaAtual = data.rodada_atual;
                                document.getElementById('rodadaInput').value = rodadaAtual;
                            }
                            atualizarTurno();
                            atualizarHistoricoLances();
                        }
                    }
                })
                .catch(error => console.error('[ERROR] Erro ao verificar leilão:', error));
        }

        // Função para atualizar estado do turno
        function atualizarTurno() {
            fetch(`verificar_turno.php?leilao_id=${leilaoId}&jogador_id=${userId}&rodada=${rodadaAtual}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'sucesso') {
                        const btnDarLance = document.getElementById('btnDarLance');
                        const turnoAtualElement = document.getElementById('turnoAtual');
                        const timerContainer = document.querySelector('.timer-container');
                        turnoAtualElement.textContent = data.jogador_ativo ? `Turno atual: ${data.jogador_ativo} (Rodada ${rodadaAtual}/3)` : 'Aguardando turno...';
                        if (data.turno && data.turno.ativo && !data.turno.expirou && !data.turno.deu_lance) {
                            btnDarLance.disabled = false;
                            if (!timerContainer) {
                                const container = document.createElement('div');
                                container.className = 'timer-container';
                                const timer = document.createElement('div');
                                timer.className = 'timer';
                                timer.id = 'timer';
                                timer.textContent = '30';
                                container.appendChild(timer);
                                btnDarLance.parentNode.insertBefore(container, btnDarLance);
                            }
                            if (!timerInterval) {
                                startTimer(data.turno.inicio_turno);
                            }
                        } else {
                            btnDarLance.disabled = true;
                            if (timerContainer) {
                                timerContainer.remove();
                            }
                            clearInterval(timerInterval);
                            timerInterval = null;
                        }
                    }
                })
                .catch(error => console.error('[ERROR] Erro ao verificar turno:', error));
        }

        // Enviar formulário de lance
        document.getElementById('lanceForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            fetch('processar_lance.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'sucesso') {
                        clearInterval(timerInterval);
                        timerInterval = null;
                        verificarFimTurno();
                    } else {
                        alert(data.mensagem);
                    }
                })
                .catch(error => console.error('[ERROR] Erro ao processar lance:', error));
        });

        // Iniciar verificação em tempo real
        if (statusLeilao === 'ativo') {
            setInterval(atualizarEstadoLeilao, 2000);
            if (totalConfirmados >= 2 && turno_jogador && turno_jogador.ativo && !turno_jogador.expirou && !turno_jogador.deu_lance) {
                startTimer(turno_jogador.inicio_turno);
            }
        }
    </script>
</body>
</html>