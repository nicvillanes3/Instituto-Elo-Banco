
<?php
session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function responder($status, $dados)
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['usuario_id'])) {
    responder(401, [
        'sucesso' => false,
        'mensagem' => 'Faça login para favoritar projetos.',
        'login' => false
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, [
        'sucesso' => false,
        'mensagem' => 'Método não permitido.'
    ]);
}

require_once __DIR__ . '/conexao.php';

// Aceita JSON e formulário normal
$conteudo = file_get_contents('php://input');
$dados = json_decode($conteudo, true);

if (!is_array($dados)) {
    $dados = $_POST;
}

$projeto_id = filter_var(
    $dados['projeto_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$projeto_id || $projeto_id <= 0) {
    responder(400, [
        'sucesso' => false,
        'mensagem' => 'ID do projeto inválido.'
    ]);
}

try {

    $usuario_id = (int) $_SESSION['usuario_id'];

    // Verifica se o projeto existe
    $consulta = $pdo->prepare(
        "SELECT id FROM projetos WHERE id = ? LIMIT 1"
    );

    $consulta->execute([$projeto_id]);

    if (!$consulta->fetch(PDO::FETCH_ASSOC)) {
        responder(404, [
            'sucesso' => false,
            'mensagem' => 'Projeto não encontrado.'
        ]);
    }

    // Verifica se já está favoritado
    $consulta = $pdo->prepare(
        "SELECT id FROM favoritos
         WHERE usuario_id = ?
         AND projeto_id = ?
         LIMIT 1"
    );

    $consulta->execute([
        $usuario_id,
        $projeto_id
    ]);

    $favorito = $consulta->fetch(PDO::FETCH_ASSOC);

    if ($favorito) {

        // REMOVE
        $consulta = $pdo->prepare(
            "DELETE FROM favoritos
             WHERE usuario_id = ?
             AND projeto_id = ?"
        );

        $consulta->execute([
            $usuario_id,
            $projeto_id
        ]);

        responder(200, [
            'sucesso' => true,
            'favoritado' => false,
            'mensagem' => 'Projeto removido dos favoritos.'
        ]);

    } else {

        // ADICIONA
        $consulta = $pdo->prepare(
            "INSERT INTO favoritos (usuario_id, projeto_id)
             VALUES (?, ?)"
        );

        $consulta->execute([
            $usuario_id,
            $projeto_id
        ]);

        responder(200, [
            'sucesso' => true,
            'favoritado' => true,
            'mensagem' => 'Projeto adicionado aos favoritos.'
        ]);
    }

} catch (PDOException $e) {

    error_log(
        'Erro ao alternar favorito: ' . $e->getMessage()
    );

    responder(500, [
        'sucesso' => false,
        'mensagem' => 'Erro ao atualizar o favorito no banco de dados.'
    ]);
}
