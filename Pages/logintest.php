<?php

    //print_r($_REQUEST);  
    if(isset($_POST['submit']) && !empty($_POST['email']) && !empty($_POST['password'])){
        
        include_once('../PHP/conexao.php');
        print_r('<br>');

        $email = $_POST['email'];
        $password = $_POST['password'];
        
        $sql = "SELECT * FROM Usuario WHERE Email_User = '$email' AND Password_User = '$password'";
        $result = $conn->query($sql);
        print_r($sql);
        print_r('<br>');
        print_r($result);
  
    }
?>