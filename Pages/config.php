<?php
// =======================================================
// 1. INICIALIZAÇÃO, INCLUDES E PROTEÇÃO
// =======================================================
if(!isset($_SESSION)) {
    session_start();
}

include_once('../PHP/conexao.php');
include_once('../PHP/protect.php'); // Garante que o usuário está logado

$user_id = $_SESSION['id'];
$is_admin = (isset($_SESSION['nivel']) && $_SESSION['nivel'] == 2); // Variável para controle de Admin
$error_message = '';
$success_message = '';

// Fetch current user data initially to populate the form and for comparison
$query_user_initial = "SELECT Nickname, Email_User, Biografia, Imagem FROM Usuario WHERE ID_User = ?";
$stmt_user_initial = mysqli_prepare($conn, $query_user_initial);
mysqli_stmt_bind_param($stmt_user_initial, "i", $user_id);
mysqli_stmt_execute($stmt_user_initial);
$result_user_initial = mysqli_stmt_get_result($stmt_user_initial);
$user_data_current = mysqli_fetch_assoc($result_user_initial);
mysqli_stmt_close($stmt_user_initial); // Fechar stmt inicial

// =======================================================
// 2. PROCESSAMENTO DO FORMULÁRIO (POST)
// =======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nickname_post = trim($_POST['nickname'] ?? '');
    $email_post = trim($_POST['email'] ?? '');
    $biografia_post = trim($_POST['biografia'] ?? '');
    $password_post = $_POST['password'] ?? '';

    $query_parts = [];
    $params = [];
    $types = '';

    // Check for nickname conflict
    if (!empty($nickname_post) && $nickname_post !== $user_data_current['Nickname']) {
        $check_nickname_query = "SELECT ID_User FROM Usuario WHERE Nickname = ? AND ID_User != ?";
        $check_nickname_stmt = mysqli_prepare($conn, $check_nickname_query);
        mysqli_stmt_bind_param($check_nickname_stmt, "si", $nickname_post, $user_id);
        mysqli_stmt_execute($check_nickname_stmt);
        $check_nickname_result = mysqli_stmt_get_result($check_nickname_stmt);
        if (mysqli_num_rows($check_nickname_result) > 0) {
            $error_message = "Nickname já está em uso por outro usuário.";
        } else {
            $query_parts[] = "Nickname = ?";
            $types .= 's';
            $params[] = $nickname_post;
        }
        mysqli_stmt_close($check_nickname_stmt);
    }

    // Check for email conflict
    if (empty($error_message) && !empty($email_post) && $email_post !== $user_data_current['Email_User']) {
        $check_email_query = "SELECT ID_User FROM Usuario WHERE Email_User = ? AND ID_User != ?";
        $check_email_stmt = mysqli_prepare($conn, $check_email_query);
        mysqli_stmt_bind_param($check_email_stmt, "si", $email_post, $user_id);
        mysqli_stmt_execute($check_email_stmt);
        $check_email_result = mysqli_stmt_get_result($check_email_stmt);
        if (mysqli_num_rows($check_email_result) > 0) {
            $error_message = "Email já está em uso por outro usuário.";
        } else {
            $query_parts[] = "Email_User = ?";
            $types .= 's';
            $params[] = $email_post;
        }
        mysqli_stmt_close($check_email_stmt);
    }

    // Update biography
    if (empty($error_message) && ($biografia_post !== $user_data_current['Biografia'] || (empty($biografia_post) && !empty($user_data_current['Biografia'])))) {
        $query_parts[] = "Biografia = ?";
        $types .= 's';
        $params[] = $biografia_post;
    }

    // Update password
    if (empty($error_message) && !empty($password_post)) {
        $hashed_password = password_hash($password_post, PASSWORD_DEFAULT);
        $query_parts[] = "Password_User = ?";
        $types .= 's';
        $params[] = $hashed_password;
    }

    // Handle profile image upload
    if (empty($error_message) && isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_name = $_FILES['profile_image']['tmp_name'];
        $file_type = mime_content_type($file_tmp_name);

        $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($file_type, $allowed_types)) {
            $error_message = "Tipo de arquivo inválido. Apenas JPG, PNG e WEBP são permitidos.";
        } else {
            $image_data_file = file_get_contents($file_tmp_name);
            if ($image_data_file === false) {
                $error_message = "Erro ao ler o arquivo da imagem.";
            } else {
                $query_parts[] = "Imagem = ?";
                $types .= 's'; // BLOBs are sent as strings
                $params[] = $image_data_file;
            }
        }
    }

    // Execute Update
    if (count($query_parts) > 0 && empty($error_message)) {
        $types .= 'i';
        $params[] = $user_id;
        $query = "UPDATE Usuario SET " . implode(', ', $query_parts) . " WHERE ID_User = ?";

        $stmt = mysqli_prepare($conn, $query);
        
        if ($stmt) {
             // FIX: Usando o operador splat (...) que você já estava tentando, de forma mais direta e compatível
             // NOTE: Esta sintaxe de bind_param é a que geralmente quebra em ambientes com PHP 8 devido à necessidade de referências
             // Mas vamos tentar esta, que é a que você estava usando e costuma ser mais fácil de debugar.
             mysqli_stmt_bind_param($stmt, $types, ...$params); 

            $result = mysqli_stmt_execute($stmt);

            if ($result) {
                $success_message = "Dados atualizados com sucesso!";
                // Update the nickname in the session if it was changed
                if (isset($nickname_post) && $nickname_post !== $user_data_current['Nickname']) {
                    $_SESSION['nickname'] = $nickname_post;
                }
                // Redirect to prevent form resubmission and refresh data
                header("Location: config.php?success=" . urlencode($success_message));
                exit();
            } else {
                $error_message = 'Erro ao atualizar os dados. Detalhe: ' . mysqli_error($conn);
            }
        } else {
             $error_message = 'Erro na preparação da query de atualização.';
        }
        mysqli_stmt_close($stmt);
    } else if (empty($error_message)) {
        $error_message = "Nenhum dado para atualizar.";
    }
}

// =======================================================
// 3. RECARREGA DADOS PARA EXIBIÇÃO APÓS POST OU REDIRECIONAMENTO
// =======================================================

// Handle success message from redirect
if (isset($_GET['success'])) {
    $success_message = htmlspecialchars($_GET['success']);
}

// Fetch current user data for the form (after potential update/redirect)
$query_user_final = "SELECT Nickname, Email_User, Biografia, Imagem FROM Usuario WHERE ID_User = ?";
$stmt_user_final = mysqli_prepare($conn, $query_user_final);
mysqli_stmt_bind_param($stmt_user_final, "i", $user_id);
mysqli_stmt_execute($stmt_user_final);
$result_user_final = mysqli_stmt_get_result($stmt_user_final);
$user_data = mysqli_fetch_assoc($result_user_final);
mysqli_stmt_close($stmt_user_final);

// Prepare user image for header and profile preview
$user_image_src = '../Imagens/user.webp'; 
if (isset($user_data['Imagem']) && !empty($user_data['Imagem'])) {
    $image_data = $user_data['Imagem']; 
    // Assumimos que o BLOB é uma imagem
    $user_image_src = 'data:image/jpeg;base64,' . base64_encode($image_data);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações - ReviewIt</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@100..900&display=swap"
        rel="stylesheet">
    <link rel="shortcut icon" href="../Imagens/ReviewIT_logoicon.png" type="image/x-icon"> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <link rel="stylesheet" href="../css/home.css">

    <style>
        /* ESTILOS ESPECÍFICOS PARA CONFIGURAÇÕES (sobrepõe o home.css se necessário) */
        * {
            font-family: League Spartan, sans-serif;
            box-sizing: border-box;
        }

        a{
            text-decoration: none;
            color: inherit;
        }
        
        /* Cores de Fundo Padrão (igual home.php) */
        body {
            background-color: #0F0F0F;
        }
        .header {
            background-color: #1A1A1A;
            border-bottom: 2px solid #909090;
        }
        
        /* Estilos de Navegação Padrão */
        .nav .nav-link {
            font-size: 18px !important; 
            font-weight: 600 !important;
            color: #ffffff !important; 
        }

        /* Estilo para o link "Criar Conteúdo" do Admin */
        .nav .admin-link {
            background-color: #4A4128 !important; 
            color: white !important; 
            border-radius: 6px; 
            padding: 8px 16px !important;
            margin-left: 10px; /* Espaçamento */
        }
        .nav .admin-link:hover {
            background-color: #584d33 !important; 
        }
        
        .dropdown-menu{
            background-color: #1A1A1A;
        }

        .dropdown-item{
            color: white !important;
        }

        .dropdown-item:hover{
            background-color: #4f4a5e !important;
        }

        /* Estilos do Formulário de Configuração */
        label {
            font-size: 20px;
            color: white;
        }

        .col-6 .form-control,
        .col-6 textarea.form-control { 
            font-size: 18px;
            background-color: #1A1A1A;
            border: 1px solid #909090;
            color: white;
        }

        .col-6 .form-control::placeholder {
            color: #909090;
        }

        .container-config {
            background-color: #1A1A1A;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 50px;
        }
        
        /* Estilo para o botão Salvar */
        .btn-primary.btn-lg.btn-block {
            background-color: #4A4128 !important; 
            border-color: #4A4128 !important;
        }
        .btn-primary.btn-lg.btn-block:hover {
            background-color: #584d33 !important; 
            border-color: #584d33 !important;
        }

    </style>
</head>

<body>
    <header class="p-3 mb-3 header"> 
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start"> 
                <a href="../HomePage/home.php" class="d-flex align-items-center mb-2 mb-lg-0 link-body-emphasis text-decoration-none">
                    <img src="../Imagens/ReviewIT_logopng2.png" class="bi me-2" width="150" height="65" alt="ReviewIT Logo">
                </a>
                <ul class="nav col-12 col-lg-auto me-lg-auto mb-2 justify-content-center mb-md-0">
                    <li><a href="../Pages/filmes.php" class="nav-link px-2">Filmes</a></li>
                    <li><a href="../Pages/jogos.php" class="nav-link px-2">Jogos</a></li>
                    <li><a href="../Pages/sobre.php" class="nav-link px-2">Sobre nós</a></li>
                    <?php if ($is_admin): ?>
                        <li><a href="../Pages/criacao.php" class="nav-link px-2 admin-link">
                            <i class="fas fa-plus-circle me-1"></i> Criar Conteúdo
                        </a></li>
                    <?php endif; ?>
                </ul>
                <div class="dropdown text-end"> 
                    <a href="#" class="d-block link-body-emphasis text-decoration-none dropdown-toggle"
                        data-bs-toggle="dropdown" aria-expanded="false"> 
                        <img src="<?php echo $user_image_src; ?>" alt="User Avatar"
                            width="32" height="32" class="rounded-circle" style="object-fit: cover; background-color: #212529;"> 
                    </a>
                    <ul class="dropdown-menu text-small">
                        <li><a class="dropdown-item" href="perfil.php"><b><?php echo htmlspecialchars($_SESSION['nickname'] ?? ''); ?></b></a></li>
                        <?php if ($is_admin): ?>
                            <li><a class="dropdown-item admin-link" href="../Pages/paineladmin.php">
                                <i class="fas fa-user-shield me-1"></i> Painel Admin
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item" href="../Pages/config.php">Configurações</a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item" href="../PHP/logout.php">Sair</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </header>
    
    <div class="py-5 text-center">
        <h1 class="text-light">Configurações</h1>
    </div>
    
    <div class="container">
        <div class="container-config"> 
            <form class="col-6 mx-auto" method="POST" action="config.php" enctype="multipart/form-data">
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
                <?php endif; ?>
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>

                <div class="text-center">
                    <label for="profile_image_upload" style="cursor: pointer;">
                        <img id="profile_image_preview" class="mb-4 rounded-circle" 
                             src="<?php echo $user_image_src; ?>" alt="User Avatar" width="100" height="100" 
                             style="object-fit: cover; border: 2px solid #909090; background-color: #212529;">
                        <p class="text-muted small">Clique na imagem para alterar</p>
                    </label>
                    <input type="file" name="profile_image" id="profile_image_upload" accept="image/jpeg, image/png, image/webp" style="display: none;">
                </div>
                
                <div class="mb-3">
                    <label for="nickname">Nickname</label>
                    <input type="text" class="form-control" id="nickname" name="nickname" value="<?php echo htmlspecialchars($user_data['Nickname'] ?? ''); ?>">
                </div>

                <div class="mb-3">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user_data['Email_User'] ?? ''); ?>">
                </div>

                <div class="mb-3">
                    <label for="password">Nova Senha <span class="text-muted">(Deixe em branco para não alterar)</span></label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" autocomplete="new-password">
                </div>

                <div class="mb-3">
                    <label for="bio">Biografia</label>
                    <textarea class="form-control" id="bio" name="biografia"><?php echo htmlspecialchars($user_data['Biografia'] ?? ''); ?></textarea>
                </div>
                <hr class="mb-4">
                <button class="btn btn-primary btn-lg btn-block" type="submit">Salvar</button>
            </form>
        </div>
    </div>
 
    <footer class="text-center text-lg-start text-muted mt-5">
        <section class="d-flex justify-content-center justify-content-lg-between p-4 border-bottom">
            <div class="me-5 d-none d-lg-block">
                <span>Conecte-se conosco nas redes sociais:</span>
            </div>
            <div>
                <a href="" class="me-4 text-reset">
                    <i class="fab fa-facebook-f"></i>
                </a>
                <a href="" class="me-4 text-reset">
                    <i class="fab fa-twitter"></i>
                </a>
                <a href="" class="me-4 text-reset">
                    <i class="fab fa-google"></i>
                </a>
                <a href="" class="me-4 text-reset">
                    <i class="fab fa-instagram"></i>
                </a>
                <a href="" class="me-4 text-reset">
                    <i class="fab fa-linkedin"></i>
                </a>
                <a href="" class="me-4 text-reset">
                    <i class="fab fa-github"></i>
                </a>
            </div>
        </section>
        <div class="text-center p-4" style="background-color: rgba(0, 0, 0, 0.05);">
            © 2024 Copyright:
            <a class="text-reset fw-bold" href="https://reviewitsite.netlify.app/">ReviewIt.com</a>
        </div>
    </footer>

    <script src="https://kit.fontawesome.com/46c5ff4fec.js" crossorigin="anonymous"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const profileImageUpload = document.getElementById('profile_image_upload');
            const profileImagePreview = document.getElementById('profile_image_preview');

            if (profileImageUpload && profileImagePreview) {
                profileImageUpload.addEventListener('change', function(event) {
                    const file = event.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            profileImagePreview.src = e.target.result;
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>