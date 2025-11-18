<?php
// Inicia a sessão para acessar os dados do usuário
if(!isset($_SESSION)) session_start();
// Inclui o script de proteção para garantir que o usuário esteja logado
include_once('../PHP/protect.php');
// Inclui a conexão com o banco de dados
include_once('../PHP/conexao.php');

// --- CONSTANTES E FUNÇÃO DA API (TMDb) ---
define('TMDB_API_KEY', '2a81ab1c06bd30df1c2fb68d1a257d00');
define('TMDB_IMG_ORIGINAL', 'https://image.tmdb.org/t/p/original');

/**
 * Função para buscar dados na API usando cURL.
 */
function fetch_api_data($url) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_USERAGENT, 'ReviewItApp/1.0');
    // Adicionado para depuração de SSL
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch); // Captura o erro do cURL
    curl_close($ch);

    // Se houver um erro no cURL, exibe e retorna vazio
    if ($curl_error) {
        echo "cURL Error: " . $curl_error;
        return [];
    }

    if ($http_code != 200) {
        return []; // Retorna array vazio em caso de erro para não quebrar o layout
    }
    return json_decode($response, true);
}

// --- LÓGICA PARA BUSCAR FILMES PARA O CARROSSEL ---
$carousel_movies = [];
$api_url = "https://api.themoviedb.org/3/movie/popular?api_key=" . TMDB_API_KEY . "&language=pt-BR&page=1";
$popular_movies_data = fetch_api_data($api_url);

if (isset($popular_movies_data['results']) && !empty($popular_movies_data['results'])) {
    // Pega os 5 primeiros filmes que tenham uma imagem de fundo (backdrop)
    $movies_with_backdrop = array_filter($popular_movies_data['results'], function($movie) {
        return !empty($movie['backdrop_path']);
    });
    $carousel_movies = array_slice($movies_with_backdrop, 0, 5);
}

$user_image_src = '../Imagens/user.webp'; // Imagem padrão
$is_admin = (isset($_SESSION['nivel']) && $_SESSION['nivel'] == 2); // Verifica se é administrador

// Busca a imagem do usuário no banco de dados usando MySQLi
$user_id = $_SESSION['id'] ?? 0;
if ($user_id > 0) {
    $query = "SELECT Imagem FROM Usuario WHERE ID_User = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($result && mysqli_num_rows($result) > 0) {
        $user_data = mysqli_fetch_assoc($result);
        if (!empty($user_data['Imagem'])) {
            // Assume que a imagem do usuário ainda pode ser BLOB/Base64
            $user_image_src = 'data:image/jpeg;base64,' . base64_encode($user_data['Imagem']);
        }
    }
    mysqli_stmt_close($stmt);
}


// --- 1. BUSCAR FILMES DO BANCO DE DADOS ---
$filmes = [];
// Seleciona os filmes, ordenando pelo ID_Filme (os mais recentes primeiro)
$sql_filmes = "SELECT ID_Filme, Titulo_Filme, URL_Capa, Lancamento FROM Filme ORDER BY ID_Filme DESC LIMIT 6";
$result_filmes = mysqli_query($conn, $sql_filmes);

if ($result_filmes && mysqli_num_rows($result_filmes) > 0) {
    while ($filme = mysqli_fetch_assoc($result_filmes)) {
        $filmes[] = $filme;
    }
}

// --- 2. BUSCAR JOGOS DO BANCO DE DADOS (NOVO BLOCO) ---
$jogos = [];
// Seleciona os jogos, ordenando pelo ID_Jogo (os mais recentes primeiro)
// Certifique-se que as colunas 'ID_Jogo', 'Titulo_Jogo', 'URL_Capa' e 'Lancamento' existem
$sql_jogos = "SELECT ID_Jogo, Titulo_Jogo, URL_Capa, Lancamento FROM Jogo ORDER BY ID_Jogo DESC LIMIT 6";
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
    <title>ReviewIt</title>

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
            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start"> <a
                    href="../HomePage/home.php"
                    class="d-flex align-items-center mb-2 mb-lg-0 link-body-emphasis text-decoration-none">
                   <img src="../Imagens/ReviewIT_logopng2.png" class="bi me-2" width="150" height="65">
                   </img>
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
                    <input type="search" name="query" class="form-control" placeholder="Buscar..." aria-label="Search" required>
                </form>
                <div class="dropdown text-end"> <a href="#"
                            class="d-block link-body-emphasis text-decoration-none dropdown-toggle"
                            data-bs-toggle="dropdown" aria-expanded="false"> <img src="<?php echo $user_image_src; ?>" alt="Foto de Perfil"
                                width="32" height="32" class="rounded-circle" style="object-fit: contain; background-color: #212529;"> </a>
                    <ul class="dropdown-menu text-small" style="">
                        <li><a class="dropdown-item" href="../Pages/perfil.php"><b><?php echo htmlspecialchars($_SESSION['nickname'] ?? 'Usuário'); ?></b></a></li>
                        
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
    
    <!-- Carrossel DINÂMICO com imagens da API -->
    <div id="myCarousel" class="carousel slide mb-6" data-bs-ride="carousel">
        <?php if (!empty($carousel_movies)): ?>
            <!-- Indicadores (as bolinhas embaixo) -->
            <div class="carousel-indicators">
                <?php foreach ($carousel_movies as $index => $movie): ?>
                    <button type="button" data-bs-target="#myCarousel" data-bs-slide-to="<?php echo $index; ?>" class="<?php echo ($index == 0) ? 'active' : ''; ?>" aria-current="<?php echo ($index == 0) ? 'true' : 'false'; ?>" aria-label="Slide <?php echo $index + 1; ?>"></button>
                <?php endforeach; ?>
            </div>

            <!-- Slides do Carrossel -->
            <div class="carousel-inner">
                <?php foreach ($carousel_movies as $index => $movie): ?>
                    <?php
                        // Monta a URL completa da imagem de fundo
                        $backdrop_url = TMDB_IMG_ORIGINAL . $movie['backdrop_path'];
                    ?>
                    <div class="carousel-item <?php echo ($index == 0) ? 'active' : ''; ?> c-item">
                        <!-- A imagem de fundo é aplicada aqui -->
                        <img src="<?php echo htmlspecialchars($backdrop_url); ?>" class="d-block w-100" alt="Fundo de <?php echo htmlspecialchars($movie['title']); ?>">
                        
                        <div class="container">
                            <div class="carousel-caption text-start">
                                <h1><?php echo htmlspecialchars($movie['title']); ?></h1>
                                <p class="opacity-75 d-none d-md-block">
                                    <?php 
                                        // Limita o resumo a 150 caracteres para não poluir a tela
                                        echo htmlspecialchars(substr($movie['overview'], 0, 150)) . '...'; 
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <!-- Fallback: O que mostrar se a API falhar -->
            <div class="carousel-inner">
                <div class="carousel-item active c-item">
                    <img src="../Imagens/background-ultimato.webp" class="d-block w-100" alt="Imagem Padrão">
                    <div class="container">
                        <div class="carousel-caption">
                            <h1>Bem-vindo ao ReviewIt</h1>
                            <p>Explore o mundo dos filmes e jogos.</p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Controles de Próximo/Anterior -->
        <button class="carousel-control-prev" type="button" data-bs-target="#myCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Anterior</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#myCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Próximo</span>
        </button>
    </div>
    <div class="container px-4 py-5" id="custom-cards">
        <h2 class="pb-2 border-bottom"><a href="../Pages/filmes.php">Filmes Importados</a></h2>
        
        <div class="row">
            <?php if (!empty($filmes)): ?>
                <?php foreach ($filmes as $filme): ?>
                <?php
                    // Extrai o ano da data de lançamento
                    $ano = substr($filme['Lancamento'], 0, 4);
                    // Monta o título com o ano
                    $titulo_completo = htmlspecialchars($filme['Titulo_Filme']) . " (" . $ano . ")";
                ?>
                <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-4">
                    <a href="../Pages/avaliacao.php?type=movie&id=<?php echo $filme['ID_Filme']; ?>" class="card">
                        <img src="<?php echo htmlspecialchars($filme['URL_Capa']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($filme['Titulo_Filme']); ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo $titulo_completo; ?></h5>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <p class="text-white text-center">Nenhum filme foi importado ainda. Como administrador, utilize a opção "Criar Conteúdo" para começar.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="container px-4 py-5" id="custom-cards-jogos">
        <h2 class="pb-2 border-bottom"><a href="../Pages/jogos.php">Jogos Importados</a></h2>
        
        <div class="row">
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
                    <p class="text-white text-center">Nenhum jogo foi importado ainda. Como administrador, utilize a opção "Criar Conteúdo" para começar.</p>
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
            © 2025 Copyright:
            <a class="text-reset fw-bold" href="https://reviewitsite.netlify.app/">ReviewIt.com</a>
        </div>
    <script src="https://kit.fontawesome.com/46c5ff4fec.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>