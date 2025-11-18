<?php
    if(!isset($_SESSION)) session_start();
    
    if(!isset($_SESSION['id'])) {
        die("Acesso negado. Por favor, faça login.<p><a href=\"../Pages/cadastro.php\">Ir para a página de login</a></p>");
    }

    // Se o ID da sessão estiver definido, mas o nickname não estiver (ou estiver vazio),
    // tenta buscá-lo do banco de dados. Isso adiciona robustez à sessão.
    if (isset($_SESSION['id']) && (!isset($_SESSION['nickname']) || empty($_SESSION['nickname']))) {
        // Inclui a conexão com o banco de dados.
        // Assumimos que conexao.php está no mesmo diretório que protect.php.
        include_once('conexao.php'); 
        $user_id = $_SESSION['id'];
        $query_nickname = "SELECT Nickname FROM Usuario WHERE ID_User = ?";
        $stmt_nickname = mysqli_prepare($conn, $query_nickname);
        mysqli_stmt_bind_param($stmt_nickname, "i", $user_id);
        mysqli_stmt_execute($stmt_nickname);
        $result_nickname = mysqli_stmt_get_result($stmt_nickname);

        if ($result_nickname && mysqli_num_rows($result_nickname) > 0) {
            $user_data_nickname = mysqli_fetch_assoc($result_nickname);
            $_SESSION['nickname'] = $user_data_nickname['Nickname'];
        }
    }
?>