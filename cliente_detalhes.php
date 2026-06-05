<?php
require_once 'config/conexao.php';
require_once 'config/helpers.php';
require_once 'config/security.php';
verificarLogado();

$tipoUsuario = $_SESSION['usuario_tipo'];
$id_barbearia = isset($_SESSION['barbearia_id']) ? (int)$_SESSION['barbearia_id'] : 1;

// SEGURANÇA: Se não for admin, bloqueia
if ($tipoUsuario !== 'admin') {
    header("Location: index.php");
    exit;
}

$cliente_id = (int)($_GET['id'] ?? 0);

if ($cliente_id <= 0) {
    header("Location: clientes.php");
    exit;
}

// Buscar dados do cliente
$sql_cliente = "
    SELECT id, nome, email, telefone, tipo, data_cadastro, ativo 
    FROM usuarios 
    WHERE id = ? AND barbearia_id = ? AND tipo = 'cliente'
";

$stmt = mysqli_prepare($conn, $sql_cliente);
mysqli_stmt_bind_param($stmt, "ii", $cliente_id, $id_barbearia);
mysqli_stmt_execute($stmt);
$cliente = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$cliente) {
    header("Location: clientes.php");
    exit;
}

// Buscar agendamentos do cliente
$sql_agendamentos = "
    SELECT a.id, a.data_hora, a.status, s.nome as servico, s.preco, a.observacoes
    FROM agendamentos a
    JOIN servicos s ON a.servico_id = s.id
    WHERE a.cliente_id = ? AND a.barbearia_id = ?
    ORDER BY a.data_hora DESC
";

$stmt2 = mysqli_prepare($conn, $sql_agendamentos);
mysqli_stmt_bind_param($stmt2, "ii", $cliente_id, $id_barbearia);
mysqli_stmt_execute($stmt2);
$agendamentos = mysqli_stmt_get_result($stmt2);

// Estatísticas
$sql_stats = "
    SELECT 
        COUNT(a.id) as total,
        SUM(CASE WHEN a.status = 'concluido' THEN 1 ELSE 0 END) as concluidos,
        SUM(CASE WHEN a.status = 'concluido' THEN s.preco ELSE 0 END) as total_gasto,
        SUM(CASE WHEN a.status IN ('pendente', 'confirmado') THEN 1 ELSE 0 END) as proximos
    FROM agendamentos a
    LEFT JOIN servicos s ON a.servico_id = s.id
    WHERE a.cliente_id = ? AND a.barbearia_id = ?
";

$stmt3 = mysqli_prepare($conn, $sql_stats);
mysqli_stmt_bind_param($stmt3, "ii", $cliente_id, $id_barbearia);
mysqli_stmt_execute($stmt3);
$stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt3));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes do Cliente - BarberManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php require_once 'layouts/nav.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-4">
        <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
            <div>
                <h1 class="h2 mb-0 fw-bold text-body"><?php echo safe($cliente['nome']); ?></h1>
                <p class="text-muted small mb-0">Cliente desde <?php echo date('d/m/Y', strtotime($cliente['data_cadastro'])); ?></p>
            </div>
            <a href="clientes.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Voltar</a>
        </div>

        <!-- Cartões de Estatísticas -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card bg-light shadow-sm h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-calendar-check text-success fs-2 mb-2 d-block"></i>
                        <p class="text-muted small mb-1">Agendamentos Concluídos</p>
                        <h3 class="mb-0 fw-bold"><?php echo (int)$stats['concluidos']; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card bg-light shadow-sm h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-calendar-event text-primary fs-2 mb-2 d-block"></i>
                        <p class="text-muted small mb-1">Próximos Agendamentos</p>
                        <h3 class="mb-0 fw-bold"><?php echo (int)$stats['proximos']; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card bg-light shadow-sm h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-cash-coin text-warning fs-2 mb-2 d-block"></i>
                        <p class="text-muted small mb-1">Total Gasto</p>
                        <h3 class="mb-0 fw-bold">R$ <?php echo number_format((float)($stats['total_gasto'] ?? 0), 2, ',', '.'); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card bg-light shadow-sm h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-hash fs-2 mb-2 d-block text-secondary"></i>
                        <p class="text-muted small mb-1">Total de Serviços</p>
                        <h3 class="mb-0 fw-bold"><?php echo (int)$stats['total']; ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Informações de Contato -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0 small fw-bold"><i class="bi bi-person-circle me-2"></i>Informações de Contato</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-md-6 mb-3">
                        <p class="text-muted small mb-1"><i class="bi bi-envelope"></i> E-mail</p>
                        <p class="mb-0"><code><?php echo safe($cliente['email']); ?></code></p>
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <p class="text-muted small mb-1"><i class="bi bi-telephone"></i> Telefone</p>
                        <p class="mb-0"><?php echo safe($cliente['telefone'] ?: '—'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Histórico de Agendamentos -->
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0 small fw-bold"><i class="bi bi-calendar2-range me-2"></i>Histórico de Agendamentos</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small">Data/Hora</th>
                            <th class="small d-none d-md-table-cell">Serviço</th>
                            <th class="small text-end d-none d-md-table-cell">Valor</th>
                            <th class="small text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($agendamento = mysqli_fetch_assoc($agendamentos)): ?>
                            <tr>
                                <td class="small">
                                    <strong><?php echo date('d/m/Y H:i', strtotime($agendamento['data_hora'])); ?></strong>
                                    <br>
                                    <span class="text-muted d-md-none"><?php echo safe($agendamento['servico']); ?></span>
                                </td>
                                <td class="small d-none d-md-table-cell"><?php echo safe($agendamento['servico']); ?></td>
                                <td class="small text-end d-none d-md-table-cell fw-bold">R$ <?php echo number_format((float)$agendamento['preco'], 2, ',', '.'); ?></td>
                                <td class="text-center small">
                                    <?php 
                                    $status_classe = [
                                        'pendente' => 'warning',
                                        'confirmado' => 'info',
                                        'concluido' => 'success',
                                        'cancelado' => 'danger'
                                    ];
                                    $status_label = [
                                        'pendente' => 'Pendente',
                                        'confirmado' => 'Confirmado',
                                        'concluido' => 'Concluído',
                                        'cancelado' => 'Cancelado'
                                    ];
                                    $classe = $status_classe[$agendamento['status']] ?? 'secondary';
                                    $label = $status_label[$agendamento['status']] ?? 'Desconhecido';
                                    ?>
                                    <span class="badge bg-<?php echo $classe; ?>"><?php echo $label; ?></span>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if (mysqli_num_rows($agendamentos) == 0): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3 small">
                                    <i class="bi bi-inbox me-2"></i>Nenhum agendamento encontrado.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/theme.js"></script>
</body>
</html>
