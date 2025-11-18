<?php
// Inicia a sessão
if(!isset($_SESSION)) session_start();
// Inclui o script de proteção e conexão
include_once('../PHP/protect.php');
include_once('../PHP/conexao.php');

$error_message = '';
$success_message = '';
$content = null; // Variável genérica para Filme ou Jogo
$ano_lancamento = 'N/A';
$media_avaliacao = 'N/A';
$comentarios = [];

$content_id = 0; 
$user_id = $_SESSION['id'] ?? 0;

// Variáveis dinâmicas de tipo
$content_type = 'movie'; // Padrão
$content_table = 'Filme';
$id_column = 'ID_Filme';
$title_column = 'Titulo_Filme';
$is_game = false;

// 1. Determinar o tipo de conteúdo (Filme ou Jogo)
if (isset($_GET['type']) && strtolower($_GET['type']) === 'game') {
    $content_type = 'game';
    $content_table = 'Jogo';
    $id_column = 'ID_Jogo';
    $title_column = 'Titulo_Jogo';
    $is_game = true;
}

// Verifica se a página foi carregada após um sucesso (PRG)
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success_message = "Avaliação e comentário enviados com sucesso!";
}

// 2. Lógica de Busca do Conteúdo (Filme/Jogo)
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $content_id = (int)$_GET['id'];
    
    // --- ADAPTAÇÃO DA SELEÇÃO DA CHAVE EXTERNA ---
    $external_id_column = '';
    if ($is_game) {
        // NOTE: VOCÊ DEVE GARANTIR QUE ESTA COLUNA EXISTA NA TABELA 'Jogo'
        $external_id_column = 'ID_GiantBomb'; 
    } else { // Filme
        $external_id_column = 'ID_TMDB';
    }

    // Consulta principal dinâmica
    // Note que a coluna URL_Capa está sendo usada para ambos, você pode precisar de URL_Capa_Jogo em Jogo
    $query = "SELECT {$id_column} AS ID, {$title_column} AS Titulo, URL_Capa, Lancamento, Resumo, {$external_id_column} AS ID_API 
              FROM {$content_table} 
              WHERE {$id_column} = ?";
    
    $stmt = mysqli_prepare($conn, $query);
    
    if ($stmt === false) {
        $error_message = "Erro ao preparar a consulta de conteúdo: " . mysqli_error($conn);
    } else {
        mysqli_stmt_bind_param($stmt, "i", $content_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result && mysqli_num_rows($result) == 1) {
            $content = mysqli_fetch_assoc($result);
            
            if (!empty($content['Lancamento']) && $content['Lancamento'] !== '0000-00-00') {
                $ano_lancamento = date('Y', strtotime($content['Lancamento']));
            }
            
            // --- BUSCA DA MÉDIA DE AVALIAÇÃO (Dinâmico) ---
            $join_column_id = $id_column; // ID_Filme ou ID_Jogo
            
            $query_media = "SELECT AVG(C.Estrelas) AS media 
                            FROM Comentario C
                            INNER JOIN ComentarioXTipo CXT ON C.ID_Comentario = CXT.ID_Comentario
                            WHERE CXT.{$join_column_id} = ?";
            
            $stmt_media = mysqli_prepare($conn, $query_media);
            mysqli_stmt_bind_param($stmt_media, "i", $content_id);
            mysqli_stmt_execute($stmt_media);
            $result_media = mysqli_stmt_get_result($stmt_media);
            
            if ($result_media && $data_media = mysqli_fetch_assoc($result_media)) {
                if ($data_media['media'] !== null) {
                    $media_avaliacao = round($data_media['media'], 1);
                }
            }
            mysqli_stmt_close($stmt_media);


            // --- BUSCA DOS COMENTÁRIOS (Dinâmico) ---
            $query_comentarios = "SELECT C.Estrelas, C.Text, C.Data, U.Nickname, U.Imagem 
                                  FROM Comentario C
                                  INNER JOIN ComentarioXTipo CXT ON C.ID_Comentario = CXT.ID_Comentario
                                  INNER JOIN Usuario U ON C.ID_User = U.ID_User
                                  WHERE CXT.{$join_column_id} = ?
                                  ORDER BY C.Data DESC";
                                  
            $stmt_comentarios = mysqli_prepare($conn, $query_comentarios);
            mysqli_stmt_bind_param($stmt_comentarios, "i", $content_id);
            mysqli_stmt_execute($stmt_comentarios);
            $result_comentarios = mysqli_stmt_get_result($stmt_comentarios);

            while ($row = mysqli_fetch_assoc($result_comentarios)) {
                $comentarios[] = $row;
            }
            mysqli_stmt_close($stmt_comentarios);

        } else {
            $error_message = $is_game ? "Jogo não encontrado ou ID inválido." : "Filme não encontrado ou ID inválido.";
        }

        if (isset($stmt)) {
            mysqli_stmt_close($stmt);
        }
    }

} else {
    $error_message = "ID do conteúdo não especificado.";
}


// --- LÓGICA DE INSERÇÃO DO COMENTÁRIO E AVALIAÇÃO (Dinâmica) ---
if ($content && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    
    if ($user_id <= 0) {
        $error_message = "Usuário não autenticado. Por favor, faça login.";
    } else {
        $comentario_text = trim($_POST['reviewText'] ?? '');
        $estrelas = (int)($_POST['ratingInput'] ?? 0);
        $data_atual = date('Y-m-d');
        $content_id_post = $content['ID'];
        
        // CORREÇÃO: Variáveis de referência para NULL/ID
        // Usamos NULL para a coluna que não está sendo utilizada
        $id_jogo_db = $is_game ? $content_id_post : NULL;
        $id_filme_db = $is_game ? NULL : $content_id_post;  
        
        $error_prefix = $is_game ? "jogo" : "filme";

        if ($estrelas < 1 || $estrelas > 5) {
            $error_message = "Por favor, selecione uma avaliação de 1 a 5 estrelas.";
        } elseif (empty($comentario_text)) {
            $error_message = "O comentário não pode estar vazio.";
        } elseif (strlen($comentario_text) > 255) {
            $error_message = "O comentário excedeu o limite de 255 caracteres.";
        } else {
            mysqli_begin_transaction($conn);

            try {
                // VERIFICAÇÃO DE DUPLICIDADE (Dinâmica)
                $check_column = $is_game ? 'ID_Jogo' : 'ID_Filme';
                $query_check = "SELECT C.ID_Comentario FROM Comentario C
                                 INNER JOIN ComentarioXTipo CXT ON C.ID_Comentario = CXT.ID_Comentario
                                 WHERE C.ID_User = ? AND CXT.{$check_column} = ?";
                $stmt_check = mysqli_prepare($conn, $query_check);
                mysqli_stmt_bind_param($stmt_check, "ii", $user_id, $content_id_post);
                mysqli_stmt_execute($stmt_check);
                mysqli_stmt_store_result($stmt_check);
                
                if (mysqli_stmt_num_rows($stmt_check) > 0) {
                    throw new Exception("Você já enviou uma avaliação para este {$error_prefix}.");
                }
                mysqli_stmt_close($stmt_check);


                // A) INSERIR NA TABELA COMENTARIO
                $curtidas_default = 0;
                $insert_comentario_query = "INSERT INTO Comentario (Curtidas, Text, Data, ID_User, Estrelas) VALUES (?, ?, ?, ?, ?)";
                $stmt_comentario = mysqli_prepare($conn, $insert_comentario_query);
                mysqli_stmt_bind_param($stmt_comentario, "issii", $curtidas_default, $comentario_text, $data_atual, $user_id, $estrelas);
                
                if (!mysqli_stmt_execute($stmt_comentario)) {
                    throw new Exception("Falha na inserção de Comentario: " . mysqli_stmt_error($stmt_comentario));
                }
                $id_comentario_novo = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt_comentario);


                // B) INSERIR NA TABELA COMENTARIOXTIPO (CORREÇÃO DE BIND FINAL)
                $insert_vinc_query = "INSERT INTO ComentarioXTipo (ID_Jogo, ID_Filme, ID_User, ID_Comentario) VALUES (?, ?, ?, ?)";
                $stmt_vinc = mysqli_prepare($conn, $insert_vinc_query);
                
                // Tipo de Bind: 'i' para INT, 's' se for NULL (o mysqli_stmt_bind_param pode ser sensível ao tipo)
                if ($is_game) {
                    // ID_Jogo é INT, ID_Filme é NULL
                    mysqli_stmt_bind_param($stmt_vinc, "iisi", $id_jogo_db, $id_filme_db, $user_id, $id_comentario_novo);
                } else {
                    // ID_Jogo é NULL, ID_Filme é INT
                    // Note: 'i' para o ID_Filme (INT) e 's' para o ID_Jogo (NULL)
                    // Vamos tentar "siii" para o filme, onde o primeiro é null (s), e o resto int.
                    mysqli_stmt_bind_param($stmt_vinc, "siii", $id_jogo_db, $id_filme_db, $user_id, $id_comentario_novo);
                }

                if (!mysqli_stmt_execute($stmt_vinc)) {
                    throw new Exception("Falha na inserção de ComentarioXTipo: " . mysqli_stmt_error($stmt_vinc));
                }
                mysqli_stmt_close($stmt_vinc);
                
                
                // C) INSERIR NA TABELA AVALIACAO
                $insert_avaliacao_query = "INSERT INTO Avaliacao (Estrelas, Data, ID_User) VALUES (?, ?, ?)";
                $stmt_avaliacao = mysqli_prepare($conn, $insert_avaliacao_query);
                mysqli_stmt_bind_param($stmt_avaliacao, "isi", $estrelas, $data_atual, $user_id);
                
                if (!mysqli_stmt_execute($stmt_avaliacao)) {
                    throw new Exception("Falha na inserção de Avaliacao: " . mysqli_stmt_error($stmt_avaliacao));
                }
                $id_avaliacao_novo = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt_avaliacao);
                
                // D) INSERIR NA TABELA AVALIACAOXIPO (CORREÇÃO DE BIND FINAL)
                $insert_av_vinc_query = "INSERT INTO AvaliacaoXTipo (ID_Jogo, ID_Filme, ID_User, ID_Avaliacao) VALUES (?, ?, ?, ?)";
                $stmt_av_vinc = mysqli_prepare($conn, $insert_av_vinc_query);
                
                // Bind: 's' para a coluna NULL (ID_Jogo/ID_Filme), 'i' para os IDs não NULL.
                if ($is_game) {
                    // ID_Jogo é INT, ID_Filme é NULL
                    mysqli_stmt_bind_param($stmt_av_vinc, "iisi", $id_jogo_db, $id_filme_db, $user_id, $id_avaliacao_novo);
                } else {
                    // ID_Jogo é NULL, ID_Filme é INT
                    mysqli_stmt_bind_param($stmt_av_vinc, "siii", $id_jogo_db, $id_filme_db, $user_id, $id_avaliacao_novo);
                }

                if (!mysqli_stmt_execute($stmt_av_vinc)) {
                    throw new Exception("Falha na inserção de AvaliacaoXTipo: " . mysqli_stmt_error($stmt_av_vinc));
                }
                mysqli_stmt_close($stmt_av_vinc);

                mysqli_commit($conn);
                
                // Post/Redirect/Get (PRG) para evitar reenvio (inclui o 'type')
                header("Location: avaliacao.php?type={$content_type}&id={$content_id_post}&success=1");
                exit();

            } catch (Exception $e) {
                mysqli_rollback($conn);
                // Exibe o erro SQL detalhado para depuração
                $error_message = "Erro ao salvar avaliação. Tente novamente: " . $e->getMessage(); 
            }
        }
    }
}


// 3. Lógica para buscar a imagem do usuário (Mantida e Correta)
$user_image_src = '../Imagens/user.webp'; 
$is_admin = (isset($_SESSION['nivel']) && $_SESSION['nivel'] == 2); 

if ($user_id > 0) {
    $query_user = "SELECT Imagem FROM Usuario WHERE ID_User = ?";
    $stmt_user = mysqli_prepare($conn, $query_user);
    mysqli_stmt_bind_param($stmt_user, "i", $user_id);
    mysqli_stmt_execute($stmt_user);
    $result_user = mysqli_stmt_get_result($stmt_user);

    if ($result_user && mysqli_num_rows($result_user) > 0) {
        $user_data_img = mysqli_fetch_assoc($result_user);
        if (!empty($user_data_img['Imagem'])) {
            $user_image_src = 'data:image/jpeg;base64,' . base64_encode($user_data_img['Imagem']);
        }
    }
    mysqli_stmt_close($stmt_user);
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ReviewIt | <?php echo $content ? htmlspecialchars($content['Titulo']) : 'Detalhes'; ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Itim&family=League+Spartan:wght@100..900&family=Lilita+One&family=Pacifico&family=Rubik+Wet+Paint&family=Tiny5&display=swap"
        rel="stylesheet">
        <link rel="shortcut icon" href="../Imagens/ReviewIT_logoicon.png" type="image/x-icon">
    
    <script src="https://kit.fontawesome.com/46c5ff4fec.js" crossorigin="anonymous"></script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-LN+7fdVzj6u52u30Kp6M/trliBMCMKTyK833zpbD+pXdCLuTusPj697FH4R/5mcr" crossorigin="anonymous">
        <link rel="stylesheet" href="../css/styleAvaliacao.css">

</head>
<body>

    <header class="p-3 mb-3">
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start"> <a
                        href="../HomePage/home.php"
                        class="d-flex align-items-center mb-2 mb-lg-0 link-body-emphasis text-decoration-none">
                        <img src="../Imagens/ReviewIT_logopng2.png" class="bi me-2" width="150" height="65"
                            alt="ReviewIT Logo">
                        </img>
                </a>
                <ul class="nav col-12 col-lg-auto me-lg-auto mb-2 justify-content-center mb-md-0">
                    <li><a href="../Pages/filmes.php" class="nav-link px-2 text-active">Filmes</a></li>
                    <li><a href="../Pages/jogos.php" class="nav-link px-2 link-body-emphasis">Jogos</a></li>
                    <li><a href="../Pages/sobre.php" class="nav-link px-2 link-body-emphasis">Sobre nós</a></li>
                </ul>
                <div class="dropdown text-end"> <a href="#"
                        class="d-block link-body-emphasis text-decoration-none dropdown-toggle"
                        data-bs-toggle="dropdown" aria-expanded="false"> <img src="<?php echo $user_image_src; ?>" alt="Foto de Perfil"
                            width="32" height="32" class="rounded-circle" style="object-fit: cover; background-color: #212529;"> </a>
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


    <div class="container mt-5">
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success" role="alert" id="successAlert">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($error_message) && !isset($_GET['success'])): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo htmlspecialchars($error_message); ?>
                <p class="mt-2"><a href="../HomePage/home.php" class="alert-link">Voltar para a página inicial.</a></p>
            </div>
        <?php endif; ?>
        
        <?php if ($content): ?>
            
            <div class="row">
                <div class="col-md-4 sticky-container">
                    <div class="card">
                        <img src="<?php echo htmlspecialchars($content['URL_Capa']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($content['Titulo']); ?>">
                        <div class="card-body">
                            <h5 class="card-title text-center"><?php echo htmlspecialchars($content['Titulo']); ?></h5>
                            <div class="text-center mt-3">
                                <h3 style="color: gold;"><?php echo $media_avaliacao; ?>/5.0</h3>
                                <p class="text-muted">Média do Usuário</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <h1 class="mb-3 text-light"><?php echo htmlspecialchars($content['Titulo']); ?></h1>
                    
                    <p class="lead text-light">
                        <?php echo nl2br(htmlspecialchars($content['Resumo'])); ?> 
                    </p>
                    
                    <p class="text-light">
                        <strong>Lançamento:</strong> <?php echo htmlspecialchars(date('d/m/Y', strtotime($content['Lancamento']))); ?>
                    </p>
                    
                    <p class="text-light"><strong>Tipo:</strong> <?php echo $is_game ? 'Jogo' : 'Filme'; ?></p>

                    <form method="POST" action="avaliacao.php?type=<?php echo $content_type; ?>&id=<?php echo $content['ID']; ?>" class="comment-section" id="reviewForm">
                        <input type="hidden" name="ratingInput" id="ratingInput" value="0">
                        <input type="hidden" name="submit_review" value="1">

                        <label class="form-label text-light">Sua Avaliação:</label>
                        <div class="rating-stars text-light mb-3">
                            <i class="far fa-star" data-rating="1"></i>
                            <i class="far fa-star" data-rating="2"></i>
                            <i class="far fa-star" data-rating="3"></i>
                            <i class="far fa-star" data-rating="4"></i>
                            <i class="far fa-star" data-rating="5"></i>
                        </div>

                        <label for="reviewText" class="form-label text-light">Comentário:</label>
                        <textarea class="form-control" id="reviewText" name="reviewText" rows="2" placeholder="Escreva seu comentário aqui..." required></textarea>
                        <button type="submit" class="btn btn-primary mt-3">Enviar Avaliação</button>
                    </form>

                    <hr class="mt-5" style="border-color: #333;">

                    <h2 class="text-light mb-4">Comentários (<?php echo count($comentarios); ?>)</h2>

                    <?php if (empty($comentarios)): ?>
                        <div class="alert alert-info" style="background-color: #3b3644; border: none; color: white;">
                            Seja o primeiro a avaliar este <?php echo $is_game ? 'jogo' : 'filme'; ?>!
                        </div>
                    <?php else: ?>
                        <?php foreach ($comentarios as $review): ?>
                            <div class="review-item">
                                <div class="review-header">
                                    <?php 
    $review_user_img = '../Imagens/user.webp';
    if (isset($review['Imagem']) && !empty($review['Imagem'])) {
        $review_user_img = 'data:image/jpeg;base64,' . base64_encode($review['Imagem']);
    }
?>
                                    <img src="<?php echo $review_user_img; ?>" class="rounded-circle review-user-img" alt="Avatar de <?php echo htmlspecialchars($review['Nickname']); ?>" style="object-fit: cover; background-color: #212529;">
                                    
                                    <div>
                                        <strong><?php echo htmlspecialchars($review['Nickname']); ?></strong>
                                        <p class="text-muted mb-0" style="font-size: 0.8rem;">
                                            <?php echo date('d/m/Y', strtotime($review['Data'])); ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="review-rating-display mb-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="<?php echo ($i <= $review['Estrelas'] ? 'fas' : 'far'); ?> fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                                <p><?php echo nl2br(htmlspecialchars($review['Text'])); ?></p>
                                <button class="btn btn-sm btn-outline-secondary" disabled>Curtir (0)</button>
                                <button class="btn btn-sm btn-outline-secondary" disabled>Responder</button>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                </div>
            </div>

        <?php endif; ?>
    </div>

    <footer class="text-center text-lg-start text-muted mt-5">
        <section class="d-flex justify-content-center justify-content-lg-between p-4 border-bottom">
            <div class="me-5 d-none d-lg-block">
                <span>Conecte-se conosco nas redes sociais:</span>
            </div>
            <div>
                <a href="#" class="me-4 text-reset" aria-label="Facebook">
                    <i class="fab fa-facebook-f"></i>
                </a>
                <a href="#" class="me-4 text-reset" aria-label="Twitter">
                    <i class="fab fa-twitter"></i>
                </a>
                <a href="#" class="me-4 text-reset" aria-label="Google">
                    <i class="fab fa-google"></i>
                </a>
                <a href="#" class="me-4 text-reset" aria-label="Instagram">
                    <i class="fab fa-instagram"></i>
                </a>
                <a href="#" class="me-4 text-reset" aria-label="LinkedIn">
                    <i class="fab fa-linkedin"></i>
                </a>
                <a href="#" class="me-4 text-reset" aria-label="GitHub">
                    <i class="fab fa-github"></i>
                </a>
            </div>
        </section>
        <div class="text-center p-4" style="background-color: rgba(0, 0, 0, 0.05);">
            © 2024 Copyright:
            <a class="text-reset fw-bold" href="https://reviewitsite.netlify.app/">ReviewIt.com</a>
        </div>
    </footer>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const stars = document.querySelectorAll('.rating-stars .fa-star');
            const ratingInput = document.getElementById('ratingInput'); // Campo oculto
            const reviewText = document.getElementById('reviewText');
            
            let selectedRating = 0;

            // Função para atualizar a aparência das estrelas
            function updateStars(ratingToDisplay) {
                stars.forEach(star => {
                    const starRating = parseInt(star.dataset.rating);
                    if (starRating <= ratingToDisplay) {
                        star.classList.remove('far');
                        star.classList.add('fas');
                    } else {
                        star.classList.remove('fas'); 
                        star.classList.add('far');
                    }
                });
            }

            // Atribui eventos de mouse para hover
            stars.forEach(star => {
                star.addEventListener('mouseover', function() {
                    const hoverRating = parseInt(this.dataset.rating);
                    updateStars(hoverRating);
                });

                star.addEventListener('mouseout', function() {
                    updateStars(selectedRating); // Retorna ao estado selecionado
                });

                star.addEventListener('click', function() {
                    selectedRating = parseInt(this.dataset.rating);
                    updateStars(selectedRating);
                    // ATUALIZA O CAMPO OCULTO COM A AVALIAÇÃO SELECIONADA
                    ratingInput.value = selectedRating;
                });
            });

            // Inicializa as estrelas no carregamento
            updateStars(selectedRating);
            
            // --- Lógica de limpeza do PRG ---
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('success') && urlParams.get('success') == '1') {
                // Remove a mensagem de sucesso após 3 segundos (opcional)
                setTimeout(() => {
                    const successAlert = document.getElementById('successAlert');
                    if (successAlert) {
                        successAlert.remove();
                    }
                }, 3000);
                
                // Limpa o estado do formulário e a URL após o redirecionamento PRG
                reviewText.value = '';
                
                // Mantém o 'type' e 'id' na URL
                if (window.history.replaceState) {
                    const cleanUrl = window.location.href.split('&success=')[0];
                    window.history.replaceState({path: cleanUrl}, '', cleanUrl);
                }
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>