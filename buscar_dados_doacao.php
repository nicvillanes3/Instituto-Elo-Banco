
<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

function responder($status, $dados)
{
    http_response_code($status);

    echo json_encode(
        $dados,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

// ==========================================
// VERIFICAR LOGIN
// ==========================================

if (empty($_SESSION['usuario_id'])) {
    responder(401, [
        'sucesso' => false,
        'mensagem' => 'Faça login para consultar esta doação.'
    ]);
}

// ==========================================
// VALIDAR ID
// ==========================================

$doacaoId = filter_input(INPUT_GET, 'doacao_id', FILTER_VALIDATE_INT);

if (!$doacaoId || $doacaoId <= 0) {
    responder(400, [
        'sucesso' => false,
        'mensagem' => 'Identificador da doação inválido.'
    ]);
}

// ==========================================
// CONEXÃO
// ==========================================

require_once __DIR__ . '/conexao.php';

try {

    // ==========================================
    // BUSCAR DOAÇÃO, PROJETO E APOIADORA
    // ==========================================

    $sql = "SELECT
                d.*,

                d.id AS doacao_id,
                d.valor AS valor_doacao,
                d.metodo_pagamento AS metodo_pagamento,
                d.status AS status_doacao,

                p.id AS projeto_id,
                p.titulo AS projeto_titulo,
                p.imagem AS projeto_imagem,

                u.nome AS apoiador_nome

            FROM doacoes d

            INNER JOIN projetos p
                ON p.id = d.projeto_id

            INNER JOIN usuarios u
                ON u.id = d.usuario_id

            WHERE d.id = :doacao_id
              AND d.usuario_id = :usuario_id

            LIMIT 1";

    $consulta = $pdo->prepare($sql);

    $consulta->execute([
        ':doacao_id' => $doacaoId,
        ':usuario_id' => (int) $_SESSION['usuario_id']
    ]);

    $doacao = $consulta->fetch(PDO::FETCH_ASSOC);

    // ==========================================
    // VERIFICAR SE EXISTE
    // ==========================================

    if (!$doacao) {
        responder(404, [
            'sucesso' => false,
            'mensagem' => 'Doação não encontrada.'
        ]);
    }

    // ==========================================
    // DATA DA DOAÇÃO
    // ==========================================

    $dataDoacao =
        $doacao['data_doacao']
        ?? $doacao['criado_em']
        ?? $doacao['data']
        ?? null;

    // ==========================================
    // CALCULAR VENCIMENTO
    // ==========================================

    $vencimento = null;

    if (!empty($dataDoacao)) {
        try {
            $data = new DateTime($dataDoacao);

            // Boleto demonstrativo: vencimento em 3 dias
            $data->modify('+3 days');

            $vencimento = $data->format('Y-m-d');
        } catch (Exception $erroData) {
            $vencimento = null;
        }
    }

    // ==========================================
    // NOME DA APOIADORA
    // ==========================================

    $nomeApoiador = $doacao['apoiador_nome'] ?? 'Apoiadora Elo';

    if (
        isset($doacao['anonimato']) &&
        (int) $doacao['anonimato'] === 1
    ) {
        $nomeApoiador = 'Apoiadora anônima';
    }

    // ==========================================
    // ORGANIZAR RETORNO
    // ==========================================

    $dadosDoacao = [
        'doacao_id' => (int) $doacao['doacao_id'],

        'valor' => (float) $doacao['valor_doacao'],

        'metodo_pagamento' => $doacao['metodo_pagamento'],

        'status' => $doacao['status_doacao'],

        'projeto_id' => (int) $doacao['projeto_id'],

        'projeto_titulo' => $doacao['projeto_titulo'],

        'projeto_imagem' => $doacao['projeto_imagem'] ?? '',

        'imagem' => $doacao['projeto_imagem'] ?? '',

        'apoiador' => $nomeApoiador,

        'apoiador_nome' => $nomeApoiador,

        'nome_usuario' => $nomeApoiador,

        'data_doacao' => $dataDoacao,

        'criado_em' => $dataDoacao,

        'vencimento' => $vencimento
    ];

    // ==========================================
    // RESPONDER
    // ==========================================

    responder(200, [
        'sucesso' => true,
        'doacao' => $dadosDoacao
    ]);

} catch (PDOException $erro) {

    error_log(
        'Erro ao consultar doação: ' . $erro->getMessage()
    );

    responder(500, [
        'sucesso' => false,
        'mensagem' => 'Não foi possível carregar os dados da doação.'
    ]);

} catch (Throwable $erro) {

    error_log(
        'Erro inesperado ao consultar doação: ' . $erro->getMessage()
    );

    responder(500, [
        'sucesso' => false,
        'mensagem' => 'Ocorreu um erro ao consultar a doação.'
    ]);
}
