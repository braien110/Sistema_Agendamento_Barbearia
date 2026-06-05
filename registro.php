<?php
// registro.php
require_once 'config/conexao.php';
require_once 'config/security.php';
require_once 'config/helpers.php';

$mensagem = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCSRF($_POST['csrf'] ?? '');
    
    $nome_barbearia = sanitizarString($_POST['nome_barbearia']);
    $nome_admin = sanitizarString($_POST['nome_admin']);
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];
    $confirmar_senha = $_POST['confirmar_senha'];

    if ($senha !== $confirmar_senha) {
        $mensagem = alertaErro("As senhas não coincidem.");
    } elseif (!validarEmail($email)) {
        $mensagem = alertaErro("E-mail inválido.");
    } else {
        // Iniciar transação
        mysqli_begin_transaction($conn);
        try {
            // 1. Criar a barbearia
            $stmt_barber = mysqli_prepare($conn, "INSERT INTO barbearias (nome) VALUES (?)");
            mysqli_stmt_bind_param($stmt_barber, "s", $nome_barbearia);
            mysqli_stmt_execute($stmt_barber);
            $barbearia_id = mysqli_insert_id($conn);

            // 2. Criar o usuário admin
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt_user = mysqli_prepare($conn, "INSERT INTO usuarios (barbearia_id, nome, email, senha, tipo, ativo) VALUES (?, ?, ?, ?, 'admin', 1)");
            mysqli_stmt_bind_param($stmt_user, "isss", $barbearia_id, $nome_admin, $email, $senha_hash);
            mysqli_stmt_execute($stmt_user);

            mysqli_commit($conn);
            $mensagem = alertaSucesso("Barbearia cadastrada com sucesso! <a href='login.php' class='alert-link'>Faça login agora.</a>");
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $mensagem = alertaErro("Erro ao cadastrar: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - BarberManager SaaS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-body-tertiary d-flex align-items-center py-4" style="min-height: 100vh;">
    <div class="container" style="max-width: 500px;">
        <div class="card shadow-lg border-0 rounded-4 p-4 p-md-5">
            <div class="text-center mb-4">
                <i class="bi bi-scissors text-primary fs-1"></i>
                <h1 class="h3 mb-1 fw-bold">Criar sua Conta</h1>
                <p class="text-muted small">Comece a gerenciar sua barbearia hoje</p>
            </div>

            <?php echo $mensagem; ?>

            <form action="registro.php" method="POST">
                <?php csrf_field(); ?>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Nome da Barbearia</label>
                    <input type="text" name="nome_barbearia" class="form-control" placeholder="Ex: Barbearia Estilo" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Seu Nome</label>
                    <input type="text" name="nome_admin" class="form-control" placeholder="Seu nome completo" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">E-mail de Acesso</label>
                    <input type="email" name="email" class="form-control" placeholder="seu@email.com" required>
                </div>
                <div class="row g-2 mb-4">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Senha</label>
                        <input type="password" name="senha" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Confirmar</label>
                        <input type="password" name="confirmar_senha" class="form-control" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 mb-3">Cadastrar Minha Barbearia</button>
                <div class="text-center">
                    <a href="login.php" class="text-decoration-none small">Já tenho conta? Entrar</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
