<?php
// db.php - Arquivo de configuração e conexão com o banco de dados

// --- ATENÇÃO: Altere as informações abaixo com as suas credenciais ---
define('DB_HOST', 'localhost');      // Endereço do servidor MySQL
define('DB_USER', 'root');           // Seu usuário do MySQL (padrão 'root' em XAMPP)
define('DB_PASS', 'Mwm10401#');               // Sua senha do MySQL (padrão vazio em XAMPP)
define('DB_NAME', 'platforms');  // Nome do banco de dados criado

// Tenta estabelecer a conexão
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Define o charset da conexão para evitar problemas com acentuação
mysqli_set_charset($conn, "utf8mb4");

// Verifica se ocorreu algum erro na conexão
if ($conn->connect_error) {
    // Se houver erro, encerra a execução e exibe uma mensagem
    die("Erro de conexão com o banco de dados: " . $conn->connect_error);
}
?>