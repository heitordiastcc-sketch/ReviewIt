<?php

  // if (isset($_POST['submit'])) {
  //  print_r('Email: ' . $_POST['email']);
  //  print_r('<br>');
  //  print_r('Senha: ' . $_POST['password']);
  //}

  include_once('../PHP/conexao.php');

  // Only process form if submitted via POST and required fields are set
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email']) && isset($_POST['password'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // You may want to hash the password here for security
    // $password = password_hash($password, PASSWORD_DEFAULT);

    // Set default values for other fields
    $nickname = 'User_name';
    $imagem = "E'x1A2B3C'"; // If this is a hex string, keep as is; otherwise, adjust as needed
    $biografia = '...';
    $data = date('Y-m-d');

    // Prepare the SQL query, making sure all values are present
    $query = "INSERT INTO usuario(Email_User, Password_User, Nickname, Imagem, Biografia, Data) VALUES ('$email', '$password', '$nickname', $imagem, '$biografia', '$data')";
    $result = pg_query($conn, $query);

    if (!$result) {
      echo '<div style="color:red; text-align:center;">Erro ao registrar usuário: ' . pg_last_error($conn) . '</div>';
    }
  }
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ReviewIt - Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="/JS/registro.js"></script>
  <link rel="shortcut icon" href="../Imagens/ReviewIT_logoicon.png" type="image/x-icon">
  <style>
    body {
      background-color: #0F0F0F;
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .login-container {
      background-color: #1A1A1A;
      border-radius: 12px;
      overflow: hidden;
      max-width: 90%;
      width: 100%;
      align-items: center;
      justify-content: center;
    }

    .login-img {
      background-color: #0F0F0F;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 10px;
    }

    .login-form {
      padding: 200px;
      color: white;
    }
  </style>
</head>

<body>
  <div class="login-container row g-0">
    <!-- Coluna da imagem -->
    <div class="col-md-6 login-img">
      <img src="../Imagens/MovieNight.png" alt="Logo" class="img-fluid" style="max-width: 80%; height: auto;">
    </div>

    <!-- Coluna do login -->
    <div class="col-md-6 login-form">
      <h1 class="h3 mb-5 fw-normal text-center">Cadastro</h1>

      <form action="registro.php" method="POST">
        <div class="form-floating mb-4">
          <input type="email" name="email" class="form-control" id="email" placeholder="name@example.com" required>
          <label for="floatingInput">Email address</label>
        </div>

        <div class="form-floating mb-5">
          <input type="password" name="password" class="form-control" id="floatingPassword" placeholder="Password" required>
          <label for="floatingPassword">Password</label>
        </div>

        <input class="btn btn-primary w-100 py-2" type="submit" name="submit" id="submit">Registrar</input>
        <p class="mt-5 mb-3 text-body-secondary text-center">© 2025</p>
      </form>
    </div>
  </div>
</body>

</html>
