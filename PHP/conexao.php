<?php

// Configurações de conexão
$servername = 'localhost';
$username = 'root'; // Usuário padrão do XAMPP
$password = ''; // Senha padrão do XAMPP é vazia
$dbname = 'reviewit'; // Nome do banco de dados em minúsculas por convenção

// Conectando ao MySQL com MySQLi
$conn = mysqli_connect($servername, $username, $password, $dbname);

// Checando a conexão
if (!$conn) {
    die("Erro de conexão: " . mysqli_connect_error());
}

// Define o charset para UTF-8 para evitar problemas com acentuação
mysqli_set_charset($conn, "utf8");

?>