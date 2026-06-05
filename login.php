    <?php
    require_once 'config/conexao.php';

    // Se já estiver logado, manda direto para a index
    if (isset($_SESSION['usuario_id'])) {
        header("Location: index.php");
        exit;
    }
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Login - BarberManager</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

        <link rel="stylesheet"
            href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

        <link rel="stylesheet" href="assets/css/login.css">
    </head>

    <body class="login-page">

        <div class="login-container">

            <div class="card login-card shadow-lg border-0">

                <div class="text-center mb-4">

                    <div class="mb-2">
                        <i class="bi bi-scissors text-primary"></i>
                    </div>

                    <h1 class="fw-bold mb-1">
                        BarberManager
                    </h1>

                    <p class="text-muted mb-0">
                        Acesse sua conta para continuar
                    </p>

                </div>

                <?php if (isset($_GET['erro'])): ?>
                    <div class="alert alert-danger text-center" role="alert">

                        <i class="bi bi-exclamation-triangle-fill me-1"></i>

                        <?php
                        if ($_GET['erro'] == 'suspensa') {
                            echo "Esta barbearia está suspensa. Entre em contato com o suporte.";
                        } elseif ($_GET['erro'] == 'expirada') {
                            echo "O prazo de uso desta barbearia expirou.";
                        } else {
                            echo "E-mail ou senha incorretos.";
                        }
                        ?>

                    </div>
                <?php endif; ?>

                <form action="backend/login.php" method="POST">

                    <div class="form-floating mb-3">

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            id="floatingInput"
                            placeholder="nome@exemplo.com"
                            required
                            autofocus>

                        <label for="floatingInput">
                            <i class="bi bi-envelope me-2"></i>
                            E-mail
                        </label>

                    </div>

                    <div class="mb-3">
                        <div class="input-group">
                            <div class="form-floating flex-grow-1">
                                <input
                                    type="password"
                                    name="senha"
                                    class="form-control"
                                    id="floatingPassword"
                                    placeholder="Senha"
                                    style="border-top-right-radius: 0; border-bottom-right-radius: 0;"
                                    required>
                                <label for="floatingPassword">
                                    <i class="bi bi-lock me-2"></i>
                                    Senha
                                </label>
                            </div>
                            <button
                                class="btn btn-outline-secondary d-flex align-items-center justify-content-center"
                                type="button"
                                id="btnTogglePassword"
                                style="width: 50px; border-top-left-radius: 0; border-bottom-left-radius: 0; border-left: none; background-color: var(--bs-body-bg); border-color: var(--bs-border-color);">
                                <i class="bi bi-eye-fill" id="iconEye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-4">

                        <button
                            type="button"
                            id="themeToggle"
                            class="btn btn-outline-secondary w-100 d-flex align-items-center justify-content-center gap-2">

                            <i class="bi bi-moon-stars"></i>
                            Modo Escuro

                        </button>

                    </div>

                    <button
                        class="btn btn-primary fw-bold w-100"
                        type="submit">

                        <i class="bi bi-box-arrow-in-right me-2"></i>
                        Entrar

                    </button>

                </form>

                <div class="text-center mt-4">

                    <small class="text-muted">
                        Sistema de Gerenciamento de Barbearia
                    </small>

                </div>

            </div>

        </div>

        <script src="assets/js/theme.js"></script>

        <script>
            const btnTogglePassword = document.getElementById('btnTogglePassword');
            const passwordInput = document.getElementById('floatingPassword');
            const iconEye = document.getElementById('iconEye');

            btnTogglePassword.addEventListener('click', function() {

                if (passwordInput.type === 'password') {

                    passwordInput.type = 'text';

                    iconEye.classList.remove('bi-eye-fill');
                    iconEye.classList.add('bi-eye-slash-fill');

                } else {

                    passwordInput.type = 'password';

                    iconEye.classList.remove('bi-eye-slash-fill');
                    iconEye.classList.add('bi-eye-fill');

                }

            });
        </script>

    </body>

    </html>