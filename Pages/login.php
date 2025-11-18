<?php
// Start session at the very beginning
if(!isset($_SESSION)) session_start();

// Inclua a conexão com o banco de dados
// Certifique-se de que o caminho 'conexao.php' está correto
include_once('../PHP/conexao.php'); 

$error_message = '';

// Verifica se o formulário foi enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['email']) || empty($_POST['password'])) {
        $error_message = "Por favor, preencha o email e a senha.";
    } else {
        // Usa prepared statements para segurança
        $email = $_POST['email']; 
        $password = $_POST['password'];

        // Prepare e execute a query para encontrar o usuário por email, incluindo o Nivel_Acesso
        // OBS: Adicionei o campo Nivel_Acesso
        $query = "SELECT ID_User, Nickname, Password_User, Nivel_Acesso FROM Usuario WHERE Email_User = ?";
        
        // mysqli_real_escape_string não é necessário quando se usa mysqli_prepare
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        // Verifica se o usuário existe e a senha está correta
        if ($result && mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);

            // Usa password_verify() para verificar a senha (o correto!)
            if (password_verify($password, $user['Password_User'])) {
                // Senha correta, armazena dados do usuário na sessão
                $_SESSION['id'] = $user['ID_User'];
                $_SESSION['nickname'] = $user['Nickname'];
                // ARMAZENA O NÍVEL DE ACESSO
                $_SESSION['nivel'] = $user['Nivel_Acesso']; 

                // Redireciona com base no Nível de Acesso
                if ($user['Nivel_Acesso'] == 2) { 
                    // Nível 2 = Administrador: Redireciona para uma página de administração
                    header("Location: ../HomePage/home.php");
                } else {
                    // Nível 1 ou outro = Usuário Comum: Redireciona para a home page
                    header("Location: ../HomePage/home.php");
                }
                exit();
            }
        }

        // Se o usuário não for encontrado ou a senha estiver incorreta
        $error_message = "Email ou senha incorretos.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ReviewIt - Login</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Itim&family=League+Spartan:wght@100..900&family=Lilita+One&family=Pacifico&family=Rubik+Wet+Paint&family=Tiny5&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-LN+7fdVzj6u52u30Kp6M/trliBMCMKTyK833zpbD+pXdCLuTusPj697FH4R/5mcr" crossorigin="anonymous">
        <link rel="shortcut icon" href="../Imagens/ReviewIT_logoicon.png" type="image/x-icon">
    <link rel="stylesheet" href="../CSS/login.css">
</head>

<body>
    <div class="container d-flex justify-content-center align-items-center min-vh-100">
        <div class="row rounded-3 shadow-lg p-3 box-area">
            <div class="col-12 col-md-6 rounded-4 d-flex justify-content-center align-items-center flex-column left-box mb-3 mb-md-0" style="background: #896edbff;">
                <div class="featured-image">
                    <img src="../Imagens/login.png" class="img-fluid" style="width: 250px;">
                </div>
                <h2 class="mt-3" style="color: white;">Bem-vindo de volta!</h2>
                <p class="text-center" style="color: white;">Caso não tenha uma conta, faça seu cadastro!</p>
                <a href="cadastro.php" class="btn btn-outline-light mt-3">Cadastrar</a>
            </div>
            <div class="col-12 col-md-6 right-box">
                <div class="row align-items-center">
                    <div class="header-text mb-4">
                        <h2 class="text-center" style="color: #896edbff;">Login</h2>
                        <p class="text-center" style="color: #896edbff;">Entre com suas informações pessoais</p>
                    </div>
                    <form action="login.php" method="POST">
                        <?php if (!empty($error_message)): ?>
                            <div class="alert alert-danger" role="alert" style="padding: 0.5rem; margin-bottom: 1rem;">
                                <?php echo htmlspecialchars($error_message); ?>
                            </div>
                        <?php endif; ?>
                        <div class="input-group mb-3">
                            <input type="email" name="email" id="email" class="form-control form-control-lg bg-light fs-6" placeholder="Email" aria-label="Usuário" required>
                        </div>
                        <div class="input-group mb-3">
                            <input type="password" name="password" class="form-control form-control-lg bg-light fs-6" id="floatingPassword" placeholder="Senha" aria-label="Senha" required>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="" id="rememberMe">
                                <label class="form-check-label" for="rememberMe">
                                    Lembrar-me
                                </label>
                            </div>
                            <a href="#" class="text-decoration-none" style="color: #896edbff;">Esqueceu a senha?</a>
                        </div>
                        <div class="d-grid">
                            <button type="submit" name="submit" id="submit" class="btn btn-primary btn-lg" style="background: #896edbff; border: none;">Entrar</button>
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
        <style>
            
        </style>
</body>
</html>