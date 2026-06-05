<?php
require_once 'config/conexao.php';
require_once 'config/helpers.php';
require_once 'config/security.php';
verificarLogado();

$tipoUsuario = $_SESSION['usuario_tipo'];
// Captura a barbearia do usuário logado na sessão (Garante o isolamento entre as lojas)
$id_barbearia = isset($_SESSION['barbearia_id']) ? (int)$_SESSION['barbearia_id'] : 1;
$mensagem = "";

// 1. AÇÃO: CADASTRAR AGENDAMENTO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_agendar'])) {
    validarTokenCSRF($_POST['csrf'] ?? '');
    
    $nome_cliente = trim($_POST['nome_cliente']);
    $servico_id = (int)$_POST['servico_id'];
    $funcionario_id = (int)$_POST['funcionario_id'];
    $data_hora = $_POST['data_hora'];

    // Inicia transação para garantir integridade e SKIP LOCK
    mysqli_begin_transaction($conn);

    try {
        // Verifica se o cliente já existe nesta barbearia pelo nome
        $stmt_cli = mysqli_prepare($conn, "SELECT id FROM usuarios WHERE nome = ? AND barbearia_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_cli, "si", $nome_cliente, $id_barbearia);
        mysqli_stmt_execute($stmt_cli);
        $res_cli = mysqli_stmt_get_result($stmt_cli);

        if ($cli = mysqli_fetch_assoc($res_cli)) {
            $cliente_id = $cli['id'];
        } else {
            // Se não existir, cria o cliente amarrado à barbearia atual
            $email_ficticio = "cliente_" . time() . "@barbearia.com";
            $senha_ficticia = password_hash("123456", PASSWORD_DEFAULT);
            $stmt_cad_cli = mysqli_prepare($conn, "INSERT INTO usuarios (barbearia_id, nome, email, senha, tipo) VALUES (?, ?, ?, ?, 'cliente')");
            mysqli_stmt_bind_param($stmt_cad_cli, "isss", $id_barbearia, $nome_cliente, $email_ficticio, $senha_ficticia);
            mysqli_stmt_execute($stmt_cad_cli);
            $cliente_id = mysqli_insert_id($conn);
        }

        // MECANISMO DE BLOQUEIO: Verifica se o horário já está ocupado para este barbeiro
        // Nota: Removido SKIP LOCK para compatibilidade com versões mais antigas do MariaDB
        $sql_check = "SELECT id FROM agendamentos 
                      WHERE barbearia_id = ? AND funcionario_id = ? AND data_hora = ? 
                      AND status IN ('pendente', 'confirmado') 
                      FOR UPDATE";
        $stmt_check = mysqli_prepare($conn, $sql_check);
        mysqli_stmt_bind_param($stmt_check, "iis", $id_barbearia, $funcionario_id, $data_hora);
        mysqli_stmt_execute($stmt_check);
        $res_check = mysqli_stmt_get_result($stmt_check);

        if (mysqli_num_rows($res_check) > 0) {
            throw new Exception("Este horário já foi reservado para este profissional.");
        }

        // Insere o agendamento vinculando a barbearia atual
        $stmt_age = mysqli_prepare($conn, "INSERT INTO agendamentos (barbearia_id, cliente_id, servico_id, funcionario_id, data_hora, status) VALUES (?, ?, ?, ?, ?, 'pendente')");
        mysqli_stmt_bind_param($stmt_age, "iiiis", $id_barbearia, $cliente_id, $servico_id, $funcionario_id, $data_hora);
        mysqli_stmt_execute($stmt_age);

        mysqli_commit($conn);
        $mensagem = alertaSucesso("Agendamento realizado com sucesso!");
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $mensagem = alertaErro($e->getMessage());
    }
}

// 2. AÇÃO: ALTERAR HORÁRIO (REAGENDAR)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_reagendar'])) {
    validarTokenCSRF($_POST['csrf'] ?? '');
    
    $id_agendamento = (int)$_POST['id'];
    $nova_data_hora = $_POST['data_hora'];

    // Segurança: Só altera se o agendamento pertencer à barbearia do usuário logado
    $stmt_re = mysqli_prepare($conn, "UPDATE agendamentos SET data_hora = ?, status = 'confirmado' WHERE id = ? AND barbearia_id = ?");
    mysqli_stmt_bind_param($stmt_re, "sii", $nova_data_hora, $id_agendamento, $id_barbearia);
    mysqli_stmt_execute($stmt_re);

    $mensagem = alertaSucesso("Horário alterado com sucesso!");
}

// 3. AÇÃO: CONCLUIR ATENDIMENTO (GERA RECEITA AUTOMÁTICA)
if (isset($_GET['concluir'])) {
    $id_concluir = (int)$_GET['concluir'];

    // Busca o valor do serviço (Garante que pertence à barbearia certa)
    $stmt_info = mysqli_prepare($conn, "SELECT a.id, s.nome AS servico_nome, s.preco FROM agendamentos a 
                 JOIN servicos s ON a.servico_id = s.id 
                 WHERE a.id = ? AND a.barbearia_id = ?");
    mysqli_stmt_bind_param($stmt_info, "ii", $id_concluir, $id_barbearia);
    mysqli_stmt_execute($stmt_info);
    $res_info = mysqli_stmt_get_result($stmt_info);

    if ($info = mysqli_fetch_assoc($res_info)) {
        mysqli_begin_transaction($conn);
        try {
            // Atualiza status do agendamento
            $stmt_upd = mysqli_prepare($conn, "UPDATE agendamentos SET status = 'concluido' WHERE id = ?");
            mysqli_stmt_bind_param($stmt_upd, "i", $id_concluir);
            mysqli_stmt_execute($stmt_upd);

            // Insere na tabela financeira da barbearia atual
            $descricao_fin = "Atendimento: " . $info['servico_nome'];
            $preco = $info['preco'];
            $data_hoje = date('Y-m-d');

            $stmt_fin = mysqli_prepare($conn, "INSERT INTO financeiro (barbearia_id, descricao, valor, tipo, categoria, data_movimentacao, agendamento_id) VALUES (?, ?, ?, 'receita', 'Serviço', ?, ?)");
            mysqli_stmt_bind_param($stmt_fin, "isdsi", $id_barbearia, $descricao_fin, $preco, $data_hoje, $id_concluir);
            mysqli_stmt_execute($stmt_fin);

            mysqli_commit($conn);
            $mensagem = alertaSucesso("Atendimento concluído e financeiro atualizado!");
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $mensagem = alertaErro("Erro ao concluir atendimento.");
        }
    }
}

// 4. AÇÃO: CANCELAR ATENDIMENTO (DESMARCAR)
if (isset($_GET['cancelar'])) {
    $id_cancelar = (int)$_GET['cancelar'];

    // Segurança: Só cancela se for da mesma barbearia
    $stmt_canc = mysqli_prepare($conn, "UPDATE agendamentos SET status = 'cancelado' WHERE id = ? AND barbearia_id = ?");
    mysqli_stmt_bind_param($stmt_canc, "ii", $id_cancelar, $id_barbearia);
    mysqli_stmt_execute($stmt_canc);

    $mensagem = alertaSucesso("Agendamento cancelado.");
}

// 5. AÇÃO: ALTERAR STATUS MANUALMENTE
if (isset($_GET['status_manual']) && isset($_GET['id'])) {
    $id_status = (int)$_GET['id'];
    $novo_status = $_GET['status_manual'];
    $status_validos = ['pendente', 'confirmado', 'concluido', 'cancelado'];

    if (in_array($novo_status, $status_validos)) {
        // Se mudar para concluído, gera o financeiro se ainda não existir
        if ($novo_status === 'concluido') {
            header("Location: agenda.php?concluir=$id_status");
            exit;
        }

        $stmt_status = mysqli_prepare($conn, "UPDATE agendamentos SET status = ? WHERE id = ? AND barbearia_id = ?");
        mysqli_stmt_bind_param($stmt_status, "sii", $novo_status, $id_status, $id_barbearia);
        mysqli_stmt_execute($stmt_status);
        $mensagem = alertaSucesso("Status atualizado para " . ucfirst($novo_status));
    }
}

// BUSCA APENAS OS SERVIÇOS CADASTRADOS E ATIVOS PARA ESTA BARBEARIA
$lista_servicos = mysqli_query($conn, "SELECT id, nome, preco FROM servicos WHERE barbearia_id = $id_barbearia AND ativo = 1 ORDER BY nome ASC");

// BUSCA OS COLABORADORES DA BARBEARIA
$lista_colaboradores = mysqli_query($conn, "SELECT id, nome FROM usuarios WHERE barbearia_id = $id_barbearia AND tipo IN ('funcionario', 'admin') AND ativo = 1 ORDER BY nome ASC");

// BUSCA APENAS OS AGENDAMENTOS DESTA BARBEARIA (ORDEM DECRESCENTE)
$sql_agenda = "SELECT a.id, a.data_hora, a.status, u.nome AS cliente_nome, s.nome AS servico_nome, s.preco, f.nome AS funcionario_nome
               FROM agendamentos a
               JOIN usuarios u ON a.cliente_id = u.id
               JOIN servicos s ON a.servico_id = s.id
               LEFT JOIN usuarios f ON a.funcionario_id = f.id
               WHERE a.barbearia_id = $id_barbearia
               ORDER BY a.data_hora DESC";
$lista_agendamentos = mysqli_query($conn, $sql_agenda);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda e Horários - BarberManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <?php require_once 'layouts/nav.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-4">

        <!-- Título Responsivo -->
        <div class="pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2 mb-0 fw-bold text-body">Agenda e Horários</h1>
            <p class="text-muted small mb-0">Gerencie os horários e serviços dos clientes</p>
        </div>

        <?php if (!empty($mensagem)) echo $mensagem; ?>

        <!-- Botão Responsivo -->
        <div class="d-flex justify-content-end mb-3">
            <button class="btn btn-primary fw-semibold shadow-sm d-flex align-items-center gap-2 w-100 w-sm-auto justify-content-center" data-bs-toggle="modal" data-bs-target="#modalAgendamento">
                <i class="bi bi-plus-circle-fill"></i> <span class="d-none d-sm-inline">Novo Agendamento</span><span class="d-sm-none">Agendar</span>
            </button>
        </div>

        <div class="card p-2 p-sm-3 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small">Data / Hora</th>
                            <th class="small d-none d-md-table-cell">Cliente</th>
                            <th class="small d-none d-lg-table-cell">Profissional</th>
                            <th class="small d-none d-lg-table-cell">Serviço</th>
                            <th class="small">Status</th>
                            <th class="small text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($agenda = mysqli_fetch_assoc($lista_agendamentos)):
                            $data_formatada = date('d/m/Y - H:i', strtotime($agenda['data_hora']));
                            $data_curta = date('d/m H:i', strtotime($agenda['data_hora']));

                            // Definição de cores dos Badges
                            $badge_class = "bg-warning text-dark";
                            if ($agenda['status'] == 'concluido') $badge_class = "bg-success";
                            if ($agenda['status'] == 'cancelado') $badge_class = "bg-danger";
                            if ($agenda['status'] == 'confirmado') $badge_class = "bg-info text-dark";
                        ?>
                            <tr>
                                <td class="fw-bold small">
                                    <span class="d-md-none"><?php echo $data_curta; ?></span>
                                    <span class="d-none d-md-inline"><?php echo $data_formatada; ?></span>
                                </td>
                                <td class="d-none d-md-table-cell small"><?php echo safe($agenda['cliente_nome']); ?></td>
                                <td class="d-none d-lg-table-cell small"><?php echo safe($agenda['funcionario_nome'] ?? 'N/A'); ?></td>
                                <td class="d-none d-lg-table-cell small"><?php echo safe($agenda['servico_nome']); ?> <span class="text-muted">(R$ <?php echo number_format($agenda['preco'], 2, ',', '.'); ?>)</span></td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm <?php echo $badge_class; ?> dropdown-toggle small border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <?php echo ucfirst($agenda['status']); ?>
                                        </button>
                                        <ul class="dropdown-menu shadow border-0 small">
                                            <li><a class="dropdown-item" href="agenda.php?status_manual=pendente&id=<?php echo $agenda['id']; ?>">Pendente</a></li>
                                            <li><a class="dropdown-item" href="agenda.php?status_manual=confirmado&id=<?php echo $agenda['id']; ?>">Confirmado</a></li>
                                            <li><a class="dropdown-item text-success fw-bold" href="agenda.php?status_manual=concluido&id=<?php echo $agenda['id']; ?>">Concluído</a></li>
                                            <li><a class="dropdown-item text-danger" href="agenda.php?status_manual=cancelado&id=<?php echo $agenda['id']; ?>">Cancelado</a></li>
                                        </ul>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?php if ($agenda['status'] !== 'concluido' && $agenda['status'] !== 'cancelado'): ?>
                                        <div class="d-flex d-md-flex flex-column flex-md-row gap-1 justify-content-center">
                                            <a href="agenda.php?concluir=<?php echo $agenda['id']; ?>" class="btn btn-sm btn-success py-1 px-2" title="Concluir"><i class="bi bi-check-lg"></i> <span class="d-none d-lg-inline">Concluir</span></a>

                                            <button class="btn btn-sm btn-outline-primary py-1 px-2" data-bs-toggle="modal" data-bs-target="#modalReagendar" data-id="<?php echo $agenda['id']; ?>" data-horario="<?php echo $agenda['data_hora']; ?>" title="Alterar horário"><i class="bi bi-clock-history"></i> <span class="d-none d-lg-inline">Alterar</span></button>

                                            <a href="agenda.php?cancelar=<?php echo $agenda['id']; ?>" class="btn btn-sm btn-outline-danger py-1 px-2" onclick="return confirm('Deseja mesmo desmarcar/cancelar este horário?')" title="Cancelar"><i class="bi bi-x-lg"></i> <span class="d-none d-lg-inline">Cancelar</span></a>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small d-block">Finalizado</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if (mysqli_num_rows($lista_agendamentos) == 0): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3 small"><i class="bi bi-inbox me-2"></i>Nenhum horário agendado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    </div>
    </div>

    <div class="modal fade" id="modalAgendamento" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold small">Novo Agendamento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="agenda.php" method="POST">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="acao_agendar" value="1">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nome do Cliente</label>
                            <input type="text" class="form-control form-control-sm" name="nome_cliente" required placeholder="Ex: Carlos Eduardo">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Profissional</label>
                            <select class="form-select form-select-sm" name="funcionario_id" required>
                                <?php
                                if (mysqli_num_rows($lista_colaboradores) > 0):
                                    mysqli_data_seek($lista_colaboradores, 0);
                                    while ($colab = mysqli_fetch_assoc($lista_colaboradores)): ?>
                                        <option value="<?php echo $colab['id']; ?>"><?php echo safe($colab['nome']); ?></option>
                                    <?php endwhile;
                                else: ?>
                                    <option value="" disabled>Nenhum profissional disponível</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Serviço</label>
                            <select class="form-select form-select-sm" name="servico_id" required>
                                <?php
                                if (mysqli_num_rows($lista_servicos) > 0):
                                    mysqli_data_seek($lista_servicos, 0);
                                    while ($servico = mysqli_fetch_assoc($lista_servicos)): ?>
                                        <option value="<?php echo $servico['id']; ?>"><?php echo htmlspecialchars($servico['nome']); ?> - R$ <?php echo number_format($servico['preco'], 2, ',', '.'); ?></option>
                                    <?php endwhile;
                                else: ?>
                                    <option value="" disabled>Nenhum serviço cadastrado</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Data e Hora</label>
                            <input type="datetime-local" class="form-control form-control-sm" name="data_hora" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 btn-sm fw-bold">Agendar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalReagendar" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold small"><i class="bi bi-clock me-2"></i>Alterar Horário</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="agenda.php" method="POST">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="acao_reagendar" value="1">
                        <input type="hidden" id="reagendar_id" name="id">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Novo Data e Hora</label>
                            <input type="datetime-local" class="form-control form-control-sm" id="reagendar_data_hora" name="data_hora" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 btn-sm fw-bold">Confirmar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/theme.js"></script>

    <script>
        const modalReagendar = document.getElementById('modalReagendar');
        if (modalReagendar) {
            modalReagendar.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const id = button.getAttribute('data-id');
                const horario = button.getAttribute('data-horario');

                document.getElementById('reagendar_id').value = id;
                document.getElementById('reagendar_data_hora').value = horario;
            });
        }
    </script>
</body>

</html>