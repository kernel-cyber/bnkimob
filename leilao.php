<?php
session_start();
require_once 'db_connection.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    error_log("[ERROR] Usuário não autenticado em leilao.php, redirecionando para login.php");
    header('Location: login.php');
    exit;
}

$user_id = intval($_SESSION['user_id']);
error_log("[DEBUG] Usuário autenticado em leilao.php, user_id: $user_id");

// Buscar propriedades do banco de dados
$result = $conn->query("SELECT nome_propriedade FROM conjunto");

$propriedades = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $propriedades[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Iniciar Leilão - Banco Imobiliário</title>
    <link rel="stylesheet" href="leilao.css">
</head>
    <script src="leilao.js" defer></script>
<body>
    <header>
        <h1>Iniciar Leilão</h1>
    </header>

    <div class="container">
        <form id="formLeilao">
            <label for="propriedade">Propriedade:</label>
            <select name="propriedade" id="propriedade" required>
                <option value="">Selecione uma propriedade</option>
                <?php foreach ($propriedades as $propriedade): ?>
                    <option value="<?php echo htmlspecialchars($propriedade['nome_propriedade']); ?>">
                        <?php echo htmlspecialchars($propriedade['nome_propriedade']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="lance_minimo">Lance Mínimo:</label>
            <input type="text" name="lance_minimo" id="lance_minimo" required placeholder="R$ 10.000">

            <input type="hidden" name="jogador_id" id="jogador_id" value="<?php echo htmlspecialchars($user_id); ?>">

            <button type="submit">Iniciar Leilão</button>
            <div id="mensagem"></div>
        </form>
    </div>
</body>
</html>