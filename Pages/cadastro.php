<?php
  session_start();
  include_once('../PHP/conexao.php');

  $error_message = '';

  // Only process form if submitted via POST and required fields are set
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email']) && isset($_POST['password']) && isset($_POST['nome'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $nome = mysqli_real_escape_string($conn, $_POST['nome']);
    $password = $_POST['password']; // We will hash this, no need to escape for the hash function.

    // 1. Check if email or nickname already exists
    $check_query = "SELECT ID_User FROM Usuario WHERE Email_User = ? OR Nickname = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, "ss", $email, $nome);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);

    if (mysqli_num_rows($check_result) > 0) {
        $error_message = "Email ou nome de usuário já cadastrado. Por favor, escolha outros.";
    } else {
        // 2. Hash the password for security
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // 3. Set default values
        $biografia = 'Nenhuma biografia adicionada.';
        $data = date('Y-m-d');
        
        // 4. Read and prepare the default image
        $image_path = '../Imagens/default-avatar.jpg';
        $image_data = file_get_contents($image_path);

        // 5. Prepare the SQL query with prepared statements to prevent SQL injection
        $query = "INSERT INTO Usuario(Email_User, Password_User, Nickname, Imagem, Biografia, Data) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        // 's' for string, 'b' for blob. MySQLi sends blobs as strings.
        mysqli_stmt_bind_param($stmt, "ssssss", $email, $hashed_password, $nome, $image_data, $biografia, $data);
        $result = mysqli_stmt_execute($stmt);

        if ($result) {
            // 6. Get the new user's ID
            $user_id = mysqli_insert_id($conn);
            // 7. Start the session and store user info
            $_SESSION['id'] = $user_id;
            $_SESSION['nickname'] = $nome;
            header('Location: ../HomePage/home.php');
            exit();
        } else {
            // Display a generic error if insertion fails for other reasons
            $error_message = 'Erro ao registrar usuário. Tente novamente.';
            // For debugging: error_log('PostgreSQL Error: ' . pg_last_error($conn));
        }
    }
  }
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ReviewIt</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Itim&family=League+Spartan:wght@100..900&family=Lilita+One&family=Pacifico&family=Rubik+Wet+Paint&family=Tiny5&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-LN+7fdVzj6u52u30Kp6M/trliBMCMKTyK833zpbD+pXdCLuTusPj697FH4R/5mcr" crossorigin="anonymous">
    <link rel="shortcut icon" href="../Imagens/ReviewIT_logoicon.png" type="image/x-icon">
    <link rel="stylesheet" href="../CSS/cadastro.css">    

</head>

<body>
    <div class="container d-flex justify-content-center align-items-center min-vh-100">
        <div class="row rounded-3 shadow-lg p-3 box-area">
            <div class="col-12 col-md-6 rounded-4 d-flex justify-content-center align-items-center flex-column left-box mb-3 mb-md-0" style="background: #896edbff;">
                <div class="featured-image">
                    <img src="../Imagens/cadastro.png" class="img-fluid" style="width: 250px;">
                </div>
                <h2 class="mt-3" style="color: white;">Seja Bem-Vindo!</h2>
                <p class="text-center" style="color: white;">Caso já tenha uma conta, faça seu registro!</p>
                <a href="login.php" class="btn btn-outline-light mt-3">Login</a>
            </div>
            <div class="col-12 col-md-6 right-box">
                <div class="row align-items-center">
                    <div class="header-text mb-4">
                        <h2 class="text-center" style="color: #896edbff;">Cadastro</h2>
                        <p class="text-center" style="color: #896edbff;">Entre com suas informações pessoais</p>
                    </div>
                    <form action="cadastro.php" method="POST">
                        <?php if (!empty($error_message)): ?>
                            <div class="alert alert-danger" role="alert" style="padding: 0.5rem; margin-bottom: 1rem;">
                                <?php echo htmlspecialchars($error_message); ?>
                            </div>
                        <?php endif; ?>
                        <div class="input-group mb-3">
                            <input type="email" name="email" class="form-control form-control-lg bg-light fs-6" id="email" placeholder="Email" aria-label="Email" required>
                        </div>
                        <div class="input-group mb-3">
                            <input type="text" name="nome" class="form-control form-control-lg bg-light fs-6" placeholder="Usuário" aria-label="Usuário" required>
                        </div>
                        <div class="input-group mb-3">
                            <input type="password" name="password" class="form-control form-control-lg bg-light fs-6" placeholder="Senha" aria-label="Senha" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" name="submit" id="submit" class="btn btn-primary btn-lg" style="background: #896edbff; border: none;">Cadastrar</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
    <script src="https://kit.fontawesome.com/46c5ff4fec.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>
</html>