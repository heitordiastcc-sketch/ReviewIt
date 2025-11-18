<?php
// Inicia a sessão e inclui a conexão
if(!isset($_SESSION)) session_start();
include_once('../PHP/conexao.php'); 

// 🛑 1. VERIFICAÇÃO DE ACESSO ADMINISTRADOR
if (!isset($_SESSION['id']) || $_SESSION['nivel'] != 2) {
    header("Location: ../HomePage/home.php"); 
    exit();
}

// 2. OBTÉM O ID DO USUÁRIO DA URL
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id === 0) {
    // Redireciona de volta se não houver ID
    header("Location: paineladmin.php");
    exit();
}

// Inicializa variáveis
$usuario_detalhes = [];
$avaliacoes_filmes = []; 
$avaliacoes_jogos = [];  
$comentarios = [];

// 3. CONSULTA DOS DETALHES DO USUÁRIO
if (isset($conn)) {
    // Usando Nivel_Acesso
    $sql_user = "SELECT ID_User, Nickname, Email_User, Imagem, Nivel_Acesso 
                 FROM Usuario WHERE ID_User = ?";
    $stmt_user = mysqli_prepare($conn, $sql_user);
    if ($stmt_user) {
        mysqli_stmt_bind_param($stmt_user, "i", $user_id);
        mysqli_stmt_execute($stmt_user);
        $result_user = mysqli_stmt_get_result($stmt_user);
        $usuario_detalhes = mysqli_fetch_assoc($result_user);
        mysqli_stmt_close($stmt_user);
    }
    
    // Se o usuário não existir, interrompe
    if (empty($usuario_detalhes)) {
        echo "<script>alert('Usuário não encontrado.'); window.location.href='paineladmin.php';</script>";
        exit();
    }
    
    // =========================================================
    // 4. CONSULTA DAS AVALIAÇÕES (SEPARADAS POR TIPO)
    // =========================================================
    
    // A. Consultas para Avaliações de FILMES
    $sql_avaliacoes_filmes_q = "
        SELECT A.Estrelas AS Nota_Avaliacao, F.Titulo_Filme AS Titulo 
        FROM avaliacao A
        JOIN avaliacaoxtipo AXT ON A.ID_Avaliacao = AXT.ID_Avaliacao
        JOIN Filme F ON AXT.ID_Filme = F.ID_Filme
        WHERE A.ID_User = ?
    ";
    $stmt_avaliacoes_filmes = mysqli_prepare($conn, $sql_avaliacoes_filmes_q);
    
    if ($stmt_avaliacoes_filmes) {
        mysqli_stmt_bind_param($stmt_avaliacoes_filmes, "i", $user_id);
        mysqli_stmt_execute($stmt_avaliacoes_filmes);
        $result_filmes = mysqli_stmt_get_result($stmt_avaliacoes_filmes);
        while ($row = mysqli_fetch_assoc($result_filmes)) {
            $avaliacoes_filmes[] = $row; // POPULA ARRAY DE FILMES
        }
        mysqli_stmt_close($stmt_avaliacoes_filmes);
    }
    
    // B. Consultas para Avaliações de JOGOS
    $sql_avaliacoes_jogos_q = "
        SELECT A.Estrelas AS Nota_Avaliacao, J.Titulo_Jogo AS Titulo
        FROM avaliacao A
        JOIN avaliacaoxtipo AXT ON A.ID_Avaliacao = AXT.ID_Avaliacao
        JOIN Jogo J ON AXT.ID_Jogo = J.ID_Jogo
        WHERE A.ID_User = ?
    ";
    $stmt_avaliacoes_jogos = mysqli_prepare($conn, $sql_avaliacoes_jogos_q);
    
    if ($stmt_avaliacoes_jogos) {
        mysqli_stmt_bind_param($stmt_avaliacoes_jogos, "i", $user_id);
        mysqli_stmt_execute($stmt_avaliacoes_jogos);
        $result_jogos = mysqli_stmt_get_result($stmt_avaliacoes_jogos);
        while ($row = mysqli_fetch_assoc($result_jogos)) {
            $avaliacoes_jogos[] = $row; // POPULA ARRAY DE JOGOS
        }
        mysqli_stmt_close($stmt_avaliacoes_jogos);
    }
    
    
    // =========================================================
    // 5. CONSULTA DOS COMENTÁRIOS 
    // =========================================================

    // Consulta para Comentários de Filmes
    $sql_comentarios_filmes = "
        SELECT C.Text AS Conteudo_Comentario, C.Data AS Data_Comentario, F.Titulo_Filme AS Titulo, 'Filme' AS Tipo 
        FROM comentario C
        JOIN comentarioxtipo CXT ON C.ID_Comentario = CXT.ID_Comentario
        JOIN Filme F ON CXT.ID_Filme = F.ID_Filme
        WHERE C.ID_User = ?
        ORDER BY C.Data DESC
    ";
    
    // Consulta para Comentários de Jogos
    $sql_comentarios_jogos = "
        SELECT C.Text AS Conteudo_Comentario, C.Data AS Data_Comentario, J.Titulo_Jogo AS Titulo, 'Jogo' AS Tipo 
        FROM comentario C
        JOIN comentarioxtipo CXT ON C.ID_Comentario = CXT.ID_Comentario
        JOIN Jogo J ON CXT.ID_Jogo = J.ID_Jogo
        WHERE C.ID_User = ?
        ORDER BY C.Data DESC
    ";
    
    // Combina e executa as consultas de Comentários (popula o array $comentarios)
    $stmt_comentarios_filmes = mysqli_prepare($conn, $sql_comentarios_filmes);
    $stmt_comentarios_jogos = mysqli_prepare($conn, $sql_comentarios_jogos);
    
    if ($stmt_comentarios_filmes && $stmt_comentarios_jogos) {
        // Filmes
        mysqli_stmt_bind_param($stmt_comentarios_filmes, "i", $user_id);
        mysqli_stmt_execute($stmt_comentarios_filmes);
        $result_com_filmes = mysqli_stmt_get_result($stmt_comentarios_filmes);
        while ($row = mysqli_fetch_assoc($result_com_filmes)) {
            $comentarios[] = $row;
        }
        mysqli_stmt_close($stmt_comentarios_filmes);
        
        // Jogos
        mysqli_stmt_bind_param($stmt_comentarios_jogos, "i", $user_id);
        mysqli_stmt_execute($stmt_comentarios_jogos);
        $result_com_jogos = mysqli_stmt_get_result($stmt_comentarios_jogos);
        while ($row = mysqli_fetch_assoc($result_com_jogos)) {
            $comentarios[] = $row;
        }
        mysqli_stmt_close($stmt_comentarios_jogos);
    }
    
    // Fecha a conexão
    mysqli_close($conn);
} 

// Determina informações do usuário para exibição
$caminho_foto = !empty($usuario_detalhes['Imagem']) ? 'data:image/jpeg;base64,' . base64_encode($usuario_detalhes['Imagem']) : '../Imagens/default_profile.png';
$nivel_acesso = ($usuario_detalhes['Nivel_Acesso'] == 2) ? 'Administrador' : 'Usuário Padrão';
$total_avaliacoes = count($avaliacoes_filmes) + count($avaliacoes_jogos);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes do Usuário: <?php echo htmlspecialchars($usuario_detalhes['Nickname']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="shortcut icon" href="../Imagens/ReviewIT_logoicon.png" type="image/x-icon">    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #0F0F0F;
            --bg-card: #1A1A1A;
            --bg-secondary: #2D2D2D;
            --text-light: #FFFFFF;
            --border-light: #333333;
            --accent-info: #17a2b8;
            --accent-warning: #FFC107;
        }
        body { background-color: var(--bg-dark); color: var(--text-light); }
        .container.mt-5 { background: var(--bg-card); padding: 2.5rem; border-radius: 12px; border: 1px solid var(--border-light); margin-top: 2rem !important; }
        h1 { color: var(--accent-warning); margin-bottom: 1.5rem; border-bottom: 2px solid var(--accent-warning); padding-bottom: 10px; }
        h3 { color: var(--accent-info); margin-top: 2rem; border-bottom: 1px dashed var(--border-light); padding-bottom: 5px; }
        .profile-img-large { width: 100px; height: 100px; object-fit: cover; border-radius: 50%; border: 3px solid var(--accent-info); }
        .card { background: var(--bg-secondary); border: 1px solid var(--border-light); }
        .list-group-item { background-color: var(--bg-secondary); border-color: var(--border-light); color: var(--text-light); }
        .badge-nota { font-size: 1.1em; padding: 5px 10px; background-color: var(--accent-warning); color: var(--bg-dark); }
        .comentario-box { background-color: var(--bg-dark); padding: 15px; border-radius: 8px; margin-bottom: 15px; border-left: 3px solid var(--accent-info); }
        .comentario-meta { font-size: 0.85em; color: #aaa; margin-top: 5px; }
        .btn-info { background-color: var(--accent-info); border-color: var(--accent-info); }
        .nav-link.active { background-color: var(--bg-card) !important; color: var(--accent-info) !important; border-color: var(--accent-info) !important; }
        .nav-link { color: #888; }
        
        /* Estilo para o título (que antes era negrito) */
        .content-title { font-weight: 600; }
    </style>
</head>
<body>
    <div class="container mt-5">
        <h1><i class="fas fa-user-circle me-2"></i> Detalhes do Usuário</h1>
        
        <a href="paineladmin.php" class="btn btn-secondary mb-4"><i class="fas fa-arrow-left me-2"></i> Voltar ao Painel</a>

        <div class="card p-4 mb-4">
            <div class="row align-items-center">
                <div class="col-md-2 text-center">
                    <img src="<?php echo $caminho_foto; ?>" class="profile-img-large" alt="Foto de Perfil">
                </div>
                <div class="col-md-10">
                    <h2><?php echo htmlspecialchars($usuario_detalhes['Nickname']); ?></h2>
                    <p class="text-muted mb-1"><i class="fas fa-envelope me-2"></i> Email: <?php echo htmlspecialchars($usuario_detalhes['Email_User']); ?></p>
                    <p class="mb-0"><i class="fas fa-shield-alt me-2"></i> Nível de Acesso: <strong><?php echo $nivel_acesso; ?></strong></p>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs" id="userTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="avaliacoes-filmes-tab" data-bs-toggle="tab" data-bs-target="#avaliacoes-filmes" type="button" role="tab" aria-controls="avaliacoes-filmes" aria-selected="true">
                    <i class="fas fa-film me-1"></i> Avaliações (Filmes: <?php echo count($avaliacoes_filmes); ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="avaliacoes-jogos-tab" data-bs-toggle="tab" data-bs-target="#avaliacoes-jogos" type="button" role="tab" aria-controls="avaliacoes-jogos" aria-selected="false">
                    <i class="fas fa-gamepad me-1"></i> Avaliações (Jogos: <?php echo count($avaliacoes_jogos); ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="comentarios-tab" data-bs-toggle="tab" data-bs-target="#comentarios" type="button" role="tab" aria-controls="comentarios" aria-selected="false">
                    <i class="fas fa-comment-dots me-1"></i> Comentários (<?php echo count($comentarios); ?>)
                </button>
            </li>
        </ul>

        <div class="tab-content pt-3">
            
            <div class="tab-pane fade show active" id="avaliacoes-filmes" role="tabpanel" aria-labelledby="avaliacoes-filmes-tab">
                <h3>Avaliações de Filmes</h3>
                <?php if (empty($avaliacoes_filmes)): ?>
                    <div class="alert alert-info mt-3">Este usuário ainda não avaliou nenhum filme.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush mt-3">
                        <?php foreach ($avaliacoes_filmes as $avaliacao): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-secondary me-2">Filme</span>
                                    <span class="content-title"><?php echo htmlspecialchars($avaliacao['Titulo']); ?></span> </div>
                                <span class="badge badge-nota">
                                    <i class="fas fa-star me-1"></i> 
                                    <?php echo number_format($avaliacao['Nota_Avaliacao'], 1, ',', ''); ?> / 5
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="tab-pane fade" id="avaliacoes-jogos" role="tabpanel" aria-labelledby="avaliacoes-jogos-tab">
                <h3>Avaliações de Jogos</h3>
                <?php if (empty($avaliacoes_jogos)): ?>
                    <div class="alert alert-info mt-3">Este usuário ainda não avaliou nenhum jogo.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush mt-3">
                        <?php foreach ($avaliacoes_jogos as $avaliacao): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-secondary me-2">Jogo</span>
                                    <span class="content-title"><?php echo htmlspecialchars($avaliacao['Titulo']); ?></span> </div>
                                <span class="badge badge-nota">
                                    <i class="fas fa-star me-1"></i> 
                                    <?php echo number_format($avaliacao['Nota_Avaliacao'], 1, ',', ''); ?> / 5
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="tab-pane fade" id="comentarios" role="tabpanel" aria-labelledby="comentarios-tab">
                <h3>Comentários em Filmes e Jogos</h3>
                <?php if (empty($comentarios)): ?>
                    <div class="alert alert-info mt-3">Este usuário ainda não realizou nenhum comentário.</div>
                <?php else: ?>
                    <div class="mt-3">
                        <?php foreach ($comentarios as $comentario): ?>
                            <div class="comentario-box shadow-sm">
                                <p class="mb-1">
                                    <span class="badge bg-warning text-dark me-2"><?php echo htmlspecialchars($comentario['Tipo']); ?></span>
                                    Comentário em: <span class="content-title"><?php echo htmlspecialchars($comentario['Titulo']); ?></span> </p>
                                <p class="text-light fs-6 mt-2"><?php echo nl2br(htmlspecialchars($comentario['Conteudo_Comentario'])); ?></p>
                                <p class="comentario-meta">Postado em: <?php echo date('d/m/Y H:i:s', strtotime($comentario['Data_Comentario'])); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>