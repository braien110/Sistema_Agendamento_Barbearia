<?php
require_once 'config/conexao.php';
require_once 'config/helpers.php';
require_once 'config/security.php';
verificarLogado();

$tipoUsuario = $_SESSION['usuario_tipo'];
$id_barbearia = isset($_SESSION['barbearia_id']) ? (int)$_SESSION['barbearia_id'] : 1;
$mensagem = "";

// 1. AÇÃO: CADASTRAR NOVO SERVIÇO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_cadastrar'])) {
    if ($tipoUsuario === 'admin') {
        validarTokenCSRF($_POST['csrf'] ?? '');
        $nome = sanitizarString($_POST['nome']);
        $preco = (float)$_POST['preco'];
        $duracao = (int)$_POST['duracao_minutos'];
        $descricao = sanitizarString($_POST['descricao']);

        $stmt = mysqli_prepare($conn, "INSERT INTO servicos (barbearia_id, nome, preco, duracao_minutos, descricao, ativo) VALUES (?, ?, ?, ?, ?, 1)");
        mysqli_stmt_bind_param($stmt, "isdis", $id_barbearia, $nome, $preco, $duracao, $descricao);
        mysqli_stmt_execute($stmt);
        $mensagem = alertaSucesso("Serviço adicionado com sucesso!");
    }
}

// 2. AÇÃO: EDITAR SERVIÇO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_editar_ativo'])) {
    if ($tipoUsuario === 'admin') {
        validarTokenCSRF($_POST['csrf'] ?? '');
        $id_ed = (int)$_POST['id'];
        $nome_ed = sanitizarString($_POST['nome']);
        $preco_ed = (float)$_POST['preco'];
        $duracao_ed = (int)$_POST['duracao_minutos'];
        $descricao_ed = sanitizarString($_POST['descricao']);

        $stmt_ed = mysqli_prepare($conn, "UPDATE servicos SET nome = ?, preco = ?, duracao_minutos = ?, descricao = ? WHERE id = ? AND barbearia_id = ?");
        mysqli_stmt_bind_param($stmt_ed, "sdiiii", $nome_ed, $preco_ed, $duracao_ed, $descricao_ed, $id_ed, $id_barbearia);
        mysqli_stmt_execute($stmt_ed);
        $mensagem = alertaSucesso("Serviço e preço atualizados com sucesso!");
    }
}

// 3. AÇÃO: DESATIVAR SERVIÇO (SOFT DELETE)
if (isset($_GET['desativar']) && $tipoUsuario === 'admin') {
    $id_desativar = (int)$_GET['desativar'];

    $stmt = mysqli_prepare($conn, "UPDATE servicos SET ativo = 0 WHERE id = ? AND barbearia_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $id_desativar, $id_barbearia);
    mysqli_stmt_execute($stmt);

    header("Location: servicos.php?desativado=1");
    exit;
}

// 4. BUSCAR APENAS SERVIÇOS ATIVOS DA BARBEARIA
$stmt_list = mysqli_prepare($conn, "SELECT * FROM servicos WHERE barbearia_id = ? AND ativo = 1 ORDER BY nome ASC");
mysqli_stmt_bind_param($stmt_list, "i", $id_barbearia);
mysqli_stmt_execute($stmt_list);
$resultado_servicos = mysqli_stmt_get_result($stmt_list);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serviços e Preços - BarberManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <?php require_once 'layouts/nav.php'; ?>

    <!-- Conteúdo Principal -->
    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-4">
        <!-- Título Responsivo -->
        <div class="pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2 mb-0 fw-bold text-body">Serviços e Preços</h1>
            <p class="text-muted small mb-0">Gerencie o catálogo de serviços e valores</p>
        </div>

        <!-- Botão com Verificação de Segurança -->
        <?php if ($tipoUsuario === 'admin'): ?>
            <div class="d-flex justify-content-end mb-3">
                <button class="btn btn-dark fw-semibold shadow-sm d-flex align-items-center gap-2 w-100 w-sm-auto justify-content-center" data-bs-toggle="modal" data-bs-target="#modalServico">
                    <i class="bi bi-plus-circle-fill"></i> <span class="d-none d-sm-inline">Novo Serviço</span><span class="d-sm-none">Adicionar</span>
                </button>
            </div>
        <?php endif; ?>

        <?php echo $mensagem; ?>

        <!-- Grid de Cards Responsivo -->
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3">
            <?php while ($servico = mysqli_fetch_assoc($resultado_servicos)): ?>
                <div class="col">
                    <div class="card h-100 shadow-sm border-light-subtle">
                        <div class="card-body">
                            <h5 class="card-title fw-bold mb-2"><?php echo htmlspecialchars($servico['nome']); ?></h5>
                            <p class="card-text text-muted small mb-3"><?php echo htmlspecialchars($servico['descricao'] ?: 'Sem descrição.'); ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fs-5 fw-bold text-primary">R$ <?php echo number_format($servico['preco'], 2, ',', '.'); ?></span>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis small"><i class="bi bi-clock me-1"></i><?php echo $servico['duracao_minutos']; ?>m</span>
                            </div>
                        </div>
                        <?php if ($tipoUsuario === 'admin'): ?>
                            <div class="card-footer bg-transparent border-0 pt-0 d-flex gap-2">
                                <button class="btn btn-sm btn-outline-secondary w-100 py-1"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditarServicoAtivo"
                                    data-id="<?php echo $servico['id']; ?>"
                                    data-nome="<?php echo htmlspecialchars($servico['nome']); ?>"
                                    data-preco="<?php echo $servico['preco']; ?>"
                                    data-duracao="<?php echo $servico['duracao_minutos']; ?>"
                                    data-descricao="<?php echo htmlspecialchars($servico['descricao']); ?>">
                                    <i class="bi bi-pencil"></i> <span class="d-none d-sm-inline">Editar</span>
                                </button>

                                <a href="servicos.php?desativar=<?php echo $servico['id']; ?>" class="btn btn-sm btn-outline-danger w-100 py-1" onclick="return confirm('Desativar este serviço?')">
                                    <i class="bi bi-eye-slash"></i> <span class="d-none d-sm-inline">Desativar</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>

            <?php if (mysqli_num_rows($resultado_servicos) == 0): ?>
                <div class="col-12 text-center text-muted py-4 small">
                    <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>Nenhum serviço ativo cadastrado.
                </div>
            <?php endif; ?>
        </div>
    </main>
    </div>
    </div>

    <!-- MODAL: Novo Serviço -->
    <div class="modal fade" id="modalServico" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold small">Novo Serviço</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="servicos.php" method="POST">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="acao_cadastrar" value="1">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nome do Serviço</label>
                            <input type="text" class="form-control form-control-sm" name="nome" required placeholder="Ex: Cabelo + Barba">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Preço (R$)</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" name="preco" required placeholder="0.00">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Duração (Minutos)</label>
                            <input type="number" class="form-control form-control-sm" name="duracao_minutos" value="30" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Descrição</label>
                            <textarea class="form-control form-control-sm" name="descricao" rows="2" placeholder="Opcional"></textarea>
                        </div>
                        <button type="submit" class="btn btn-dark w-100 btn-sm fw-bold">Criar Serviço</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: Editar Serviço -->
    <div class="modal fade" id="modalEditarServicoAtivo" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold small"><i class="bi bi-pencil-square me-2"></i>Editar Serviço</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="servicos.php" method="POST">
                    <div class="modal-body">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="acao_editar_ativo" value="1">
                        <input type="hidden" id="edit_ativo_id" name="id">

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nome do Serviço</label>
                            <input type="text" class="form-control form-control-sm" id="edit_ativo_nome" name="nome" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Preço (R$)</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" id="edit_ativo_preco" name="preco" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Duração (Minutos)</label>
                            <input type="number" class="form-control form-control-sm" id="edit_ativo_duracao" name="duracao_minutos" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Descrição</label>
                            <textarea class="form-control form-control-sm" id="edit_ativo_descricao" name="descricao" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-bold">Salvar Alterações</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/theme.js"></script>

    <!-- Script JS para capturar os dados do botão e preencher o Modal dinamicamente -->
    <script>
        const modalEditarAtivo = document.getElementById('modalEditarServicoAtivo');
        if (modalEditarAtivo) {
            modalEditarAtivo.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget; // Botão que disparou o modal

                // Extrai as informações dos atributos data-*
                const id = button.getAttribute('data-id');
                const nome = button.getAttribute('data-nome');
                const preco = button.getAttribute('data-preco');
                const duracao = button.getAttribute('data-duracao');
                const descricao = button.getAttribute('data-descricao');

                // Injeta os dados capturados nos campos do formulário dentro do modal
                document.getElementById('edit_ativo_id').value = id;
                document.getElementById('edit_ativo_nome').value = nome;
                document.getElementById('edit_ativo_preco').value = preco;
                document.getElementById('edit_ativo_duracao').value = duracao;
                document.getElementById('edit_ativo_descricao').value = descricao;
            });
        }
    </script>
</body>

</html>