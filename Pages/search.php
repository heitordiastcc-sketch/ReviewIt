<?php
// Inicia a sessão e inclui dependências
if (!isset($_SESSION)) session_start();
include_once('../PHP/conexao.php');

$is_logged_in = isset($_SESSION['id']);
if ($is_logged_in) {
    // Se logado, inclui protect.php
    include_once('../PHP/protect.php');
}

// --- LÓGICA DE BUSCA ---
$search_query = '';
$results = [];
$error_message = '';

if (isset($_GET['query']) && !empty(trim($_GET['query']))) {
    $search_query = trim($_GET['query']);
    // Usamos LIKE para a busca e % para encontrar a string em qualquer parte do título
    $search_term = "%" . $search_query . "%";

    // Consulta UNION ALL para combinar Filmes e Jogos
    $sql = "
        (SELECT 
            ID_Filme as id, 
            Titulo_Filme as title, 
            URL_Capa as image, 
            Lancamento as release_date,
            'movie' as type 
        FROM Filme 
        WHERE Titulo_Filme LIKE ?)
        UNION ALL
        (SELECT 
            ID_Jogo as id, 
            Titulo_Jogo as title, 
            URL_Capa as image, 
            Lancamento as release_date,
            'game' as type 
        FROM Jogo 
        WHERE Titulo_Jogo LIKE ?)
        ORDER BY release_date DESC
    ";

    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        $result_set = mysqli_stmt_get_result($stmt);

        if ($result_set) {
            while ($row = mysqli_fetch_assoc($result_set)) {
                $results[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
    } else {
        $error_message = "Ocorreu um erro ao preparar a busca. Tente novamente.";
    }
} else {
    // Redireciona para a home se a busca for vazia
    header("Location: ../HomePage/home.php");
    exit();
}

// --- Configuração do Usuário para o Header ---
$user_image_src = '../Imagens/user.webp'; // Imagem padrão
$is_admin = false;
$user_nickname = 'Usuário';

if ($is_logged_in) {
    $is_admin = (isset($_SESSION['nivel']) && $_SESSION['nivel'] == 2);
    $user_id = $_SESSION['id'];
    $user_nickname = htmlspecialchars($_SESSION['nickname'] ?? 'Usuário');

    $query_user = "SELECT Imagem FROM Usuario WHERE ID_User = ?";
    $stmt_user = mysqli_prepare($conn, $query_user);
    mysqli_stmt_bind_param($stmt_user, "i", $user_id);
    mysqli_stmt_execute($stmt_user);
    $result_user = mysqli_stmt_get_result($stmt_user);
    if ($user_data = mysqli_fetch_assoc($result_user)) {
        if (!empty($user_data['Imagem'])) {
            $user_image_src = 'data:image/jpeg;base64,' . base64_encode($user_data['Imagem']);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultados para "<?php echo htmlspecialchars($search_query); ?>"</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Itim&family=League+Spartan:wght@100..900&family=Lilita+One&family=Pacifico&family=Rubik+Wet+Paint&family=Tiny5&display=swap"
        rel="stylesheet">
    <link rel="shortcut icon" href="../Imagens/ReviewIT_logoicon.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/home.css">
    <link rel="stylesheet" href="../css/theme.css">
</head>
<body>

    <header class="p-3 mb-3">
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start"> 
                <a href="../HomePage/home.php" class="d-flex align-items-center mb-2 mb-lg-0 link-body-emphasis text-decoration-none">
                   <img src="../Imagens/ReviewIT_logopng2.png" class="bi me-2" width="150" height="65" alt="ReviewIT Logo">
                </a>
                <ul class="nav col-12 col-lg-auto me-lg-auto mb-2 justify-content-center mb-md-0">
                    <li><a href="../Pages/filmes.php" class="nav-link px-2 link-body-emphasis">Filmes</a></li>
                    <li><a href="../Pages/jogos.php" class="nav-link px-2 link-body-emphasis">Jogos</a></li>
                    <li><a href="../Pages/sobre.php" class="nav-link px-2 link-body-emphasis">Sobre nós</a></li>
                    
                    <?php if ($is_admin): ?>
                        <li><a href="../Pages/criacao.php" class="nav-link px-2 link-body-emphasis admin-link">
                            <i class="fas fa-plus-circle me-1"></i> Criar Conteúdo
                        </a></li>
                    <?php endif; ?>
                    
                </ul>
                
                <form class="col-12 col-lg-auto mb-lg-0 me-lg-3" role="search" method="GET" action="../Pages/search.php">
                    <input type="search" name="query" class="form-control" placeholder="Buscar..." aria-label="Search" value="<?php echo htmlspecialchars($search_query); ?>" required>
                </form>
                
                <?php if ($is_logged_in): ?>
                    <div class="dropdown text-end"> 
                        <a href="#" class="d-block link-body-emphasis text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"> 
                            <img src="<?php echo $user_image_src; ?>" alt="Foto de Perfil"
                                width="32" height="32" class="rounded-circle" style="object-fit: contain; background-color: #212529;"> 
                        </a>
                        <ul class="dropdown-menu text-small" style="">
                            <li><a class="dropdown-item" href="../Pages/perfil.php"><b><?php echo $user_nickname; ?></b></a></li>
                            
                            <?php if ($is_admin): ?>
                                <li><a class="dropdown-item" href="../AdminPage/admin_dashboard.php" style="color: #FFC107 !important;">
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
                <?php else: ?>
                    <div class="text-end">
                        <a href="../Pages/login.php" class="btn btn-outline-light me-2">Login</a>
                        <a href="../Pages/cadastro.php" class="btn btn-warning">Registrar</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <main class="container py-5">
        
        <h1 class="pb-2 border-bottom">Resultados da busca por "<?php echo htmlspecialchars($search_query); ?>"</h1>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
        <?php elseif (empty($results)): ?>
            <div class="alert alert-info" style="background-color: #3b3644; border: none; color: white;">Nenhum resultado encontrado. Tente buscar por outro termo.</div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4 mt-3">
                <?php foreach ($results as $item): ?>
                    <?php
                        // Formata o título com o ano de lançamento, se disponível
                        $ano = !empty($item['release_date']) ? substr($item['release_date'], 0, 4) : '';
                        $titulo_completo = htmlspecialchars($item['title']) . (!empty($ano) ? " (" . $ano . ")" : "");
                    ?>
                    <div class="col">
                        <a href="../Pages/avaliacao.php?type=<?php echo $item['type']; ?>&id=<?php echo $item['id']; ?>" class="card h-100 text-decoration-none text-white">
                            <img src="<?php echo htmlspecialchars($item['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($item['title']); ?>" style="height: 300px; object-fit: cover;">
                            <div class="card-body">
                                <h5 class="card-title text-center"><?php echo $titulo_completo; ?></h5>
                                <small class="text-muted text-center d-block">Tipo: <?php echo ($item['type'] == 'movie' ? 'Filme' : 'Jogo'); ?></small>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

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
            © 2025 Copyright:
            <a class="text-reset fw-bold" href="https://reviewitsite.netlify.app/">ReviewIt.com</a>
        </div>
    <script src="https://kit.fontawesome.com/46c5ff4fec.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>