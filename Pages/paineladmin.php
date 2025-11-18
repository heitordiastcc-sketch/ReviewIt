<?php
// Inicia a sessão no início do script
if(!isset($_SESSION)) session_start();

// 1. CONFIGURAÇÃO DO CAMINHO RAIZ DO PROJETO 
// ⚠️ ATENÇÃO: Verifique este caminho!
define('PROJECT_ROOT', '/'); 

// 2. Inclua a conexão com o banco de dados
// Certifique-se de que este caminho está correto
include_once('../PHP/conexao.php'); 

// VERIFICAÇÃO DE CONEXÃO (Ajuda a diagnosticar falhas)
if (isset($conn) && mysqli_connect_errno()) {
    die("Falha na conexão com o banco de dados: " . mysqli_connect_error());
}

// 🛑 3. VERIFICAÇÃO DE ACESSO ADMINISTRADOR
if (!isset($_SESSION['id']) || $_SESSION['nivel'] != 2) {
    // Usando caminho relativo para o redirecionamento de segurança
    header("Location: ../HomePage/home.php"); 
    exit();
}


// =======================================================
// 4. LÓGICA DE REMOÇÃO DE CONTEÚDO E USUÁRIOS (COM DELEÇÃO EM CASCATA)
// =======================================================
$message_type = '';
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($conn)) {
    $item_id = 0;
    $table = '';
    $id_col = '';
    $item_title_col = '';
    $item_type = '';
    $fk_column = ''; // Coluna de chave estrangeira a ser usada nas tabelas de relação

    // A) Lógica de Remoção de Filme
    if (isset($_POST['remove_filme_id'])) {
        $item_id = (int)$_POST['remove_filme_id'];
        $table = 'Filme';
        $id_col = 'ID_Filme';
        $item_title_col = 'Titulo_Filme';
        $item_type = 'filme';
        $fk_column = 'ID_Filme';
    } 
    // B) Lógica de Remoção de Jogo
    elseif (isset($_POST['remove_jogo_id'])) {
        $item_id = (int)$_POST['remove_jogo_id'];
        $table = 'Jogo';
        $id_col = 'ID_Jogo';
        $item_title_col = 'Titulo_Jogo';
        $item_type = 'jogo';
        $fk_column = 'ID_Jogo';
    }
    // C) Lógica de Remoção de Usuário
    elseif (isset($_POST['remove_user_id'])) {
        $item_id = (int)$_POST['remove_user_id'];
        $table = 'Usuario';
        $id_col = 'ID_User';
        $item_title_col = 'Nickname';
        $item_type = 'usuário';
        $fk_column = 'ID_User';
        
        // Bloquear a exclusão do próprio administrador logado (Segurança)
        if ($item_id == $_SESSION['id']) {
            $message_type = 'danger';
            $message = "Erro de segurança: Você não pode excluir a sua própria conta de administrador enquanto estiver logado.";
            $item_id = 0; // Zera o ID para pular a deleção
        }
    }


    if ($item_id > 0 && !empty($table)) {
        
        // 1. Obter o título antes de deletar (para a mensagem de sucesso)
        $item_title = 'Item ID ' . $item_id;
        $sql_get_title = "SELECT $item_title_col FROM $table WHERE $id_col = ?";
        $stmt_title = mysqli_prepare($conn, $sql_get_title);
        
        if ($stmt_title) {
            mysqli_stmt_bind_param($stmt_title, "i", $item_id);
            mysqli_stmt_execute($stmt_title);
            $result_title = mysqli_stmt_get_result($stmt_title);
            $item_data = mysqli_fetch_assoc($result_title);
            $item_title = $item_data[$item_title_col] ?? $item_title;
            mysqli_stmt_close($stmt_title);
        }
        
        // --- INÍCIO: DELEÇÃO EM CASCATA (Remove dados relacionados) ---
        
        if (!empty($fk_column)) {
            
            // A. Remover da tabela de Comentários X Tipo (comentarioxtipo)
            $sql_delete_comentarios = "DELETE FROM comentarioxtipo WHERE $fk_column = ?";
            $stmt_comentarios = mysqli_prepare($conn, $sql_delete_comentarios);
            if ($stmt_comentarios) {
                mysqli_stmt_bind_param($stmt_comentarios, "i", $item_id);
                mysqli_stmt_execute($stmt_comentarios);
                mysqli_stmt_close($stmt_comentarios);
            }

            // B. Remover da tabela de Avaliações X Tipo (avaliacaoxtipo)
            $sql_delete_avaliacoes_xtipo = "DELETE FROM avaliacaoxtipo WHERE $fk_column = ?";
            $stmt_avaliacoes_xtipo = mysqli_prepare($conn, $sql_delete_avaliacoes_xtipo);
            
            if ($stmt_avaliacoes_xtipo) {
                mysqli_stmt_bind_param($stmt_avaliacoes_xtipo, "i", $item_id);
                mysqli_stmt_execute($stmt_avaliacoes_xtipo);
                mysqli_stmt_close($stmt_avaliacoes_xtipo);
            }
            
            // C. Remover da tabela de Avaliações principal (avaliacao)
            if ($fk_column == 'ID_User') { 
                $sql_delete_avaliacao_principal = "DELETE FROM avaliacao WHERE ID_User = ?";
                $stmt_avaliacao_principal = mysqli_prepare($conn, $sql_delete_avaliacao_principal);
                
                if ($stmt_avaliacao_principal) {
                    mysqli_stmt_bind_param($stmt_avaliacao_principal, "i", $item_id);
                    mysqli_stmt_execute($stmt_avaliacao_principal);
                    mysqli_stmt_close($stmt_avaliacao_principal);
                }
            }
            
            // D. Remover da tabela de Comentários principal (comentario)
            if ($fk_column == 'ID_User') { 
                $sql_delete_comentario_principal = "DELETE FROM comentario WHERE ID_User = ?";
                $stmt_comentario_principal = mysqli_prepare($conn, $sql_delete_comentario_principal);
                
                if ($stmt_comentario_principal) {
                    mysqli_stmt_bind_param($stmt_comentario_principal, "i", $item_id);
                    mysqli_stmt_execute($stmt_comentario_principal);
                    mysqli_stmt_close($stmt_comentario_principal);
                }
            }
        }

        // --- FIM: DELEÇÃO EM CASCATA ---
        
        // 2. Prepara e executa a query de remoção do item principal (Filme/Jogo/Usuário)
        $sql_delete = "DELETE FROM $table WHERE $id_col = ?";
        $stmt = mysqli_prepare($conn, $sql_delete);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $item_id);

            if (mysqli_stmt_execute($stmt)) {
                $message_type = 'success';
                // Mensagem com aspas duplas como solicitado
                $message = "O $item_type \"$item_title\" e todos os seus dados relacionados foram removidos com sucesso.";
            } else {
                $message_type = 'danger';
                $message = "Erro fatal ao remover o $item_type \"$item_title\": " . mysqli_error($conn); 
            }
            mysqli_stmt_close($stmt);
        } else {
            $message_type = 'danger';
            $message = "Erro de preparação da consulta (DELETE): " . mysqli_error($conn);
        }
    }
}


// =======================================================
// 5. CONSULTAS AO BANCO DE DADOS PARA EXIBIÇÃO
// =======================================================

// As consultas só devem rodar se a conexão estiver OK
if (isset($conn)) {
    // A) Consulta de Filmes (ORDENADO: MAIS ANTIGO ao MAIS RECENTE)
    $filmes = [];
    $sql_filmes = "SELECT ID_Filme, Titulo_Filme, Lancamento, URL_Capa FROM Filme ORDER BY ID_Filme ASC";
    $result_filmes = mysqli_query($conn, $sql_filmes);
    if ($result_filmes) {
        while ($filme = mysqli_fetch_assoc($result_filmes)) {
            $filmes[] = $filme;
        }
    }

    // B) Consulta de Jogos (ORDENADO: MAIS ANTIGO ao MAIS RECENTE)
    $jogos = [];
    $sql_jogos = "SELECT ID_Jogo, Titulo_Jogo, Lancamento, URL_Capa FROM Jogo ORDER BY ID_Jogo ASC";
    $result_jogos = mysqli_query($conn, $sql_jogos);
    if ($result_jogos) {
        while ($jogo = mysqli_fetch_assoc($result_jogos)) {
            $jogos[] = $jogo;
        }
    }

    // C) Consulta de Usuários 
    $usuarios = [];
    // Usando 'Nivel_Acesso' (Nome correto da coluna)
    $sql_usuarios = "SELECT ID_User, Nickname, Email_User, Imagem, Nivel_Acesso FROM Usuario ORDER BY Nickname ASC"; 
    $result_usuarios = mysqli_query($conn, $sql_usuarios);
    if ($result_usuarios) {
        while ($usuario = mysqli_fetch_assoc($result_usuarios)) {
            $usuarios[] = $usuario;
        }
    }

    // 6. Fecha a conexão APÓS todas as operações
    mysqli_close($conn);
} else {
    // Se a conexão não existir por algum erro, inicializa arrays vazios para evitar erros no HTML
    $filmes = [];
    $jogos = [];
    $usuarios = [];
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
        <link rel="shortcut icon" href="../Imagens/ReviewIT_logoicon.png" type="image/x-icon">   
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-LN+7fdVzj6u52u30Kp6M/trliBMCMKTyK833zpbD+pXdCLuTusPj697FH4R/5mcr" crossorigin="anonymous">
<style> 
    /* Variáveis do seu CSS */
    :root {
        --bg-dark: #0F0F0F;
        --bg-card: #1A1A1A;
        --bg-secondary: #2D2D2D;
        --text-light: #FFFFFF;
        --text-muted: #888888;
        --text-secondary: #666666;
        --border-light: #333333;
        --border-dark: #252525;
        --accent-gray: #404040;
        --accent-warning: #FFC107; 
        --accent-danger: #dc3545; 
        --text-admin: #00bcd4; /* Cor de destaque para Admin */
        --accent-info: #17a2b8; /* Cor para o botão Detalhes */
    }

    * {
        font-family: 'League Spartan', sans-serif;
        padding: 0;
        margin: 0;
        box-sizing: border-box;
    }

    body {
        background-color: var(--bg-dark);
        color: var(--text-light);
        line-height: 1.6;
        min-height: 100vh;
    }

    /* ===== CONTAINER PRINCIPAL E ESTILO DE TÍTULO ===== */
    .container.mt-5 {
        background: var(--bg-card);
        padding: 2.5rem;
        border-radius: 12px;
        border: 1px solid var(--border-light);
        margin-top: 2rem !important;
        animation: fadeInUp 0.8s ease;
    }
    
    .text-primary {
        color: var(--accent-warning) !important;
    }

    h1 {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--accent-warning); 
        margin-bottom: 1.5rem;
        text-align: center;
        position: relative;
        letter-spacing: -0.5px;
    }

    h1::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 50%;
        transform: translateX(-50%);
        width: 80px;
        height: 2px;
        background: var(--accent-warning);
        opacity: 0.5;
    }

    h3 {
        color: var(--text-light);
        font-size: 1.6rem;
        font-weight: 600;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid var(--border-light);
    }
    
    /* ===== NAVEGAÇÃO DE ABAS (TABS) ===== */
    .nav-tabs {
        border-bottom: 1px solid var(--border-light);
    }
    
    .nav-tabs .nav-link {
        color: var(--text-muted);
        border: none;
        border-bottom: 3px solid transparent;
        transition: all 0.2s ease;
        background: transparent;
        padding: 10px 20px;
    }
    
    .nav-tabs .nav-link:hover {
        color: var(--text-light);
        border-color: var(--accent-gray);
    }
    
    .nav-tabs .nav-link.active {
        color: var(--accent-warning) !important;
        background-color: var(--bg-card) !important;
        border-color: var(--accent-warning) !important;
        font-weight: 600;
    }
    
    .tab-content {
        padding-top: 20px;
    }

    /* ===== BOTÕES E TABELAS ===== */
    
    .btn-secondary {
        background: var(--bg-secondary);
        border: 1px solid var(--border-light);
        color: var(--text-light);
    }
    
    .btn-danger {
        background: var(--accent-danger);
        border-color: var(--accent-danger);
        color: var(--text-light);
    }

    .btn-danger:hover:not(:disabled) {
        background: #b81e2b;
        border-color: #b81e2b;
    }
    
    .btn-info { /* Estilo para o novo botão Detalhes */
        background-color: var(--accent-info);
        border-color: var(--accent-info);
        color: var(--text-light);
    }

    .table-responsive {
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid var(--border-light);
        background: var(--bg-card);
    }

    .table-dark th {
        background: var(--bg-secondary);
        color: var(--accent-warning);
    }
    
    .table > :not(caption) > * > * {
        padding: 1rem;
        border-bottom: 1px solid var(--border-dark);
    }
    
    /* Imagens de capa e perfil */
    .profile-img {
        width: 45px;
        height: 45px;
        object-fit: cover;
        border-radius: 50%;
        border: 1px solid var(--border-light);
    }
    
    .cover-img {
        width: 50px; 
        height: 70px;
        object-fit: cover;
        border-radius: 4px;
        vertical-align: middle;
    }
    
    /* Destaque para Administrador na tabela */
    .admin-status {
        color: var(--text-admin);
        font-weight: bold;
    }
    
</style>
</head>
<body>
    <div class="container mt-5">
        <h1 class="mb-4">💻 Painel Administrativo</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <a href="../HomePage/home.php" class="btn btn-secondary mb-3"><i class="fas fa-arrow-left me-2"></i> Voltar para Home</a>

        <ul class="nav nav-tabs mb-3" id="adminTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="movies-tab" data-bs-toggle="tab" data-bs-target="#movies" type="button" role="tab" aria-controls="movies" aria-selected="true">
                    <i class="fas fa-film me-1"></i> Gerenciar Filmes
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="games-tab" data-bs-toggle="tab" data-bs-target="#games" type="button" role="tab" aria-controls="games" aria-selected="false">
                    <i class="fas fa-gamepad me-1"></i> Gerenciar Jogos
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button" role="tab" aria-controls="users" aria-selected="false">
                    <i class="fas fa-users-cog me-1"></i> Gerenciar Usuários
                </button>
            </li>
        </ul>

        <div class="tab-content" id="adminTabsContent">
            
            <div class="tab-pane fade show active" id="movies" role="tabpanel" aria-labelledby="movies-tab">
                <h3>Remoção e Gerenciamento de Filmes</h3>
                <p class="text-muted mb-4">Lista em ordem de adição (mais antigo no topo).</p>
                
                <?php if (empty($filmes)): ?>
                    <div class="text-center p-4">Nenhum filme encontrado no banco de dados.</div>
                <?php else: ?>
                    <div class="table-responsive shadow-lg rounded">
                        <table class="table table-dark table-striped table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Capa</th>
                                    <th scope="col">Título</th>
                                    <th scope="col">Ano</th>
                                    <th scope="col">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($filmes as $filme): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($filme['ID_Filme']); ?></td>
                                        <td>
                                            <img src="<?php echo htmlspecialchars($filme['URL_Capa']); ?>" class="cover-img" alt="Capa">
                                        </td>
                                        <td><?php echo htmlspecialchars($filme['Titulo_Filme']); ?></td>
                                        <td><?php echo htmlspecialchars(substr($filme['Lancamento'], 0, 4)); ?></td>
                                        <td>
                                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>#movies" 
                                                  onsubmit="return confirm('Tem certeza que deseja remover o filme: <?php echo addslashes($filme['Titulo_Filme']); ?>? Essa ação é irreversível.');">
                                                <input type="hidden" name="remove_filme_id" value="<?php echo $filme['ID_Filme']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash-alt me-1"></i> Remover
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane fade" id="games" role="tabpanel" aria-labelledby="games-tab">
                <h3>Remoção e Gerenciamento de Jogos</h3>
                <p class="text-muted mb-4">Lista em ordem de adição (mais antigo no topo).</p>
                
                <?php if (empty($jogos)): ?>
                    <div class="text-center p-4">Nenhum jogo encontrado no banco de dados.</div>
                <?php else: ?>
                    <div class="table-responsive shadow-lg rounded">
                        <table class="table table-dark table-striped table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Capa</th>
                                    <th scope="col">Título</th>
                                    <th scope="col">Ano</th>
                                    <th scope="col">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jogos as $jogo): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($jogo['ID_Jogo']); ?></td>
                                        <td>
                                            <img src="<?php echo htmlspecialchars($jogo['URL_Capa']); ?>" class="cover-img" alt="Capa">
                                        </td>
                                        <td><?php echo htmlspecialchars($jogo['Titulo_Jogo']); ?></td>
                                        <td><?php echo htmlspecialchars(substr($jogo['Lancamento'], 0, 4)); ?></td>
                                        <td>
                                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>#games" 
                                                  onsubmit="return confirm('Tem certeza que deseja remover o jogo: <?php echo addslashes($jogo['Titulo_Jogo']); ?>? Essa ação é irreversível.');">
                                                <input type="hidden" name="remove_jogo_id" value="<?php echo $jogo['ID_Jogo']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash-alt me-1"></i> Remover
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="tab-pane fade" id="users" role="tabpanel" aria-labelledby="users-tab">
                <h3>Gerenciamento de Usuários</h3>
                <p class="text-muted mb-4">Gerencie os usuários e controle o cadastro.</p>
                
                <?php if (empty($usuarios)): ?>
                    <div class="text-center p-4">Nenhum usuário encontrado na base de dados.</div>
                <?php else: ?>
                    <div class="table-responsive shadow-lg rounded">
                        <table class="table table-dark table-striped table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th scope="col">Foto</th>
                                    <th scope="col">ID</th>
                                    <th scope="col">Nickname</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Nível</th>
                                    <th scope="col">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $user): 
                                    // Lógica para lidar com a imagem BLOB (Base64) ou imagem padrão
                                    $caminho_foto = !empty($user['Imagem']) ? 'data:image/jpeg;base64,' . base64_encode($user['Imagem']) : '../Imagens/default_profile.png';
                                    
                                    // Determina o status e desativação
                                    // Usando 'Nivel_Acesso' conforme a estrutura do seu banco
                                    $is_admin = ($user['Nivel_Acesso'] == 2);
                                    $is_logged_admin = ($is_admin && $user['ID_User'] == $_SESSION['id']);
                                    
                                    $nivel_acesso = $is_admin ? 'Administrador' : 'Usuário Padrão';
                                    $nivel_class = $is_admin ? 'admin-status' : '';
                                    
                                    if($is_logged_admin) {
                                        $nivel_acesso .= ' (Você)';
                                    }
                                    
                                    $btn_disabled = $is_logged_admin ? 'disabled' : '';
                                    $btn_title_delete = $is_logged_admin ? 'Não é possível excluir o administrador logado' : 'Excluir Usuário';
                                ?>
                                    <tr>
                                        <td>
                                            <img src="<?php echo $caminho_foto; ?>" 
                                                alt="Foto de <?php echo htmlspecialchars($user['Nickname']); ?>" 
                                                class="profile-img">
                                        </td>
                                        <td><?php echo htmlspecialchars($user['ID_User']); ?></td>
                                        <td><?php echo htmlspecialchars($user['Nickname']); ?></td>
                                        <td><?php echo htmlspecialchars($user['Email_User']); ?></td>
                                        <td class="<?php echo $nivel_class; ?>"><?php echo $nivel_acesso; ?></td> 
                                        <td>
                                            <a href="detalhesusuario.php?id=<?php echo htmlspecialchars($user['ID_User']); ?>" 
                                               class="btn btn-sm btn-info me-2" 
                                               title="Ver e editar detalhes do usuário">
                                                <i class="fas fa-edit"></i> Detalhes
                                            </a>
                                            
                                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>#users" 
                                                  onsubmit="return confirm('ATENÇÃO: Tem certeza que deseja remover o usuário: <?php echo addslashes($user['Nickname']); ?>? Isso removerá todas as avaliações e comentários dele. Ação irreversível.');"
                                                  style="display: inline;">
                                                
                                                <input type="hidden" name="remove_user_id" value="<?php echo $user['ID_User']; ?>">
                                                
                                                <button type="submit" class="btn btn-sm btn-danger" 
                                                        <?php echo $btn_disabled; ?> 
                                                        title="<?php echo $btn_title_delete; ?>">
                                                    <i class="fas fa-trash-alt me-1"></i> Excluir
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
        
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var hash = window.location.hash;
            var activeTabElement;
            
            if (hash) {
                // Tenta ativar a aba via URL hash
                activeTabElement = document.querySelector('button[data-bs-target="' + hash + '"]');
            } else {
                 // Ativa a aba padrão (Filmes)
                 activeTabElement = document.querySelector('button[data-bs-target="#movies"]');
            }
            
            if (activeTabElement) {
                var tab = new bootstrap.Tab(activeTabElement);
                tab.show();
            }
            
            // Adicionar hash na URL ao clicar na aba
            var tabs = document.querySelectorAll('.nav-tabs button');
            tabs.forEach(tab => {
                tab.addEventListener('click', function (e) {
                    // Adiciona o hash na URL
                    history.pushState(null, null, e.target.getAttribute('data-bs-target'));
                });
            });
        });
    </script>
</body>
</html>