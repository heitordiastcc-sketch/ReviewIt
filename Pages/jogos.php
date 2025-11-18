<?php
// Inicia a sessão para acessar os dados do usuário
if(!isset($_SESSION)) session_start();
// Include protection script to ensure user is logged in
include_once('../PHP/protect.php');
// Include database connection
include_once('../PHP/conexao.php');

$user_image_src = '../Imagens/user.webp'; // Default image
$is_admin = (isset($_SESSION['nivel']) && $_SESSION['nivel'] == 2); // Verifica se é administrador

// Fetch user image from the database
$user_id = $_SESSION['id'];
$query = "SELECT Imagem FROM Usuario WHERE ID_User = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result && mysqli_num_rows($result) > 0) {
    $user_data = mysqli_fetch_assoc($result);
    if (!empty($user_data['Imagem'])) {
        $user_image_src = 'data:image/jpeg;base64,' . base64_encode($user_data['Imagem']);
    }
}

// --- BUSCA DINÂMICA DE TODOS OS JOGOS ---
$jogos = [];
// Seleciona todos os jogos, ordenando pelo ID_Jogo (os mais recentes primeiro)
$sql_jogos = "SELECT ID_Jogo, Titulo_Jogo, URL_Capa, Lancamento FROM Jogo ORDER BY ID_Jogo DESC";
$result_jogos = mysqli_query($conn, $sql_jogos);

if ($result_jogos && mysqli_num_rows($result_jogos) > 0) {
    while ($jogo = mysqli_fetch_assoc($result_jogos)) {
        $jogos[] = $jogo;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ReviewIt - Jogos</title>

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
                    <img src="../Imagens/ReviewIT_logopng2.png" class="bi me-2" width="150" height="65" alt="Logo">
                </a>
                <ul class="nav col-12 col-lg-auto me-lg-auto mb-2 justify-content-center mb-md-0">
                    <li><a href="../Pages/filmes.php" class="nav-link px-2 link-body-emphasis">Filmes</a></li>
                    <li><a href="../Pages/jogos.php" class="nav-link px-2 link-body-emphasis text-active">Jogos</a></li>
                    <li><a href="../Pages/sobre.php" class="nav-link px-2 link-body-emphasis">Sobre nós</a></li>
                    
                    <?php if ($is_admin): ?>
                        <li><a href="../Pages/criacao.php" class="nav-link px-2 link-body-emphasis admin-link">
                            <i class="fas fa-plus-circle me-1"></i> Criar Conteúdo
                        </a></li>
                    <?php endif; ?>
                </ul>

                <form class="col-12 col-lg-auto mb-lg-0 me-lg-3" role="search" method="GET" action="../Pages/search.php">
                    <input type="search" name="query" class="form-control" placeholder="Buscar jogos..." aria-label="Search" required>
                </form>
                <div class="dropdown text-end"> 
                    <a href="#" class="d-block link-body-emphasis text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"> 
                        <img src="<?php echo $user_image_src; ?>" alt="mdo" width="32" height="32" class="rounded-circle" style="object-fit: contain; background-color: #212529;"> 
                    </a>
                    <ul class="dropdown-menu text-small">
                        <li><a class="dropdown-item" href="perfil.php"><b><?php echo htmlspecialchars($_SESSION['nickname']); ?></b></a></li>
                        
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

    <div class="container px-4 py-5" id="jogos-search-list">
        
        <form class="col-12 col-lg-auto mb-4" role="search" method="GET" action="../Pages/search.php"> 
            <input type="search" name="query" class="form-control" placeholder="Buscar jogos..." aria-label="Search" required> 
        </form>
        
        <h2 class="pb-2 border-bottom">Todos os Jogos (<?php echo count($jogos); ?>)</h2>
        
        <div class="row pt-4">
            <?php if (!empty($jogos)): ?>
                <?php foreach ($jogos as $jogo): ?>
                <?php
                    // Extrai o ano da data de lançamento
                    $ano = !empty($jogo['Lancamento']) ? substr($jogo['Lancamento'], 0, 4) : 'N/A';
                    // Monta o título com o ano
                    $titulo_completo = htmlspecialchars($jogo['Titulo_Jogo']) . " (" . $ano . ")";
                ?>
                <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-4">
                    <a href="../Pages/avaliacao.php?type=game&id=<?php echo $jogo['ID_Jogo']; ?>" class="card">
                        <img src="<?php echo htmlspecialchars($jogo['URL_Capa']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($jogo['Titulo_Jogo']); ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo $titulo_completo; ?></h5>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <p class="text-white text-center">Nenhum jogo cadastrado no catálogo. Por favor, importe jogos através da página de Criação de Conteúdo.</p>
                </div>
            <?php endif; ?>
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
    <script src="https://kit.fontawesome.com/46c5ff4fec.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>