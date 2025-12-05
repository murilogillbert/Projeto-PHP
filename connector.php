<?php
// conexao.php
$host = 'localhost';
$dbname = 'app_db';
$username = 'dev_user';
$password = 'devpassword';
$port = '3333';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;port=$port;charset=utf8mb4", 
                   $username, 
                   $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Conectado com sucesso!";
} catch(PDOException $e) {
    echo "Erro na conexão: " . $e->getMessage();
}

phpinfo();

