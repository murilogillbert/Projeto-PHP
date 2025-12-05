<?php
// back/api/finance.php
// Endpoint simples para o painel financeiro.
// Ajuste se necessário; esse arquivo assume que db.php está em ../data/db.php

// garantir saída JSON mesmo em erros
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Ajuste do require_once: use ../data/db.php (com a barra)
$possible = __DIR__ . '/../data/db.php';
if (!file_exists($possible)) {
    // resposta JSON clara se o arquivo não existe (evita HTML de warning)
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => "db.php não encontrado em: $possible"], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once $possible;

// Função utilitária
function json_response($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// transformar notices/warnings em exceções durante a execução deste script
set_error_handler(function($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

try {
    $action = $_GET['action'] ?? null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // tentar parsear JSON do body (compatível com fetch JSON)
        $body = json_decode(file_get_contents('php://input'), true);
        if ($body === null && !empty($_POST)) {
            $body = $_POST;
        }
        // permitir action via query string também
        $action = $action ?? ($body['action'] ?? $body['acao'] ?? null);
    }

    if ($action === 'list' || ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === null)) {
        // listar transações
        $sql = "SELECT 
                    t.id_transacao,
                    t.descricao,
                    t.valor,
                    t.tipo_transacao,
                    DATE_FORMAT(t.data_transacao, '%Y-%m-%d') AS data_transacao,
                    t.data_registro,
                    t.id_categoria,
                    c.nome_categoria,
                    t.forma_pagamento,
                    t.status_transacao,
                    t.observacoes
                FROM transacoes t
                LEFT JOIN categorias c ON c.id_categoria = t.id_categoria
                ORDER BY t.data_transacao DESC, t.id_transacao DESC";
        $rows = pdo_fetch_all($sql);

        // resumo
        $total_creditos = 0.0;
        $total_debitos  = 0.0;
        foreach ($rows as $r) {
            $v = (float)$r['valor'];
            if (isset($r['tipo_transacao']) && $r['tipo_transacao'] === 'credito') $total_creditos += $v;
            else $total_debitos += $v;
        }
        $resumo = [
            'saldo' => $total_creditos - $total_debitos,
            'total_creditos' => $total_creditos,
            'total_debitos' => $total_debitos,
            'quantidade' => count($rows)
        ];

        json_response(['success' => true, 'transacoes' => $rows, 'resumo' => $resumo]);
    }

    if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $payload = json_decode(file_get_contents('php://input'), true);
        if (!is_array($payload)) json_response(['success'=>false,'message'=>'Payload inválido (JSON esperado)'],400);

        $descricao = trim($payload['descricao'] ?? '');
        $valor = isset($payload['valor']) ? (float)$payload['valor'] : null;
        $tipo_transacao = trim($payload['tipo_transacao'] ?? '');
        $data_transacao = trim($payload['data_transacao'] ?? '');
        $id_categoria = isset($payload['id_categoria']) && $payload['id_categoria'] !== '' ? (int)$payload['id_categoria'] : null;
        $forma_pagamento = $payload['forma_pagamento'] ?? 'dinheiro';
        $status_transacao = $payload['status_transacao'] ?? 'pendente';
        $observacoes = $payload['observacoes'] ?? '';

        if ($descricao === '' || $valor === null || $valor <= 0 || ($tipo_transacao !== 'credito' && $tipo_transacao !== 'debito') || $data_transacao === '') {
            json_response(['success' => false, 'message' => 'Dados obrigatórios faltando ou inválidos.'], 400);
        }

        if (!empty($payload['id_transacao'])) {
            $id = (int)$payload['id_transacao'];
            $sql = "UPDATE transacoes SET 
                        descricao = :descricao,
                        valor = :valor,
                        tipo_transacao = :tipo_transacao,
                        data_transacao = :data_transacao,
                        id_categoria = :id_categoria,
                        forma_pagamento = :forma_pagamento,
                        status_transacao = :status_transacao,
                        observacoes = :observacoes
                    WHERE id_transacao = :id_transacao";
            $params = [
                ':descricao' => $descricao,
                ':valor' => $valor,
                ':tipo_transacao' => $tipo_transacao,
                ':data_transacao' => $data_transacao,
                ':id_categoria' => $id_categoria,
                ':forma_pagamento' => $forma_pagamento,
                ':status_transacao' => $status_transacao,
                ':observacoes' => $observacoes,
                ':id_transacao' => $id
            ];
            pdo_exec($sql, $params);
            json_response(['success' => true, 'message' => 'Transação atualizada.']);
        }

        $sql = "INSERT INTO transacoes (descricao, valor, tipo_transacao, data_transacao, id_categoria, forma_pagamento, status_transacao, observacoes)
                VALUES (:descricao, :valor, :tipo_transacao, :data_transacao, :id_categoria, :forma_pagamento, :status_transacao, :observacoes)";
        $params = [
            ':descricao' => $descricao,
            ':valor' => $valor,
            ':tipo_transacao' => $tipo_transacao,
            ':data_transacao' => $data_transacao,
            ':id_categoria' => $id_categoria,
            ':forma_pagamento' => $forma_pagamento,
            ':status_transacao' => $status_transacao,
            ':observacoes' => $observacoes
        ];
        $newId = pdo_insert_and_get_id($sql, $params);
        json_response(['success' => true, 'id_transacao' => $newId]);
    }

    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $payload = json_decode(file_get_contents('php://input'), true);
        $id = isset($payload['id_transacao']) ? (int)$payload['id_transacao'] : 0;
        if ($id <= 0) json_response(['success'=>false,'message'=>'id_transacao inválido.'],400);
        pdo_exec("DELETE FROM transacoes WHERE id_transacao = :id", [':id' => $id]);
        json_response(['success'=>true,'message'=>'Transação removida.']);
    }

    json_response(['success' => false, 'message' => 'Ação inválida ou não informada.'], 400);

} catch (Throwable $e) {
    // Em produção registre o erro em log ao invés de expor a mensagem completa
    json_response(['success' => false, 'message' => 'Erro no servidor: ' . $e->getMessage()], 500);
}
