<?php
// Inicia a sessão para acessar os dados do usuário
if(!isset($_SESSION)) session_start();
// Inclui o script de proteção para garantir que o usuário esteja logado
include_once('../PHP/protect.php');
// Inclui a conexão com o banco de dados
include_once('../PHP/conexao.php');

$user_image_src = '../Imagens/user.webp'; // Imagem padrão

// === CORREÇÃO: VERIFICA ADMIN E DEFINE NICKNAME ===
$is_admin = (isset($_SESSION['nivel']) && $_SESSION['nivel'] == 2);
$user_nickname = htmlspecialchars($_SESSION['nickname'] ?? 'Usuário');
// ==================================================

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
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sobre Nós | ReviewIt</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Itim&family=League+Spartan:wght@100..900&family=Lilita+One&family=Pacifico&family=Rubik+Wet+Paint&family=Tiny5&display=swap"
        rel="stylesheet">
    <link rel="shortcut icon" href="../Imagens/ReviewIT_logoicon.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-LN+7fdVzj6u52u30Kp6M/trliBMCMKTyK833zpbD+pXdCLuTusPj697FH4R/5mcr" crossorigin="anonymous">
    <link rel="stylesheet" href="../css/styleSobre.css">
</head>

<body>
    

    <header class="p-3 mb-3">
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start"> <a
                    href="../HomePage/home.php"
                    class="d-flex align-items-center mb-2 mb-lg-0 link-body-emphasis text-decoration-none">
                    <img src="../Imagens/ReviewIT_logopng2.png" class="bi me-2" width="150" height="65" alt="ReviewIT Logo">
                    </img>
                </a>
                <ul class="nav col-12 col-lg-auto me-lg-auto mb-2 justify-content-center mb-md-0">
                    <li><a href="../Pages/filmes.php" class="nav-link px-2 link-body-emphasis">Filmes</a></li>
                    <li><a href="../Pages/jogos.php" class="nav-link px-2 link-body-emphasis">Jogos</a></li>
                    <li><a href="../Pages/sobre.php" class="nav-link px-2 link-body-emphasis">Sobre nós</a></li>
                    
                    </ul>
                
                <div class="dropdown text-end"> <a href="#"
                        class="d-block link-body-emphasis text-decoration-none dropdown-toggle"
                        data-bs-toggle="dropdown" aria-expanded="false"> <img src="<?php echo $user_image_src; ?>" alt="Foto de Perfil"
                            width="32" height="32" class="rounded-circle" style="object-fit: contain; background-color: #212529;"> </a>
                    <ul class="dropdown-menu text-small">
                        <li><a class="dropdown-item" href="perfil.php"><b><?php echo $user_nickname; ?></b></a></li>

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

    <div class="px-4 pt-5 my-5 text-center border-bottom">
        <h1 class="display-4 fw-bold text-body-emphasis">Sobre Nós</h1>
        <div class="col-lg-6 mx-auto">
            <p class="lead mb-4">Na reviewIT, acreditamos que cada filme e cada jogo vai muito além de entretenimento —
                eles criam memórias, despertam emoções e geram conversas que nos conectam. Por isso, criamos um espaço
                onde sua voz importa.

                Aqui, você pode avaliar, opinar e compartilhar suas experiências, descobrindo novas histórias através da
                perspectiva de uma comunidade apaixonada por cultura pop, cinema e games. Seja deixando sua crítica
                detalhada ou apenas uma nota rápida, a sua visão ajuda outros usuários a explorarem mundos que talvez
                nunca tivessem conhecido.

                Nosso objetivo é ser mais do que um site de avaliações: queremos ser um ponto de encontro para quem ama
                descobrir, debater e colecionar momentos inesquecíveis.

                E aí, pronto para dar a sua opinião e fazer parte dessa jornada?.</p>
            <div class="d-grid gap-2 d-sm-flex justify-content-sm-center mb-5"></div>
        </div>
        <div class="overflow-hidden" style="max-height: 30vh;">
            <div class="container px-5"> <video src="../Imagens/sobre.mp4"
                    class="img-fluid border rounded-3 shadow-lg mb-4" alt="Example image" width="700" height="500"
                    loading="lazy" autoplay loop></video> </div>
        </div>
    </div>

        <div class="mission-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-6 fw-bold mb-3">Nossos Pilares</h2>
                <p class="lead text-muted">Os valores que guiam nossa comunidade</p>
            </div>
            <div class="mission-grid">
                <div class="mission-card">
                    <div class="mission-icon">🎯</div>
                    <h3>Transparência</h3>
                    <p>Avaliações autênticas e opiniões genuínas para construir confiança na nossa comunidade.</p>
                </div>
                <div class="mission-card">
                    <div class="mission-icon">🤝</div>
                    <h3>Comunidade</h3>
                    <p>Um espaço onde todas as vozes são ouvidas e cada opinião contribui para o todo.</p>
                </div>
                <div class="mission-card">
                    <div class="mission-icon">💫</div>
                    <h3>Descoberta</h3>
                    <p>Conectar pessoas a novas experiências através das perspectivas únicas de cada membro.</p>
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