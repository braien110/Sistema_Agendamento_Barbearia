<?php
// backend/login.php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/security.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Proteção contra força bruta: 5 tentativas a cada 5 minutos por IP
    verificarRateLimit('login', 5, 300);

    $email = trim($_POST['email']);
    $senha = trim($_POST['senha']);

$stmt = mysqli_prepare($conn, "SELECT * FROM usuarios WHERE email = ? AND ativo = 1 LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);

    if ($usuario = mysqli_fetch_assoc($resultado)) {
        if (password_verify($senha, $usuario['senha'])) {
            // Se não for superadmin, verifica se a barbearia está ativa e no prazo
            if ($usuario['tipo'] !== 'superadmin') {
                $id_barba = $usuario['barbearia_id'];
                $stmt_check = mysqli_prepare($conn, "SELECT ativo, data_expiracao FROM barbearias WHERE id = ?");
                mysqli_stmt_bind_param($stmt_check, "i", $id_barba);
                mysqli_stmt_execute($stmt_check);
                $barber = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));

                if (!$barber || $barber['ativo'] == 0) {
                    header("Location: ../login.php?erro=suspensa");
                    exit;
                }

                if ($barber['data_expiracao'] && strtotime($barber['data_expiracao']) < time()) {
                    header("Location: ../login.php?erro=expirada");
                    exit;
                }
            }

            $_SESSION['usuario_id']   = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_tipo'] = $usuario['tipo'];
            $_SESSION['barbearia_id'] = $usuario['barbearia_id'];

            header("Location: ../index.php");
            exit;
        }
    }

    // Se errar, volta para a tela de login com uma mensagem de erro
    header("Location: ../login.php?erro=1");
    exit;
}
