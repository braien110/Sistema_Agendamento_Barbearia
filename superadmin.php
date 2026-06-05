<?php
// superadmin.php
require_once 'config/conexao.php';
require_once 'config/helpers.php';
require_once 'config/security.php';
verificarLogado();

if ($_SESSION['usuario_tipo'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

$mensagem = "";

// 1. AÇÃO: CADASTRAR NOVA EMPRESA E SEU ADMIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_cadastrar_empresa'])) {
    validarTokenCSRF($_POST['csrf'] ?? '');
    
    $nome_barbearia = sanitizarString($_POST['nome_barbearia']);
    $nome_admin = sanitizarString($_POST['nome_admin']);
    $email_admin = trim($_POST['email_admin']);
    $senha_admin = password_hash($_POST['senha_admin'], PASSWORD_DEFAULT);

    mysqli_begin_transaction($conn);
    try {
        // Criar empresa
        $stmt_barber = mysqli_prepare($conn, "INSERT INTO barbearias (nome, ativo) VALUES (?, 1)");
        mysqli_stmt_bind_param($stmt_barber, "s", $nome_barbearia);
        mysqli_stmt_execute($stmt_barber);
        $barbearia_id = mysqli_insert_id($conn);

        // Criar admin da empresa
        $stmt_user = mysqli_prepare($conn, "INSERT INTO usuarios (barbearia_id, nome, email, senha, tipo, ativo) VALUES (?, ?, ?, ?, 'admin', 1)");
        mysqli_stmt_bind_param($stmt_user, "isss", $barbearia_id, $nome_admin, $email_admin, $senha_admin);
        mysqli_stmt_execute($stmt_user);

        mysqli_commit($conn);
        $mensagem = alertaSucesso("Empresa e Administrador criados com sucesso!");
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $mensagem = alertaErro("Erro ao cadastrar: " . $e->getMessage());
    }
}

// 2. AÇÃO: ALTERAR STATUS (ATIVAR/DESATIVAR)
if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $id_empresa = (int)$_GET['id'];
    $novo_status = (int)$_GET['toggle_status'];

    $stmt = mysqli_prepare($conn, "UPDATE barbearias SET ativo = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $novo_status, $id_empresa);
    mysqli_stmt_execute($stmt);
    header("Location: superadmin.php?sucesso=1");
    exit;
}

// 3. BUSCAR EMPRESAS E SEUS RESPECTIVOS ADMINS
$sql = "SELECT b.*, u.nome as admin_nome, u.email as admin_email 
        FROM barbearias b 
        LEFT JOIN usuarios u ON b.id = u.barbearia_id AND u.tipo = 'admin' 
        ORDER BY b.data_criacao DESC";
$resultado_empresas = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Super Dev - BarberManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-body-tertiary">
    <?php require_once 'layouts/nav.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-4">
        <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2 fw-bold m-0">Gestão de Empresas</h1>
            <button class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#modalNovaEmpresa">
                <i class="bi bi-plus-circle me-2"></i>Nova Empresa
            </button>
        </div>

        <?php echo $mensagem; ?>

        <div class="card shadow-sm border-0 rounded-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Barbearia / Admin</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($emp = mysqli_fetch_assoc($resultado_empresas)): ?>
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-body"><?php echo safe($emp['nome']); ?></div>
                                    <div class="small text-muted"><?php echo safe($emp['admin_nome'] ?? 'Sem Admin'); ?> (<?php echo safe($emp['admin_email'] ?? '-'); ?>)</div>
                                </td>
                                <td class="text-center">
                                    <?php if($emp['ativo']): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Ativa</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">Suspensa</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if($emp['ativo']): ?>
                                        <a href="superadmin.php?toggle_status=0&id=<?php echo $emp['id']; ?>" class="btn btn-sm btn-outline-danger px-3 rounded-pill" onclick="return confirm('Suspender esta empresa?')">
                                            <i class="bi bi-pause-fill"></i> Suspender
                                        </a>
                                    <?php else: ?>
                                        <a href="superadmin.php?toggle_status=1&id=<?php echo $emp['id']; ?>" class="btn btn-sm btn-success px-3 rounded-pill">
                                            <i class="bi bi-play-fill"></i> Ativar
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Nova Empresa -->
    <div class="modal fade" id="modalNovaEmpresa" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">Cadastrar Nova Empresa</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="superadmin.php" method="POST">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="acao_cadastrar_empresa" value="1">
                    <div class="modal-body p-4">
                        <h6 class="fw-bold mb-3 border-bottom pb-2 text-primary">Dados da Barbearia</h6>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Nome da Empresa</label>
                            <input type="text" name="nome_barbearia" class="form-control" placeholder="Ex: Barbearia Estilo" required>
                        </div>
                        
                        <h6 class="fw-bold mt-4 mb-3 border-bottom pb-2 text-primary">Dados do Proprietário (Admin)</h6>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Nome Completo</label>
                            <input type="text" name="nome_admin" class="form-control" placeholder="Ex: João Silva" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">E-mail de Acesso</label>
                            <input type="email" name="email_admin" class="form-control" placeholder="admin@empresa.com" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Senha Inicial</label>
                            <input type="password" name="senha_admin" class="form-control" value="123456" required>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary px-4 fw-bold">Criar Empresa</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/theme.js"></script>
</body>
</html>
