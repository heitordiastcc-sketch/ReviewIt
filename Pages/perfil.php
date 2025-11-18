<?php
// Inicia a sessão para acessar os dados do usuário
if(!isset($_SESSION)) session_start();
// Inclui o script de proteção para garantir que o usuário esteja logado
include_once('../PHP/protect.php');
// Inclui a conexão com o banco de dados
include_once('../PHP/conexao.php');

// --- BUSCA DE DADOS REAIS DO BANCO DE DADOS ---

$user_id = $_SESSION['id'];
// Imagem padrão inicial. Será substituída pelo valor do banco ou pelo fallback
$user_image_src = '../Imagens/user.webp'; 

// Mantém a verificação de admin através da variável de sessão (que é a forma correta)
$is_admin = (isset($_SESSION['nivel']) && $_SESSION['nivel'] == 2); 

// 1. Buscar dados do perfil do usuário (Nickname, Biografia, Imagem)
$user_profile = [];
$query_user = "SELECT Nickname, Biografia, Imagem FROM Usuario WHERE ID_User = ?";
$stmt_user = mysqli_prepare($conn, $query_user);
mysqli_stmt_bind_param($stmt_user, "i", $user_id);
mysqli_stmt_execute($stmt_user);
$result_user = mysqli_stmt_get_result($stmt_user);

if ($result_user && mysqli_num_rows($result_user) > 0) {
    $user_data = mysqli_fetch_assoc($result_user);
    $user_profile['nickname'] = $user_data['Nickname'];
    
    // CORREÇÃO: Se a biografia for NULL ou vazia, define como string vazia ('').
    $user_profile['biografia'] = $user_data['Biografia'] ?? '';
    
    // Se a biografia estiver vazia aqui no PERFIL, usamos a mensagem para exibição:
    $display_biografia = $user_profile['biografia'] ?: 'Nenhuma biografia adicionada.';

    // Processa a imagem (Assumindo que Imagem na tabela Usuario é um BLOB)
    if (!empty($user_data['Imagem'])) {
        // Armazena a imagem Base64
        $user_profile['imagem'] = 'data:image/jpeg;base64,' . base64_encode($user_data['Imagem']);
        
        // CORREÇÃO ESSENCIAL: Atualiza a variável $user_image_src com o valor Base64
        $user_image_src = $user_profile['imagem']; 
    } else {
        // Usa a imagem padrão
        $user_profile['imagem'] = '../Imagens/user.webp';
        // A variável $user_image_src já tem o valor padrão.
    }
} else {
    // Fallback caso o usuário não seja encontrado (pouco provável se logado)
    $user_profile = ['nickname' => 'Usuário', 'biografia' => '', 'imagem' => '../Imagens/user.webp'];
    $display_biografia = 'Nenhuma biografia adicionada.';
}

// 2. BUSCA CORRIGIDA: Avaliações recentes do usuário (Filmes E Jogos)
$rated_content = [];

$query_content = "SELECT 
                    a.Estrelas AS rating,
                    COALESCE(at.ID_Filme, at.ID_Jogo) AS id,
                    CASE 
                        WHEN at.ID_Filme IS NOT NULL THEN f.Titulo_Filme 
                        WHEN at.ID_Jogo IS NOT NULL THEN j.Titulo_Jogo 
                        ELSE 'Conteúdo Removido' 
                    END AS title,
                    CASE 
                        WHEN at.ID_Filme IS NOT NULL THEN f.URL_Capa 
                        WHEN at.ID_Jogo IS NOT NULL THEN j.URL_Capa 
                        ELSE '../Imagens/default-content.png' 
                    END AS image,
                    CASE 
                        WHEN at.ID_Filme IS NOT NULL THEN 'movie' 
                        WHEN at.ID_Jogo IS NOT NULL THEN 'game' 
                        ELSE 'unknown' 
                    END AS type
                FROM Avaliacao a
                JOIN AvaliacaoXTipo at ON a.ID_Avaliacao = at.ID_Avaliacao
                LEFT JOIN Filme f ON at.ID_Filme = f.ID_Filme
                LEFT JOIN Jogo j ON at.ID_Jogo = j.ID_Jogo
                WHERE a.ID_User = ?
                ORDER BY a.Data DESC
                LIMIT 8";

$stmt_content = mysqli_prepare($conn, $query_content);
if ($stmt_content) {
    mysqli_stmt_bind_param($stmt_content, "i", $user_id);
    mysqli_stmt_execute($stmt_content);
    $result_content = mysqli_stmt_get_result($stmt_content);

    if ($result_content && mysqli_num_rows($result_content) > 0) {
        while ($row = mysqli_fetch_assoc($result_content)) {
            // Tratamento da imagem: assume que 'image' retorna um caminho/URL
            if (empty($row['image'])) {
                $row['image'] = '../Imagens/default-content.png'; // Imagem padrão
            }
            $rated_content[] = $row;
        }
    }
} else {
    error_log("Erro ao preparar query 'get_rated_content': " . mysqli_error($conn));
}


// 3. BUSCA CORRIGIDA: Comentários postados pelo usuário (Filmes E Jogos)
$comments = [];
$query_comments = "SELECT 
                      c.Text AS comment, 
                      DATE_FORMAT(c.Data, '%d/%m/%Y') AS date,
                      COALESCE(ct.ID_Filme, ct.ID_Jogo) AS id,
                      CASE 
                          WHEN ct.ID_Filme IS NOT NULL THEN f.Titulo_Filme 
                          WHEN ct.ID_Jogo IS NOT NULL THEN j.Titulo_Jogo 
                          ELSE 'Conteúdo Removido' 
                      END AS title,
                      CASE 
                          WHEN ct.ID_Filme IS NOT NULL THEN 'movie' 
                          WHEN ct.ID_Jogo IS NOT NULL THEN 'game' 
                          ELSE 'unknown' 
                      END AS type
                    FROM Comentario c
                    JOIN ComentarioXTipo ct ON c.ID_Comentario = ct.ID_Comentario
                    LEFT JOIN Filme f ON ct.ID_Filme = f.ID_Filme 
                    LEFT JOIN Jogo j ON ct.ID_Jogo = j.ID_Jogo
                    WHERE c.ID_User = ?
                    ORDER BY c.Data DESC";

$stmt_comments = mysqli_prepare($conn, $query_comments);
if ($stmt_comments) {
    mysqli_stmt_bind_param($stmt_comments, "i", $user_id);
    mysqli_stmt_execute($stmt_comments);
    $result_comments = mysqli_stmt_get_result($stmt_comments);

    if ($result_comments) {
        while ($row = mysqli_fetch_assoc($result_comments)) {
            $comments[] = $row;
        }
    }
} else {
    error_log("Erro ao preparar query 'get_user_comments': " . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil de <?php echo htmlspecialchars($user_profile['nickname']); ?> - ReviewIt</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@100..900&display=swap" rel="stylesheet">
    <link rel="shortcut icon" href="../Imagens/ReviewIT_logoicon.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <link rel="stylesheet" href="../css/home.css">
    <link rel="stylesheet" href="../css/perfil.css"> 

    <style>
        /* Força a cor e o tamanho do texto da navegação padrão */
        .header .nav .nav-link {
            font-size: 18px !important; 
            font-weight: 600 !important;
            color: #ffffff !important; 
        }

        /* Aplica a cor de fundo exata do botão 'Criar Conteúdo' */
        .header .nav .admin-link {
            /* Cor ajustada para o tom marrom-oliva escuro da imagem */
            background-color: #4A4128 !important; 
            color: white !important; 
            border-radius: 6px; 
            padding: 8px 16px !important;
        }

        /* Garante o efeito visual de hover */
        .header .nav .admin-link:hover {
            background-color: #584d33 !important; 
            transform: none; 
        }
    </style>
</head>
<body>


    <header class="p-3 mb-3 header">
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start">
                <a href="../HomePage/home.php" class="d-flex align-items-center mb-2 mb-lg-0 text-decoration-none">
                    <img src="../Imagens/ReviewIT_logopng2.png" class="bi me-2" width="150" height="65" alt="ReviewIt Logo">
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

                <form class="col-12 col-lg-auto mb-lg-0 me-lg-3" role="search" method="GET" action="../Pages/search.php">
                    <input type="search" name="query" class="form-control" placeholder="Buscar..." aria-label="Search" required>
                </form>
                <div class="dropdown text-end"> 
                    <a href="#" class="d-block link-body-emphasis text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"> 
                        <img src="<?php echo htmlspecialchars($user_image_src); ?>" alt="Foto de Perfil"
                                 width="32" height="32" class="rounded-circle" style="object-fit: cover; background-color: #212529;"> 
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

    <main class="container">
        <section class="profile-header text-center text-md-start">
            <div class="row align-items-center">
                <div class="col-md-3 text-center">
                    <img src="<?php echo htmlspecialchars($user_profile['imagem']); ?>" alt="Foto de Perfil" class="profile-pic">
                </div>
                <div class="col-md-9">
                    <h1 class="display-4"><?php echo htmlspecialchars($user_profile['nickname']); ?></strong></h1>
                    <p class="lead"><?php echo htmlspecialchars($display_biografia); ?></p>
                </div>
            </div>
        </section>

        <section class="my-5">
            <h2 class="section-title">Conteúdos Avaliados Recentemente</h2>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
                <?php if (empty($rated_content)): ?>
                    <div class="col-12">
                        <p class="text-muted text-center">Nenhum conteúdo avaliado ainda.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($rated_content as $content): ?>
                    <div class="col">
                        <a href="../Pages/avaliacao.php?type=<?php echo $content['type']; ?>&id=<?php echo $content['id']; ?>" class="card movie-card h-100 text-decoration-none text-white">
                            <img src="<?php echo htmlspecialchars($content['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($content['title']); ?>" style="height: 300px; object-fit: cover;">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($content['title']); ?></h5>
                                <small class="text-muted">Tipo: <?php echo ($content['type'] == 'movie' ? 'Filme' : 'Jogo'); ?></small>
                                <div class="rating mt-2">
                                    <?php for ($i = 0; $i < 5; $i++): ?>
                                        <i class="fa-star <?php echo ($i < $content['rating']) ? 'fas' : 'far'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <section class="my-5">
            <h2 class="section-title">Comentários Recentes</h2>
            <?php if (empty($comments)): ?>
                <p class="text-muted text-center">Nenhum comentário postado ainda.</p>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                <a href="../Pages/avaliacao.php?type=<?php echo $comment['type']; ?>&id=<?php echo $comment['id']; ?>" class="text-decoration-none text-white comment-link d-block">
                    <div class="comment-box">
                        <h5>Sobre "<?php echo htmlspecialchars($comment['title']); ?>" 
                        <small class="text-muted">(<?php echo ($comment['type'] == 'movie' ? 'Filme' : 'Jogo'); ?>)</small></h5>
                        <p>"<?php echo htmlspecialchars($comment['comment']); ?>"</p>
                        <small class="text-muted">Postado em: <?php echo htmlspecialchars($comment['date']); ?></small>
                    </div>
                </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>

    <script src="https://kit.fontawesome.com/46c5ff4fec.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>