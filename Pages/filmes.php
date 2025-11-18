<?php
// Inicia a sessão para acessar os dados do usuário
if(!isset($_SESSION)) session_start();
// Inclui o script de proteção e conexão
include_once('../PHP/protect.php');
include_once('../PHP/conexao.php');

$user_image_src = '../Imagens/user.webp'; // Imagem padrão
$filmes = []; // Inicializa o array de filmes

// Define se é admin para o menu navbar/dropdown
$is_admin = (isset($_SESSION['nivel']) && $_SESSION['nivel'] == 2); 

// =========================================================
// LÓGICA PHP: Busca de Dados
// =========================================================

// 1. Busca a Imagem do Usuário logado
$user_id = $_SESSION['id'] ?? 0;
if ($user_id > 0) {
    $query_user = "SELECT Imagem FROM Usuario WHERE ID_User = ?";
    $stmt_user = mysqli_prepare($conn, $query_user);
    mysqli_stmt_bind_param($stmt_user, "i", $user_id);
    mysqli_stmt_execute($stmt_user);
    $result_user = mysqli_stmt_get_result($stmt_user);

    if ($result_user && mysqli_num_rows($result_user) > 0) {
        $user_data = mysqli_fetch_assoc($result_user);
        if (!empty($user_data['Imagem'])) {
            $user_image_src = 'data:image/jpeg;base64,' . base64_encode($user_data['Imagem']);
        }
    }
    // Não precisa fechar o stmt_user se for usar mysqli_close no final, mas é uma boa prática
    // mysqli_stmt_close($stmt_user); 
}

// 2. Busca todos os Filmes
$query_filmes = "SELECT ID_Filme, Titulo_Filme, URL_Capa FROM Filme ORDER BY Lancamento DESC";
$result_filmes = mysqli_query($conn, $query_filmes);

if ($result_filmes) {
    while ($filme = mysqli_fetch_assoc($result_filmes)) {
        $filmes[] = $filme;
    }
}
// =========================================================
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ReviewIt | Filmes</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Itim&family=League+Spartan:wght@100..900&family=Lilita+One&family=Pacifico&family=Rubik+Wet+Paint&family=Tiny5&display=swap"
        rel="stylesheet">
        <link rel="shortcut icon" href="../Imagens/ReviewIT_logoicon.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-LN+7fdVzj6u52u30Kp6M/trliBMCMKTyK833zpbD+pXdCLuTusPj697FH4R/5mcr" crossorigin="anonymous">
    <link rel="stylesheet" href="../css/home.css">
</head>

<body>
 
    <header class="p-3 mb-3">
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start"> 
                <a href="../HomePage/home.php" class="d-flex align-items-center mb-2 mb-lg-0 link-body-emphasis text-decoration-none">
                    <img src="../Imagens/ReviewIT_logopng2.png" class="bi me-2" width="150" height="65" alt="ReviewIT Logo">
                </a>
                <ul class="nav col-12 col-lg-auto me-lg-auto mb-2 justify-content-center mb-md-0">
                    <li><a href="../Pages/filmes.php" class="nav-link px-2 text-active">Filmes</a></li>
                    <li><a href="../Pages/jogos.php" class="nav-link px-2 link-body-emphasis">Jogos</a></li>
                    <li><a href="../Pages/sobre.php" class="nav-link px-2 link-body-emphasis">Sobre nós</a></li>
                    
                    <?php if ($is_admin): ?>
                        <li><a href="../Pages/criacao.php" class="nav-link px-2 link-body-emphasis admin-link">
                            <i class="fas fa-plus-circle me-1"></i> Criar Conteúdo
                        </a></li>
                    <?php endif; ?>
                </ul>
                
                <form class="col-12 col-lg-auto mb-lg-0 me-lg-3" role="search" method="GET" action="../Pages/search.php">
                    <input type="search" name="query" class="form-control" placeholder="Buscar filmes..." aria-label="Search" required>
                </form>
                
                <div class="dropdown text-end"> 
                    <a href="#" class="d-block link-body-emphasis text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"> 
                        <img src="<?php echo $user_image_src; ?>" alt="Foto de Perfil" width="32" height="32" class="rounded-circle" style="object-fit: contain; background-color: #212529;"> 
                    </a>
                    <ul class="dropdown-menu text-small">
                        <li><a class="dropdown-item" href="perfil.php"><b><?php echo htmlspecialchars($_SESSION['nickname'] ?? 'Usuário'); ?></b></a></li>
                        
                        <?php if ($is_admin): ?>
                            <li><a class="dropdown-item" href="../Pages/paineladmin.php" style="color: #FFC107 !important;">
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

    <div class="container px-4 pt-5" id="filmes-list">
        
        <form class="col-12 col-lg-auto mb-4" role="search" method="GET" action="../Pages/search.php"> 
            <input type="search" name="query" class="form-control" placeholder="Buscar filmes..." aria-label="Search" required> 
        </form>

        <h2 class="pb-2 border-bottom">Todos os Filmes (<?php echo count($filmes); ?>)</h2>

        <?php if (empty($filmes)): ?>
            <div class="alert alert-info mt-4" style="background-color: #3b3644; border: none; color: white;">
                Nenhum filme encontrado no momento.
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4 py-5">
                <?php foreach ($filmes as $filme): ?>
                    <div class="col d-flex align-items-stretch">
                        <a href="../Pages/avaliacao.php?type=movie&id=<?php echo htmlspecialchars($filme['ID_Filme']); ?>" class="card">
                            <img src="<?php echo htmlspecialchars($filme['URL_Capa']); ?>" class="card-img-top"
                                alt="Capa de <?php echo htmlspecialchars($filme['Titulo_Filme']); ?>">
                            <div class="card-body">
                                <h5 class="card-title text-center"><?php echo htmlspecialchars($filme['Titulo_Filme']); ?></h5>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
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
            © 2025 Copyright:
            <a class="text-reset fw-bold" href="https://reviewitsite.netlify.app/">ReviewIt.com</a>
        </div>
    </footer>
    <script src="https://kit.fontawesome.com/46c5ff4fec.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>