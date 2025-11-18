<?php
// Inicia a sessão
if (!isset($_SESSION)) session_start();

// --- CONSTANTES API FILMES (TMDB) ---
define('TMDB_API_KEY', '2a81ab1c06bd30df1c2fb68d1a257d00');
define('TMDB_IMG_BASE', 'https://image.tmdb.org/t/p/w200');
define('TMDB_IMG_ORIGINAL', 'https://image.tmdb.org/t/p/original');

// --- CONSTANTES API JOGOS (GIANT BOMB) ---
define('GIANTBOMB_API_KEY', 'c7650739ad81c7cb479f0f2ba55f3809bd66e974'); // Sua chave
define('GIANTBOMB_API_BASE', 'https://www.giantbomb.com/api/');
define('DEFAULT_PLACEHOLDER_IMG', 'https://via.placeholder.com/200x300?text=Sem+Capa');


// VERIFICAÇÃO DE NÍVEL DE ACESSO (PROTEÇÃO ADMINISTRATIVA)
if (!isset($_SESSION['id']) || (isset($_SESSION['nivel']) && $_SESSION['nivel'] != 2)) {
    header("Location: ../Login/login.php");
    exit();
}

// AJUSTE O CAMINHO DA CONEXÃO CONFORME A ESTRUTURA DO SEU PROJETO
// CERTIFIQUE-SE DE QUE ESTE CAMINHO ESTÁ CORRETO NO SEU PROJETO
include_once('../PHP/conexao.php'); 

$success_message = '';
$error_message = '';
$search_results = [];
$search_term = '';
$search_type = $_GET['type'] ?? 'movie'; 
$current_step = 'search';

/**
 * Função genérica para buscar dados na API usando cURL.
 */
function fetch_data($url) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    // Adiciona um User-Agent para evitar o erro 403 de rejeição de servidor.
    curl_setopt($ch, CURLOPT_USERAGENT, 'ImportadorDeConteudo/1.0 (php-curl)'); 

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code == 403) {
        return ['error' => "Erro na requisição à API (Código: 403 Forbidden). Verifique se a sua chave de API está correta ou se o limite de requisições foi atingido."];
    }

    if ($http_code != 200) {
        return ['error' => "Erro na requisição à API (Código: $http_code)."];
    }

    return json_decode($response, true);
}

/**
 * Função específica para buscar dados na Giant Bomb.
 */
function fetch_giantbomb_data($endpoint, $params = []) {
    $params['api_key'] = GIANTBOMB_API_KEY;
    $params['format'] = 'json';
    $url = GIANTBOMB_API_BASE . $endpoint . '/?' . http_build_query($params);
    
    $data = fetch_data($url);

    // Se houver erro de cURL/HTTP, retorna o erro
    if (isset($data['error']) && $data['error'] !== 'OK') return $data;
    
    // Retorna a resposta completa da API
    return $data;
}


// --- 1. LÓGICA DE BUSCA (GET) ---
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['search'])) {
    $search_term = trim($_GET['search']);
    $search_type = $_GET['type'] ?? 'movie';
    $search_results = [];

    if (!empty($search_term)) {
        $search_query = urlencode($search_term);

        if ($search_type === 'movie') {
            // LÓGICA TMDB 
            $url = "https://api.themoviedb.org/3/search/movie?api_key=" . TMDB_API_KEY . "&query={$search_query}&language=pt-BR";
            $data = fetch_data($url);

            if (isset($data['error'])) {
                $error_message = $data['error'];
            } elseif (!empty($data['results'])) {
                $search_results = $data['results'];
                $current_step = 'results';
            } else {
                $error_message = "Nenhum filme encontrado para '{$search_term}'.";
            }
        
        } elseif ($search_type === 'game') {
            // LÓGICA GIANT BOMB
            $params = [
                'query' => $search_term,
                'field_list' => 'id,name,original_release_date,image,platforms',
                'resources' => 'game', 
                'limit' => 20
            ];
            $data = fetch_giantbomb_data('search', $params);
            
            // Verifica erros de rede/HTTP ou erros de API não-OK
            if (isset($data['error']) && $data['error'] !== 'OK') {
                $error_message = $data['error'];
            
            // Verifica se há resultados (Sucesso)
            } elseif (isset($data['results']) && !empty($data['results'])) {
                $search_results = array_map(function($res) {
                    $res['type'] = 'game'; 
                    return $res;
                }, $data['results']);
                $current_step = 'results';
            
            // Se a API retornou OK, mas a lista de resultados está vazia
            } else {
                $error_message = "Nenhum jogo encontrado para '{$search_term}'.";
            }
        }
    }
}


// --- 2. LÓGICA DE IMPORTAÇÃO (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['import_tmdb_id']) || isset($_POST['import_giantbomb_id']))) {
    $current_step = 'import';

    // 2A. IMPORTAÇÃO DE FILME (TMDB)
    if (isset($_POST['import_tmdb_id'])) {
        $tmdb_id_to_import = (int)$_POST['import_tmdb_id'];

        // 1. Verifica no Banco
        $check_query = "SELECT ID_Filme FROM Filme WHERE ID_TMDB = ?";
        $check_stmt = mysqli_prepare($conn, $check_query);
        mysqli_stmt_bind_param($check_stmt, "i", $tmdb_id_to_import);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $error_message = "Erro: Este filme (ID TMDb: {$tmdb_id_to_import}) já foi importado.";
            mysqli_stmt_close($check_stmt);
        } else {
            mysqli_stmt_close($check_stmt);

            // 2. Busca Detalhes da API
            $url_details = "https://api.themoviedb.org/3/movie/{$tmdb_id_to_import}?api_key=" . TMDB_API_KEY . "&language=pt-BR";
            $movie_details = fetch_data($url_details);

            if (isset($movie_details['error'])) {
                $error_message = "Erro ao buscar detalhes do filme na API: " . $movie_details['error'];
            } elseif (!empty($movie_details['title'])) {
                // 3. Insere no Banco (Tabela Filme)
                $titulo = $movie_details['title'];
                $resumo = $movie_details['overview'] ?? 'Sinopse não disponível.';
                $lancamento = $movie_details['release_date'] ?? '2000-01-01';
                $url_capa = TMDB_IMG_ORIGINAL . $movie_details['poster_path'];

                $insert_query = "INSERT INTO Filme (ID_TMDB, Titulo_Filme, URL_Capa, Lancamento, Resumo) VALUES (?, ?, ?, ?, ?)";
                $insert_stmt = mysqli_prepare($conn, $insert_query);
                mysqli_stmt_bind_param($insert_stmt, "issss", $tmdb_id_to_import, $titulo, $url_capa, $lancamento, $resumo);
                
                if (mysqli_stmt_execute($insert_stmt)) {
                    $success_message = "Filme '{$titulo}' importado e cadastrado com sucesso! ID TMDb: {$tmdb_id_to_import}";
                } else {
                    $error_message = "Erro ao inserir filme no banco: " . mysqli_error($conn);
                }
                mysqli_stmt_close($insert_stmt);
            } else {
                $error_message = "Detalhes do filme não puderam ser recuperados.";
            }
        }
    } 
    
    // 2B. IMPORTAÇÃO DE JOGO (GIANT BOMB)
    elseif (isset($_POST['import_giantbomb_id'])) {
        $giantbomb_id_to_import = (int)$_POST['import_giantbomb_id'];

        // 1. Verifica no Banco (Tabela Jogo)
        $check_query = "SELECT ID_Jogo FROM Jogo WHERE ID_GIANTBOMB = ?";
        $check_stmt = mysqli_prepare($conn, $check_query);
        mysqli_stmt_bind_param($check_stmt, "i", $giantbomb_id_to_import);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $error_message = "Erro: Este jogo (ID Giant Bomb: {$giantbomb_id_to_import}) já foi importado.";
            mysqli_stmt_close($check_stmt);
        } else {
            mysqli_stmt_close($check_stmt);

            // 2. Busca Detalhes da API
            $params_details = ['field_list' => 'name,deck,original_release_date,image'];
            // O endpoint para detalhes é /game/3030-{id} na Giant Bomb
            $game_details = fetch_giantbomb_data("game/3030-{$giantbomb_id_to_import}", $params_details);
            
            // Verifica se houve erro de rede/HTTP OU se a API retornou um status diferente de 'OK'
            if (isset($game_details['error']) && $game_details['error'] !== 'OK') {
                $error_message = "Erro ao buscar detalhes do jogo na API: " . $game_details['error'];
            // Verifica se o objeto do jogo está em 'results'
            } elseif (isset($game_details['results']) && !empty($game_details['results'])) {
                $game = $game_details['results'];

                // 3. Insere no Banco (Tabela Jogo)
                $titulo = $game['name'];
                $resumo = $game['deck'] ?? 'Sinopse não disponível.';
                $lancamento = $game['original_release_date'] ?? '2000-01-01';
                // Usando a chave 'original_url' para a importação final da capa
                $url_capa = $game['image']['original_url'] ?? DEFAULT_PLACEHOLDER_IMG; 

                // Certifique-se de que sua tabela 'Jogo' possui as colunas 'ID_GIANTBOMB', 'Titulo_Jogo', etc.
                $insert_query = "INSERT INTO Jogo (ID_GIANTBOMB, Titulo_Jogo, URL_Capa, Lancamento, Resumo) VALUES (?, ?, ?, ?, ?)";
                $insert_stmt = mysqli_prepare($conn, $insert_query);
                mysqli_stmt_bind_param($insert_stmt, "issss", $giantbomb_id_to_import, $titulo, $url_capa, $lancamento, $resumo);
                
                if (mysqli_stmt_execute($insert_stmt)) {
                    $success_message = "Jogo '{$titulo}' importado e cadastrado com sucesso! ID Giant Bomb: {$giantbomb_id_to_import}";
                } else {
                    $error_message = "Erro ao inserir jogo no banco: " . mysqli_error($conn);
                }
                mysqli_stmt_close($insert_stmt);
                
            } else {
                $error_message = "Detalhes do jogo não puderam ser recuperados (ID: {$giantbomb_id_to_import}).";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração - Importar Conteúdo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Itim&family=League+Spartan:wght@100..900&display=swap" rel="stylesheet">
    <link rel="shortcut icon" href="../Imagens/ReviewIT_logoicon.png" type="image/x-icon">
    <link rel="stylesheet" href="../CSS/criacao.css">
    <style>
       
    </style>
</head>

<body>

    <div class="container py-5">
        <h1 class="mb-4" style="color: #4f4a5e;">🎬 Importar Conteúdo (Filmes & Jogos)</h1>
        <p>Busque por filmes (TMDb) ou jogos (Giant Bomb) para importar seus dados para o catálogo.</p>
        
        <hr style="border-color: #4f4a5e;">

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i> <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card p-4 mb-5" style="background-color: #1A1A1A;">
            <form method="GET" action="criacao.php">
                <div class="input-group">
                    <select class="form-select flex-grow-0" name="type" style="width: 120px;" required>
                        <option value="movie" <?php echo ($search_type == 'movie' ? 'selected' : ''); ?>>Filme</option>
                        <option value="game" <?php echo ($search_type == 'game' ? 'selected' : ''); ?>>Jogo</option>
                    </select>
                    <input type="text" class="form-control" placeholder="Título do Conteúdo (Ex: Star Wars, GTA V...)" name="search" required value="<?php echo htmlspecialchars($search_term); ?>">
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-search me-1"></i> Buscar
                    </button>
                </div>
            </form>
        </div>

        <?php if ($current_step === 'results' && !empty($search_results)): ?>
            <h2 class="mb-3">Resultados para "<?php echo htmlspecialchars($search_term); ?>" (<?php echo ($search_type == 'movie' ? 'Filmes - TMDb' : 'Jogos - Giant Bomb'); ?>)</h2>
            <div class="row">
                <?php 
                foreach ($search_results as $item): 
                    $is_movie = ($item['type'] ?? $search_type) === 'movie'; 
                    
                    // --- INÍCIO: EXTRAÇÃO DE DADOS ---
                    if (!$is_movie) {
                        // Jogo (Giant Bomb)
                        
                        // VERIFICAÇÃO CRÍTICA PARA JOGOS: Garante que o jogo tenha ID e Nome.
                        if (empty($item['id']) || empty($item['name'])) continue; 
                        
                        $id_field = 'import_giantbomb_id';
                        $content_id = $item['id'];
                        $title = $item['name'];
                        $source_name = 'Giant Bomb';
                        $tag_class = 'game-tag';
                        
                        // LÓGICA ROBUSTA PARA ANO DE LANÇAMENTO
                        $year = 'N/A';
                        if (!empty($item['original_release_date'])) {
                            $year = substr($item['original_release_date'], 0, 4);
                        }
                        
                        // LÓGICA ROBUSTA PARA IMAGEM (Usando 'screen_url' para exibição)
                        $poster_url = DEFAULT_PLACEHOLDER_IMG;
                        if (isset($item['image']['screen_url']) && !empty($item['image']['screen_url'])) {
                            $poster_url = $item['image']['screen_url'];
                        }

                    } else {
                        // Filme (TMDb)
                        
                        // VERIFICAÇÃO CRÍTICA PARA FILMES: Garante que o filme tenha um poster e título.
                        if (empty($item['poster_path']) || empty($item['title'])) continue;
                        
                        $id_field = 'import_tmdb_id';
                        $content_id = $item['id'];
                        $poster_url = TMDB_IMG_BASE . $item['poster_path'];
                        $title = $item['title'];
                        $year = isset($item['release_date']) ? substr($item['release_date'], 0, 4) : 'N/A';
                        $source_name = 'TMDb';
                        $tag_class = 'movie-tag';
                    }
                    // --- FIM: EXTRAÇÃO DE DADOS ---
                    
                    // --- EXIBIÇÃO DO RESULTADO ---
                ?>
                    <div class="col-12 mb-3">
                        <div class="content-result">
                            <img src="<?php echo htmlspecialchars($poster_url); ?>" alt="Capa" width="80">
                            <div class="flex-grow-1">
                                <h5>
                                    <?php echo htmlspecialchars($title); ?> (<?php echo htmlspecialchars($year); ?>)
                                    <span class="<?php echo $tag_class; ?>"><?php echo $source_name; ?></span>
                                </h5>
                                <p class="text-muted mb-0" style="font-size: 0.9em;">ID: <?php echo htmlspecialchars($content_id); ?></p>
                            </div>
                            <form action="criacao.php" method="POST" class="ms-auto">
                                <input type="hidden" name="<?php echo $id_field; ?>" value="<?php echo htmlspecialchars($content_id); ?>">
                                <button type="submit" name="importar" class="btn btn-success">
                                    <i class="fas fa-file-import me-1"></i> Importar
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <a href="../HomePage/home.php" class="btn btn-secondary btn-lg mt-4">
            <i class="fas fa-arrow-left me-1"></i> Voltar para a Home
        </a>
    </div>

    <script src="https://kit.fontawesome.com/46c5ff4fec.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>