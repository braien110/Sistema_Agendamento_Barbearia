<?php 
require_once 'config/conexao.php';
require_once 'config/helpers.php';
require_once 'config/security.php';
verificarLogado();

$tipoUsuario = $_SESSION['usuario_tipo'];
$id_barbearia = isset($_SESSION['barbearia_id']) ? (int)$_SESSION['barbearia_id'] : 1;
$mensagem = "";

// SEGURANÇA: Se não for admin, bloqueia o acesso direto à página de gestão de equipe
if ($tipoUsuario !== 'admin') {
    header("Location: index.php");
    exit;
}

// 1. AÇÃO: CADASTRAR NOVO COLABORADOR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_cadastrar'])) {
    validarTokenCSRF($_POST['csrf'] ?? '');
    
    $nome = sanitizarString($_POST['nome']);
    $email = trim($_POST['email']);
    $telefone = sanitizarString($_POST['telefone']);
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $tipo = $_POST['tipo']; // 'admin' ou 'funcionario'

    // Verifica se o e-mail já existe
    $verificar = mysqli_prepare($conn, "SELECT id FROM usuarios WHERE email = ?");
    mysqli_stmt_bind_param($verificar, "s", $email);
    mysqli_stmt_execute($verificar);
    mysqli_stmt_store_result($verificar);

    if (mysqli_stmt_num_rows($verificar) > 0) {
        $mensagem = alertaErro("Este e-mail já está cadastrado no sistema.");
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO usuarios (barbearia_id, nome, email, telefone, senha, tipo, ativo) VALUES (?, ?, ?, ?, ?, ?, 1)");
        mysqli_stmt_bind_param($stmt, "isssss", $id_barbearia, $nome, $email, $telefone, $senha, $tipo);
        mysqli_stmt_execute($stmt);
        $mensagem = alertaSucesso("Colaborador cadastrado com sucesso!");
    }
}

// 2. AÇÃO: DESATIVAR COLABORADOR (SOFT DELETE)
if (isset($_GET['desativar'])) {
    $id_desativar = (int)$_GET['desativar'];
    
    // Evita que o admin logado desative a si próprio por acidente
    if ($id_desativar === (int)$_SESSION['usuario_id']) {
        $mensagem = alertaErro("Você não pode desativar sua própria conta admin!");
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE usuarios SET ativo = 0 WHERE id = ? AND barbearia_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $id_desativar, $id_barbearia);
        mysqli_stmt_execute($stmt);
        header("Location: colaboradores.php?desativado=1");
        exit;
    }
}

// 3. AÇÃO: REDEFINIR SENHA (VOLTA PARA 123456)
if (isset($_GET['reset_senha'])) {
    $id_reset = (int)$_GET['reset_senha'];
    $senha_padrao = password_hash('123456', PASSWORD_DEFAULT);
    
    $stmt = mysqli_prepare($conn, "UPDATE usuarios SET senha = ? WHERE id = ? AND barbearia_id = ?");
    mysqli_stmt_bind_param($stmt, "sii", $senha_padrao, $id_reset, $id_barbearia);
    mysqli_stmt_execute($stmt);
    $mensagem = alertaSucesso("Senha redefinida para '123456' com sucesso!");
}

// 4. BUSCAR COLABORADORES ATIVOS DA BARBEARIA (Apenas admin e funcionario)
$stmt_list = mysqli_prepare($conn, "SELECT id, nome, email, telefone, tipo FROM usuarios WHERE barbearia_id = ? AND ativo = 1 AND tipo IN ('admin', 'funcionario') ORDER BY nome ASC");
mysqli_stmt_bind_param($stmt_list, "i", $id_barbearia);
mysqli_stmt_execute($stmt_list);
$resultado_colaboradores = mysqli_stmt_get_result($stmt_list);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Colaboradores - BarberManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

    <!-- NAV GLOBAL SUPERIOR E LATERAL -->
    <?php require_once 'layouts/nav.php'; ?>

    <!-- ESTRUTURA CONTAINER CORRIGIDA PARA RESPONSIVIDADE (SEM VAUS/ESMAGAMENTOS) -->
    <div class="container-fluid">
        <div class="row">
            
            <!-- Título Responsivo -->
            <main class="col-12 col-md-9 ms-sm-auto col-lg-10 px-3 px-md-4 pt-4">
                
                <div class="pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2 mb-0 fw-bold text-body">Colaboradores</h1>
                    <p class="text-muted small mb-0">Gerencie a equipe, permissões e acessos</p>
                </div>

                <!-- Alertas -->
                <?php if (!empty($mensagem)) echo $mensagem; ?>

                <!-- Botão Responsivo -->
                <div class="d-flex justify-content-end mb-3">
                    <button class="btn btn-dark fw-semibold shadow-sm d-flex align-items-center gap-2 w-100 w-sm-auto justify-content-center" data-bs-toggle="modal" data-bs-target="#modalColaborador">
                        <i class="bi bi-person-plus-fill"></i> <span class="d-none d-sm-inline">Novo Colaborador</span><span class="d-sm-none">Adicionar</span>
                    </button>
                </div>

                <!-- Grid de Colaboradores -->
                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3 mb-5">
                    <?php while($barbeiro = mysqli_fetch_assoc($resultado_colaboradores)): ?>
                        <div class="col">
                            <div class="card h-100 shadow-sm border border-light-subtle">
                                <div class="card-body d-flex align-items-start gap-2 gap-md-3">
                                    
                                    <!-- Avatar -->
                                    <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
                                        <i class="bi <?php echo $barbeiro['tipo'] === 'admin' ? 'bi-shield-check' : 'bi-person-badge'; ?> small"></i>
                                    </div>
                                    
                                    <!-- Informações -->
                                    <div class="w-100 min-width-0">
                                        <h5 class="card-title fw-bold mb-1 text-truncate small"><?php echo htmlspecialchars($barbeiro['nome']); ?></h5>
                                        <span class="badge <?php echo $barbeiro['tipo'] === 'admin' ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary'; ?> small d-inline-block mb-2"><?php echo $barbeiro['tipo'] === 'admin' ? 'Admin' : 'Equipe'; ?></span>
                                        <p class="card-text text-muted mb-1 text-truncate small" title="<?php echo htmlspecialchars($barbeiro['email']); ?>"><i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($barbeiro['email']); ?></p>
                                        <p class="card-text text-muted mb-0 small"><i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($barbeiro['telefone'] ?: '—'); ?></p>
                                    </div>
                                </div>
                                
                                <div class="card-footer bg-transparent border-0 pt-0 pb-2 px-3">
                                    <div class="d-grid gap-2">
                                        <a href="colaboradores.php?reset_senha=<?php echo $barbeiro['id']; ?>" class="btn btn-sm btn-outline-warning py-1" onclick="return confirm('Redefinir senha de <?php echo htmlspecialchars($barbeiro['nome']); ?> para 123456?')">
                                            <i class="bi bi-key"></i> Resetar Senha
                                        </a>
                                        <a href="colaboradores.php?desativar=<?php echo $barbeiro['id']; ?>" class="btn btn-sm btn-outline-danger py-1" onclick="return confirm('Desativar <?php echo htmlspecialchars($barbeiro['nome']); ?>?')">
                                            <i class="bi bi-person-x"></i> <span class="d-none d-sm-inline">Desativar</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>

                    <?php if (mysqli_num_rows($resultado_colaboradores) == 0): ?>
                        <div class="col-12 text-center text-muted py-4 small">
                            <i class="bi bi-people fs-2 d-block mb-2 opacity-50"></i>
                            Nenhum colaborador cadastrado.
                        </div>
                    <?php endif; ?>
                </div>
            </main>

        </div>
    </div>

    <!-- MODAL: Novo Colaborador -->
    <div class="modal fade" id="modalColaborador" tabindex="-1" aria-labelledby="modalColaboradorLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold small" id="modalColaboradorLabel">Novo Colaborador</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="colaboradores.php" method="POST">
                    <div class="modal-body">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="acao_cadastrar" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nome Completo</label>
                            <input type="text" class="form-control form-control-sm" name="nome" required placeholder="Ex: Roberto Silva">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">E-mail</label>
                            <input type="email" class="form-control form-control-sm" name="email" required placeholder="email@exemplo.com">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Telefone</label>
                            <input type="tel" class="form-control form-control-sm" name="telefone" placeholder="(00) 00000-0000">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nível de Permissão</label>
                            <select class="form-select form-select-sm" name="tipo" required>
                                <option value="funcionario" selected>Barbeiro (Agenda)</option>
                                <option value="admin">Administrador (Total)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Senha Inicial</label>
                            <input type="password" class="form-control form-control-sm" name="senha" required placeholder="Mínimo 6 caracteres">
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-dark btn-sm fw-bold">Criar Acesso</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/theme.js"></script>
</body>
</html>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/theme.js"></script>
</body>
</html>