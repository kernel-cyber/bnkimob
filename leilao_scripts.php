<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['propriedade_id']) && isset($_POST['lance_minimo'])) {
        // Código para iniciar leilão
        $propriedadeId = $_POST['propriedade_id'];
        $lanceMinimo = $_POST['lance_minimo'];
        if (!empty($propriedadeId) && !empty($lanceMinimo)) {
            $sqlPropriedadeInfo = "SELECT nome_propriedade FROM conjunto WHERE id = ?";
            $stmtPropriedadeInfo = $conn->prepare($sqlPropriedadeInfo);
            if (!$stmtPropriedadeInfo) {
                die('Erro ao preparar a consulta: ' . $conn->error);
            }
            $stmtPropriedadeInfo->bind_param("i", $propriedadeId);
            $stmtPropriedadeInfo->execute();
            $resultPropriedadeInfo = $stmtPropriedadeInfo->get_result();

            if ($resultPropriedadeInfo->num_rows > 0) {
                $propriedadeInfo = $resultPropriedadeInfo->fetch_assoc();
                $nomePropriedade = $propriedadeInfo['nome_propriedade'];

                $sqlInserirLeilao = "INSERT INTO leiloes (propriedade, lance_minimo, jogador_id, lance_atual, status, rodada_atual) VALUES (?, ?, ?, 0, 'ativo', 1)";
                $stmtInserirLeilao = $conn->prepare($sqlInserirLeilao);
                if ($stmtInserirLeilao === false) {
                    die('Erro ao preparar a consulta de inserção de leilão: ' . $conn->error);
                }

                $stmtInserirLeilao->bind_param("sdi", $nomePropriedade, $lanceMinimo, $userId);
                $stmtInserirLeilao->execute();

                $mensagem = "Leilão iniciado com sucesso!";
                enviarNotificacaoParaTodos("Um novo leilão foi iniciado! Participe agora.", 'info');
            } else {
                $mensagem = "Erro ao recuperar informações da propriedade.";
            }
        } else {
            $mensagem = "Por favor, insira o lance mínimo.";
        }
    }

    if (isset($_POST['lance'])) {
        // Código para fazer lance
        $novoLance = $_POST['lance'];
        $sqlLeilaoAtivo = "SELECT * FROM leiloes WHERE status = 'ativo' ORDER BY id DESC LIMIT 1";
        $resultLeilaoAtivo = $conn->query($sqlLeilaoAtivo);
        $leilao = $resultLeilaoAtivo->fetch_assoc();
        
        if ($leilao && $userId != $leilao['jogador_id']) {
            $lanceMinimo = $leilao['lance_minimo'];
            $leilaoId = $leilao['id'];

            $sqlVerificarLance = "SELECT * FROM lances WHERE leilao_id = ? AND jogador_id = ? AND rodada = ?";
            $stmtVerificarLance = $conn->prepare($sqlVerificarLance);
            if (!$stmtVerificarLance) {
                die('Erro ao preparar a consulta de verificação de lance: ' . $conn->error);
            }
            $stmtVerificarLance->bind_param("iii", $leilaoId, $userId, $leilao['rodada_atual']);
            $stmtVerificarLance->execute();
            $resultVerificarLance = $stmtVerificarLance->get_result();

            if ($resultVerificarLance->num_rows == 0) {
                if ($leilao['rodada_atual'] >= 1 && $leilao['rodada_atual'] <= 3) {
                    $rodadaAnterior = $leilao['rodada_atual'] - 1;
                    $sqlMaiorLanceRodadaAnterior = "SELECT MAX(valor) AS maior_lance FROM lances WHERE leilao_id = ? AND rodada = ?";
                    $stmtMaiorLanceRodadaAnterior = $conn->prepare($sqlMaiorLanceRodadaAnterior);
                    if (!$stmtMaiorLanceRodadaAnterior) {
                        die('Erro ao preparar a consulta para obter o maior lance da rodada anterior: ' . $conn->error);
                    }
                    $stmtMaiorLanceRodadaAnterior->bind_param("ii", $leilaoId, $rodadaAnterior);
                    $stmtMaiorLanceRodadaAnterior->execute();
                    $resultMaiorLanceRodadaAnterior = $stmtMaiorLanceRodadaAnterior->get_result();
                    $maiorLanceRodadaAnterior = $resultMaiorLanceRodadaAnterior->fetch_assoc()['maior_lance'];

                    if ($novoLance >= $lanceMinimo && $novoLance > $maiorLanceRodadaAnterior) {
                        $sqlInserirLance = "INSERT INTO lances (leilao_id, jogador_id, valor, rodada) VALUES (?, ?, ?, ?)";
                        $stmtInserirLance = $conn->prepare($sqlInserirLance);
                        if (!$stmtInserirLance) {
                            die('Erro ao preparar a consulta de inserção de lance: ' . $conn->error);
                        }
                        $stmtInserirLance->bind_param("iidi", $leilaoId, $userId, $novoLance, $leilao['rodada_atual']);
                        $stmtInserirLance->execute();

                        // Atualizar lance atual no leilão
                        $sqlAtualizarLance = "UPDATE leiloes SET lance_atual = ? WHERE id = ?";
                        $stmtAtualizarLance = $conn->prepare($sqlAtualizarLance);
                        if (!$stmtAtualizarLance) {
                            die('Erro ao preparar a consulta para atualizar o lance atual: ' . $conn->error);
                        }
                        $stmtAtualizarLance->bind_param("di", $novoLance, $leilaoId);
                        $stmtAtualizarLance->execute();

                        $mensagem = "Lance realizado com sucesso!";
                    } else {
                        $mensagem = "O lance deve ser maior que o lance mínimo e o maior lance da rodada anterior.";
                    }
                } else {
                    $mensagem = "A rodada atual não está dentro do intervalo válido (1 a 3).";
                }
            } else {
                $mensagem = "Você já deu um lance nesta rodada.";
            }
        } else {
            $mensagem = "Você não pode dar lances no leilão que iniciou ou o leilão não foi encontrado.";
        }
    }

    if (isset($_POST['leilao_id'])) {
        // Código para encerrar leilão
        $leilaoId = $_POST['leilao_id'];
        $sqlGanhador = "SELECT jogador_id, valor FROM lances WHERE leilao_id = ? ORDER BY valor DESC LIMIT 1";
        $stmtGanhador = $conn->prepare($sqlGanhador);
        if (!$stmtGanhador) {
            die('Erro ao preparar a consulta para encontrar o ganhador: ' . $conn->error);
        }
        $stmtGanhador->bind_param("i", $leilaoId);
        $stmtGanhador->execute();
        $resultGanhador = $stmtGanhador->get_result();

        if ($resultGanhador->num_rows > 0) {
            $ganhador = $resultGanhador->fetch_assoc();
            $jogadorVencedorId = $ganhador['jogador_id'];
            $valorVencedor = $ganhador['valor'];

            $sqlEncerrarLeilao = "UPDATE leiloes SET status = 'encerrado', jogador_vencedor_id = ?, valor_vencedor = ? WHERE id = ?";
            $stmtEncerrarLeilao = $conn->prepare($sqlEncerrarLeilao);
            if (!$stmtEncerrarLeilao) {
                die('Erro ao preparar a consulta para encerrar o leilão: ' . $conn->error);
            }
            $stmtEncerrarLeilao->bind_param("iid", $jogadorVencedorId, $valorVencedor, $leilaoId);
            $stmtEncerrarLeilao->execute();

            $mensagem = "Leilão encerrado! Vencedor: " . $jogadorVencedorId . " com lance de " . $valorVencedor;

            // Notificar todos os usuários sobre o encerramento do leilão
            enviarNotificacaoParaTodos("O leilão foi encerrado! Vencedor: " . $jogadorVencedorId . " com lance de " . $valorVencedor, 'info');
        } else {
            $mensagem = "Erro ao encontrar o ganhador do leilão.";
        }
    }
}

// Função para enviar notificações a todos os usuários
function enviarNotificacaoParaTodos($mensagem, $tipo) {
    global $conn;
    $sqlUsuarios = "SELECT id FROM users";
    $resultUsuarios = $conn->query($sqlUsuarios);

    if ($resultUsuarios === false) {
        die('Erro ao consultar usuários: ' . $conn->error);
    }

    while ($usuario = $resultUsuarios->fetch_assoc()) {
        $userId = $usuario['id'];
        $sql = "INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            die('Erro ao preparar consulta de notificação: ' . $conn->error);
        }
        $stmt->bind_param("iss", $userId, $mensagem, $tipo);
        $stmt->execute();
    }
}

header('Location: leilao.php');
exit;
?>
