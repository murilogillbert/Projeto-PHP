<?php
// db.php
// Conector PDO simples para uso em APIs.
// Lê variáveis de ambiente, com fallback para os valores fornecidos.

$DB_HOST = getenv('DB_HOST') ?: '127.0.0.1';
$DB_PORT = getenv('DB_PORT') ?: '3333';         // mapeamento "3333:3306"
$DB_NAME = getenv('DB_NAME') ?: 'app_db';
$DB_USER = getenv('DB_USER') ?: 'dev_user';
$DB_PASS = getenv('DB_PASS') ?: 'devpassword';
$DB_CHARSET = getenv('DB_CHARSET') ?: 'utf8mb4';

// Retorna uma instância PDO (singleton por request)
function get_pdo(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    global $DB_HOST, $DB_PORT, $DB_NAME, $DB_USER, $DB_PASS, $DB_CHARSET;

    $dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset={$DB_CHARSET}";

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // lança exceções
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // arrays associativos
        PDO::ATTR_EMULATE_PREPARES   => false,                  // usar prepared statements reais
        // PDO::ATTR_PERSISTENT => true, // habilite se desejar conexões persistentes (opcional)
    ];

    try {
        $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        // Em APIs, é comum registrar o erro e retornar uma resposta amigável.
        // Aqui lançamos exceção para ser capturada pelo chamador.
        throw new RuntimeException('Erro ao conectar ao banco de dados: ' . $e->getMessage());
    }
}

// Executa uma query (SELECT) e retorna todas as linhas
function pdo_fetch_all(string $sql, array $params = []): array {
    $stmt = get_pdo()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Executa uma query (SELECT) e retorna apenas a primeira linha (ou null)
function pdo_fetch(string $sql, array $params = []): ?array {
    $stmt = get_pdo()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

// Executa uma query que modifica dados (INSERT/UPDATE/DELETE).
// Retorna número de linhas afetadas.
function pdo_exec(string $sql, array $params = []): int {
    $stmt = get_pdo()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

// Executa um INSERT e retorna o lastInsertId (string) ou null se falhar.
function pdo_insert_and_get_id(string $sql, array $params = []): ?string {
    $pdo = get_pdo();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $id = $pdo->lastInsertId();
    return $id === '0' ? null : $id;
}
