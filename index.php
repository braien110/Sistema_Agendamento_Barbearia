<?php
require_once 'config/conexao.php';
require_once 'config/helpers.php';
require_once 'config/security.php';
verificarLogado();

$tipoUsuario = $_SESSION['usuario_tipo'];
$id_barbearia = isset($_SESSION['barbearia_id']) ? (int)$_SESSION['barbearia_id'] : 1;

// 1. QUERY PARA BUSCAR OS CARD FINANCEIROS (APENAS DO MÊS ATUAL)
$total_lucro = 0;
$total_despesa = 0;
$saldo_liquido = 0;

if ($tipoUsuario === 'admin') {
    $mes_atual = date('m');
    $ano_atual = date('Y');

    $sql_cards = "SELECT 
                    SUM(CASE WHEN tipo = 'receita' THEN valor ELSE 0 END) AS lucro,
                    SUM(CASE WHEN tipo = 'despesa' THEN valor ELSE 0 END) AS despesa
                  FROM financeiro 
                  WHERE barbearia_id = ? AND MONTH(data_movimentacao) = ? AND YEAR(data_movimentacao) = ?";

    $stmt_cards = mysqli_prepare($conn, $sql_cards);
    mysqli_stmt_bind_param($stmt_cards, "iss", $id_barbearia, $mes_atual, $ano_atual);
    mysqli_stmt_execute($stmt_cards);
    $res_cards = mysqli_stmt_get_result($stmt_cards);

    if ($cards = mysqli_fetch_assoc($res_cards)) {
        $total_lucro = (float)$cards['lucro'];
        $total_despesa = (float)$cards['despesa'];
        $saldo_liquido = $total_lucro - $total_despesa;
    }
}

// 2. QUERY PARA PROXIMOS AGENDAMENTOS COM FILTRO DE DIA
$data_hoje = date('Y-m-d');
$data_filtro = isset($_GET['data_filtro']) && !empty($_GET['data_filtro']) ? $_GET['data_filtro'] : $data_hoje;

// Validar data
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_filtro)) {
    $data_filtro = $data_hoje;
}

$sql_prox_agenda = "SELECT a.id, a.data_hora, a.status, u.nome AS cliente_nome, s.nome AS servico_nome
                    FROM agendamentos a
                    JOIN usuarios u ON a.cliente_id = u.id
                    JOIN servicos s ON a.servico_id = s.id
                    WHERE a.barbearia_id = ? AND DATE(a.data_hora) = ? AND a.status IN ('pendente', 'confirmado')
                    ORDER BY TIME(a.data_hora) ASC";

$stmt_prox = mysqli_prepare($conn, $sql_prox_agenda);
mysqli_stmt_bind_param($stmt_prox, "is", $id_barbearia, $data_filtro);
mysqli_stmt_execute($stmt_prox);
$resultado_prox = mysqli_stmt_get_result($stmt_prox);

// Buscar datas disponíveis para o filtro
$sql_datas = "SELECT DISTINCT DATE(data_hora) as data_disponivel
              FROM agendamentos
              WHERE barbearia_id = ? AND DATE(data_hora) >= ? AND status IN ('pendente', 'confirmado')
              ORDER BY data_disponivel ASC";

$stmt_datas = mysqli_prepare($conn, $sql_datas);
mysqli_stmt_bind_param($stmt_datas, "is", $id_barbearia, $data_hoje);
mysqli_stmt_execute($stmt_datas);
$resultado_datas = mysqli_stmt_get_result($stmt_datas);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Geral - BarberManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <?php require_once 'layouts/nav.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom gap-2">
            <h1 class="h2 m-0">Painel Geral</h1>
        </div>

        <?php if ($tipoUsuario === 'admin'): ?>
            <div class="row g-2 g-md-3 mb-4">
                <!-- Gráfico de Faturamento (Chart.js) -->
                <div class="col-12 col-lg-8">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header bg-transparent py-3">
                            <h6 class="m-0 fw-bold text-body"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Desempenho Semanal</h6>
                        </div>
                        <div class="card-body p-2 p-md-3">
                            <div style="height: 250px; position: relative;">
                                <canvas id="faturamentoChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Cards de Resumo -->
                <div class="col-12 col-lg-4">
                    <div class="d-flex flex-column gap-2 h-100">
                        <div class="card text-bg-success p-3 border-0 flex-grow-1 shadow-sm">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <div class="flex-grow-1 min-width-0">
                                    <h6 class="mb-1 small">Lucros (Mês Atual)</h6>
                                    <h4 class="m-0">R$ <?php echo number_format($total_lucro, 2, ',', '.'); ?></h4>
                                </div>
                                <i class="bi bi-graph-up-arrow fs-2 opacity-50"></i>
                            </div>
                        </div>
                        <div class="card text-bg-danger p-3 border-0 flex-grow-1 shadow-sm">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <div class="flex-grow-1 min-width-0">
                                    <h6 class="mb-1 small">Despesas (Mês Atual)</h6>
                                    <h4 class="m-0">R$ <?php echo number_format($total_despesa, 2, ',', '.'); ?></h4>
                                </div>
                                <i class="bi bi-graph-down-arrow fs-2 opacity-50"></i>
                            </div>
                        </div>
                        <div class="card text-bg-primary p-3 border-0 flex-grow-1 shadow-sm">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <div class="flex-grow-1 min-width-0">
                                    <h6 class="mb-1 small">Saldo Líquido</h6>
                                    <h4 class="m-0">R$ <?php echo number_format($saldo_liquido, 2, ',', '.'); ?></h4>
                                </div>
                                <i class="bi bi-wallet2 fs-2 opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info border-0 shadow-sm mb-4 py-2 small">
                <i class="bi bi-info-circle-fill me-2"></i> Painel Operacional ativo. Gerencie os horários e atendimentos pelo painel lateral.
            </div>
        <?php endif; ?>

        <div class="card p-3 shadow-sm">
            <h5 class="card-title mb-3"><i class="bi bi-clock-history me-2"></i>Próximos Atendimentos Fila</h5>
            
            <!-- Filtro de Data - Responsivo -->
            <div class="mb-3">
                <form method="GET" class="d-flex flex-column flex-sm-row gap-2">
                    <div class="flex-grow-1">
                        <label for="data_filtro" class="form-label mb-1 small">Filtrar por data:</label>
                        <input 
                            type="date" 
                            id="data_filtro" 
                            name="data_filtro" 
                            class="form-control form-control-sm" 
                            value="<?php echo $data_filtro; ?>"
                            min="<?php echo $data_hoje; ?>"
                        >
                    </div>
                    <div class="d-flex gap-2 flex-column flex-sm-row align-items-end">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i><span class="d-none d-sm-inline">Filtrar</span></button>
                        <a href="index.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-clockwise me-1"></i><span class="d-none d-sm-inline">Limpar</span></a>
                    </div>
                </form>
            </div>

            <!-- Lista de datas disponíveis (atalhos) -->
            <?php if (mysqli_num_rows($resultado_datas) > 0): ?>
                <div class="mb-3 pb-2 border-bottom">
                    <small class="text-muted d-block mb-2">Datas com agendamentos:</small>
                    <div class="d-flex gap-2 flex-wrap overflow-auto pb-2">
                        <?php 
                        mysqli_data_seek($resultado_datas, 0);
                        while ($row_data = mysqli_fetch_assoc($resultado_datas)):
                            $data_fmt = $row_data['data_disponivel'];
                            $data_display = date('d/m', strtotime($data_fmt));
                            $is_active = ($data_fmt === $data_filtro) ? 'active' : '';
                        ?>
                            <a href="?data_filtro=<?php echo $data_fmt; ?>" 
                               class="btn btn-outline-secondary btn-sm flex-shrink-0 <?php echo $is_active; ?>">
                                <?php echo $data_display; ?>
                            </a>
                        <?php endwhile; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Tabela Responsiva -->
            <div class="table-responsive">
                <table class="table table-hover align-middle table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Horário</th>
                            <th class="d-none d-md-table-cell">Cliente</th>
                            <th class="d-none d-lg-table-cell">Serviço</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($prox = mysqli_fetch_assoc($resultado_prox)):
                            $data_p = date('H:i', strtotime($prox['data_hora']));
                            $status_class = $prox['status'] === 'confirmado' ? 'bg-success' : 'bg-warning text-dark';
                        ?>
                            <tr>
                                <td class="fw-bold"><?php echo $data_p; ?></td>
                                <td class="d-none d-md-table-cell"><span class="d-none d-md-inline"><?php echo safe($prox['cliente_nome']); ?></span></td>
                                <td class="d-none d-lg-table-cell"><span class="d-none d-lg-inline"><?php echo safe($prox['servico_nome']); ?></span></td>
                                <td><span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($prox['status']); ?></span></td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if (mysqli_num_rows($resultado_prox) == 0): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3 small">
                                    <i class="bi bi-inbox me-2"></i>Nenhum agendamento para <?php echo date('d/m/Y', strtotime($data_filtro)); ?>.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="assets/js/theme.js"></script>

    <?php if ($tipoUsuario === 'admin'): 
        // Buscar dados reais para o gráfico (últimos 7 dias)
        $labels = [];
        $valores = [];
        for ($i = 6; $i >= 0; $i--) {
            $data_p = date('Y-m-d', strtotime("-$i days"));
            $labels[] = date('d/m', strtotime($data_p));
            
            $sql_graf = "SELECT SUM(valor) as total FROM financeiro WHERE barbearia_id = ? AND tipo = 'receita' AND data_movimentacao = ?";
            $stmt_graf = mysqli_prepare($conn, $sql_graf);
            mysqli_stmt_bind_param($stmt_graf, "is", $id_barbearia, $data_p);
            mysqli_stmt_execute($stmt_graf);
            $res_graf = mysqli_stmt_get_result($stmt_graf);
            $valores[] = (float)(mysqli_fetch_assoc($res_graf)['total'] ?? 0);
        }
    ?>
    <script>
        const ctx = document.getElementById('faturamentoChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($labels); ?>,
                    datasets: [{
                        label: 'Receita Diária (R$)',
                        data: <?php echo json_encode($valores); ?>,
                        borderWidth: 3,
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13, 110, 253, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    aspectRatio: 2,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { display: false } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }
    </script>
    <?php endif; ?>
</body>

</html>