<?php
require_once 'config/conexao.php';
require_once 'config/helpers.php';
require_once 'config/security.php';
verificarLogado();

// Apenas administradores gerenciam itens desativados
if ($_SESSION['usuario_tipo'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$mensagem = "";
$id_barbearia = isset($_SESSION['barbearia_id']) ? (int)$_SESSION['barbearia_id'] : 1;

// Filtro atual da página (padrão: colaboradores)
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'colaboradores';

// 1. AÇÃO: REATIVAR ITEM
if (isset($_GET['reativar']) && isset($_GET['tipo'])) {
    $id_reativar = (int)$_GET['reativar'];
    $tipo_item = $_GET['tipo'];

    if ($tipo_item === 'colaborador') {
        $stmt = mysqli_prepare($conn, "UPDATE usuarios SET ativo = 1 WHERE id = ? AND barbearia_id = ? AND tipo = 'funcionario'");
        mysqli_stmt_bind_param($stmt, "ii", $id_reativar, $id_barbearia);
        mysqli_stmt_execute($stmt);
        $mensagem = alertaSucesso("Colaborador reativado com sucesso!");
    } elseif ($tipo_item === 'servico') {
        $stmt = mysqli_prepare($conn, "UPDATE servicos SET ativo = 1 WHERE id = ? AND barbearia_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $id_reativar, $id_barbearia);
        mysqli_stmt_execute($stmt);
        $mensagem = alertaSucesso("Serviço reativado com sucesso!");
    }
}

// 2. AÇÃO: ATUALIZAR DADOS (PREÇO, NOME, ETC)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_atualizar'])) {
    validarTokenCSRF($_POST['csrf'] ?? '');
    
    $tipo_edicao = $_POST['tipo_edicao'];
    $id_editar = (int)$_POST['id'];

    if ($tipo_edicao === 'colaborador') {
        $nome = sanitizarString($_POST['nome']);
        $telefone = sanitizarString($_POST['telefone']);

        $stmt = mysqli_prepare($conn, "UPDATE usuarios SET nome = ?, telefone = ? WHERE id = ? AND barbearia_id = ?");
        mysqli_stmt_bind_param($stmt, "ssii", $nome, $telefone, $id_editar, $id_barbearia);
        mysqli_stmt_execute($stmt);
        $mensagem = alertaSucesso("Dados do colaborador atualizados!");
    } elseif ($tipo_edicao === 'servico') {
        $nome = sanitizarString($_POST['nome']);
        $preco = (float)$_POST['preco'];
        $duracao = (int)$_POST['duracao_minutos'];

        $stmt = mysqli_prepare($conn, "UPDATE servicos SET nome = ?, preco = ?, duracao_minutos = ? WHERE id = ? AND barbearia_id = ?");
        mysqli_stmt_bind_param($stmt, "sdiii", $nome, $preco, $duracao, $id_editar, $id_barbearia);
        mysqli_stmt_execute($stmt);
        $mensagem = alertaSucesso("Serviço e preço atualizados com sucesso!");
    }
}

// 3. BUSCAR OS DADOS DEPENDENDO DO FILTRO SELECIONADO
$lista_colaboradores = [];
$lista_servicos = [];

if ($filtro === 'colaboradores') {
    $stmt_list = mysqli_prepare($conn, "SELECT id, nome, email, telefone FROM usuarios WHERE tipo = 'funcionario' AND barbearia_id = ? AND ativo = 0 ORDER BY nome ASC");
    mysqli_stmt_bind_param($stmt_list, "i", $id_barbearia);
    mysqli_stmt_execute($stmt_list);
    $res = mysqli_stmt_get_result($stmt_list);
    while ($row = mysqli_fetch_assoc($res)) $lista_colaboradores[] = $row;
} else {
    $stmt_list = mysqli_prepare($conn, "SELECT id, nome, preco, duracao_minutos, descricao FROM servicos WHERE barbearia_id = ? AND ativo = 0 ORDER BY nome ASC");
    mysqli_stmt_bind_param($stmt_list, "i", $id_barbearia);
    mysqli_stmt_execute($stmt_list);
    $res = mysqli_stmt_get_result($stmt_list);
    while ($row = mysqli_fetch_assoc($res)) $lista_servicos[] = $row;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arquivo de Desativos - BarberManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <?php include 'layouts/nav.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom gap-2">
            <h1 class="h2"><i class="bi bi-archive me-2 text-danger"></i>Arquivo Histórico (Desativos)</h1>
        </div>

        <?php echo $mensagem; ?>

        <div class="btn-group mb-4 w-100 w-md-auto" role="group">
            <a href="desativos.php?filtro=colaboradores" class="btn <?php echo $filtro === 'colaboradores' ? 'btn-dark' : 'btn-outline-dark'; ?>">
                <i class="bi bi-people me-2"></i>Colaboradores Desativados
            </a>
            <a href="desativos.php?filtro=servicos" class="btn <?php echo $filtro === 'servicos' ? 'btn-dark' : 'btn-outline-dark'; ?>">
                <i class="bi bi-tags me-2"></i>Serviços Desativados
            </a>
        </div>

        <div class="card p-3 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <?php if ($filtro === 'colaboradores'): ?>
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>E-mail</th>
                                <th>Telefone</th>
                                <th class="text-end">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lista_colaboradores as $colab): ?>
                                <tr>
                                    <td class="fw-bold text-muted"><?php echo htmlspecialchars($colab['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($colab['email']); ?></td>
                                    <td><?php echo htmlspecialchars($colab['telefone']); ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-secondary me-1" data-bs-toggle="modal" data-bs-target="#modalEditarColab" data-id="<?php echo $colab['id']; ?>" data-nome="<?php echo htmlspecialchars($colab['nome']); ?>" data-telefone="<?php echo htmlspecialchars($colab['telefone']); ?>">
                                            <i class="bi bi-pencil"></i> Editar
                                        </button>
                                        <a href="desativos.php?filtro=colaboradores&reativar=<?php echo $colab['id']; ?>&tipo=colaborador" class="btn btn-sm btn-success">
                                            <i class="bi bi-arrow-counterclockwise"></i> Reativar
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($lista_colaboradores)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">Nenhum colaborador desativado.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>

                    <?php else: ?>
                        <thead>
                            <tr>
                                <th>Nome do Serviço</th>
                                <th>Preço Antigo</th>
                                <th>Duração</th>
                                <th class="text-end">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lista_servicos as $serv): ?>
                                <tr>
                                    <td class="fw-bold text-muted"><?php echo htmlspecialchars($serv['nome']); ?></td>
                                    <td class="fw-bold text-primary">R$ <?php echo number_format($serv['preco'], 2, ',', '.'); ?></td>
                                    <td><?php echo $serv['duracao_minutos']; ?> min</td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-secondary me-1" data-bs-toggle="modal" data-bs-target="#modalEditarServico" data-id="<?php echo $serv['id']; ?>" data-nome="<?php echo htmlspecialchars($serv['nome']); ?>" data-preco="<?php echo $serv['preco']; ?>" data-duracao="<?php echo $serv['duracao_minutos']; ?>">
                                            <i class="bi bi-pencil"></i> Ajustar Preço
                                        </button>
                                        <a href="desativos.php?filtro=servicos&reativar=<?php echo $serv['id']; ?>&tipo=servico" class="btn btn-sm btn-success">
                                            <i class="bi bi-arrow-counterclockwise"></i> Reativar
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($lista_servicos)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">Nenhum serviço desativado.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </main>
    </div>
    </div>

    <div class="modal fade" id="modalEditarColab" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Atualizar Colaborador</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="desativos.php?filtro=colaboradores" method="POST">
                    <div class="modal-body">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="acao_atualizar" value="1">
                        <input type="hidden" name="tipo_edicao" value="colaborador">
                        <input type="hidden" id="edit_colab_id" name="id">
                        <div class="mb-3">
                            <label class="form-label">Nome Completo</label>
                            <input type="text" class="form-control" id="edit_colab_nome" name="nome" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Telefone</label>
                            <input type="text" class="form-control" id="edit_colab_telefone" name="telefone">
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Salvar Mudanças</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditarServico" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Ajustar Serviço & Preço</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="desativos.php?filtro=servicos" method="POST">
                    <div class="modal-body">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="acao_atualizar" value="1">
                        <input type="hidden" name="tipo_edicao" value="servico">
                        <input type="hidden" id="edit_serv_id" name="id">
                        <div class="mb-3">
                            <label class="form-label">Nome do Serviço</label>
                            <input type="text" class="form-control" id="edit_serv_nome" name="nome" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Novo Preço (R$)</label>
                            <input type="number" step="0.01" class="form-control" id="edit_serv_preco" name="preco" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Duração (Minutos)</label>
                            <input type="number" class="form-control" id="edit_serv_duracao" name="duracao_minutos" required>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Atualizar Valores</button></div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/theme.js"></script>
    <script>
        // Preenche modal de colaboradores
        const modalColab = document.getElementById('modalEditarColab');
        if (modalColab) {
            modalColab.addEventListener('show.bs.modal', function(event) {
                const btn = event.relatedTarget;
                document.getElementById('edit_colab_id').value = btn.getAttribute('data-id');
                document.getElementById('edit_colab_nome').value = btn.getAttribute('data-nome');
                document.getElementById('edit_colab_telefone').value = btn.getAttribute('data-telefone');
            });
        }

        // Preenche modal de serviços
        const modalServ = document.getElementById('modalEditarServico');
        if (modalServ) {
            modalServ.addEventListener('show.bs.modal', function(event) {
                const btn = event.relatedTarget;
                document.getElementById('edit_serv_id').value = btn.getAttribute('data-id');
                document.getElementById('edit_serv_nome').value = btn.getAttribute('data-nome');
                document.getElementById('edit_serv_preco').value = btn.getAttribute('data-preco');
                document.getElementById('edit_serv_duracao').value = btn.getAttribute('data-duracao');
            });
        }
    </script>
</body>

</html>