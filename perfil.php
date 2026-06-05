<?php
require_once 'config/conexao.php';
require_once 'config/helpers.php';
require_once 'config/security.php';
verificarLogado();

$usuario_id = $_SESSION['usuario_id'];
$mensagem = "";

// Buscar dados do usuário logado
$stmt = mysqli_prepare($conn, "SELECT nome, email FROM usuarios WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $usuario_id);
mysqli_stmt_execute($stmt);
$usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf'] ?? '');
    
    $novo_nome = sanitizarString($_POST['nome']);
    $nova_senha = $_POST['nova_senha'];
    $confirmar_senha = $_POST['confirmar_senha'];

    if (!empty($novo_nome)) {
        $stmt_nome = mysqli_prepare($conn, "UPDATE usuarios SET nome = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt_nome, "si", $novo_nome, $usuario_id);
        mysqli_stmt_execute($stmt_nome);
        $_SESSION['usuario_nome'] = $novo_nome;
        $usuario['nome'] = $novo_nome;
        $mensagem = alertaSucesso("Perfil atualizado com sucesso!");
    }

    if (!empty($nova_senha)) {
        if ($nova_senha === $confirmar_senha) {
            $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $stmt_senha = mysqli_prepare($conn, "UPDATE usuarios SET senha = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt_senha, "si", $senha_hash, $usuario_id);
            mysqli_stmt_execute($stmt_senha);
            $mensagem = alertaSucesso("Senha alterada com sucesso!");
        } else {
            $mensagem = alertaErro("As senhas não coincidem.");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - BarberManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php require_once 'layouts/nav.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-4">
        <div class="pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2 mb-0 fw-bold">Meu Perfil</h1>
            <p class="text-muted small">Gerencie suas informações pessoais</p>
        </div>

        <?php echo $mensagem; ?>

        <div class="row">
            <div class="col-12 col-lg-6">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <form action="perfil.php" method="POST">
                            <?php csrf_field(); ?>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">E-mail (Não pode ser alterado)</label>
                                <input type="text" class="form-control bg-light" value="<?php echo safe($usuario['email']); ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Nome Completo</label>
                                <input type="text" name="nome" class="form-control" value="<?php echo safe($usuario['nome']); ?>" required>
                            </div>
                            <hr class="my-4">
                            <h6 class="fw-bold mb-3">Alterar Senha (Opcional)</h6>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Nova Senha</label>
                                <input type="password" name="nova_senha" class="form-control" placeholder="Deixe em branco para manter a atual">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Confirmar Nova Senha</label>
                                <input type="password" name="confirmar_senha" class="form-control" placeholder="Repita a nova senha">
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-bold py-2 mt-3">Salvar Alterações</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/theme.js"></script>
</body>
</html>
