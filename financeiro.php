<?php 
require_once 'config/conexao.php';
require_once 'config/helpers.php';
require_once 'config/security.php';
verificarLogado();

$id_barbearia = isset($_SESSION['barbearia_id']) ? (int)$_SESSION['barbearia_id'] : 1;

// Filtros de Período
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-t');

// Buscar todas as movimentações financeiras da barbearia no período selecionado
$sql_fluxo = "SELECT * FROM financeiro WHERE barbearia_id = ? AND data_movimentacao BETWEEN ? AND ? ORDER BY data_movimentacao DESC, id DESC";
$stmt_fluxo = mysqli_prepare($conn, $sql_fluxo);
mysqli_stmt_bind_param($stmt_fluxo, "iss", $id_barbearia, $data_inicio, $data_fim);
mysqli_stmt_execute($stmt_fluxo);
$resultado_fluxo = mysqli_stmt_get_result($stmt_fluxo);

// Totais para o resumo do período selecionado
$q_rec = "SELECT SUM(valor) as total FROM financeiro WHERE barbearia_id = ? AND tipo = 'receita' AND data_movimentacao BETWEEN ? AND ?";
$stmt_rec = mysqli_prepare($conn, $q_rec);
mysqli_stmt_bind_param($stmt_rec, "iss", $id_barbearia, $data_inicio, $data_fim);
mysqli_stmt_execute($stmt_rec);
$total_receitas = (float)(mysqli_stmt_get_result($stmt_rec)->fetch_assoc()['total'] ?? 0.00);

$q_des = "SELECT SUM(valor) as total FROM financeiro WHERE barbearia_id = ? AND tipo = 'despesa' AND data_movimentacao BETWEEN ? AND ?";
$stmt_des = mysqli_prepare($conn, $q_des);
mysqli_stmt_bind_param($stmt_des, "iss", $id_barbearia, $data_inicio, $data_fim);
mysqli_stmt_execute($stmt_des);
$total_despesas = (float)(mysqli_stmt_get_result($stmt_des)->fetch_assoc()['total'] ?? 0.00);

$saldo_periodo = $total_receitas - $total_despesas;

// Previsibilidade de Faturamento (Caixa Futuro)
// Agendamentos confirmados e pendentes para os próximos 7 dias
$hoje = date('Y-m-d');
$proximos_7 = date('Y-m-d', strtotime('+7 days'));
$sql_futuro = "SELECT SUM(s.preco) as total_estimado 
               FROM agendamentos a 
               JOIN servicos s ON a.servico_id = s.id 
               WHERE a.barbearia_id = ? AND a.status IN ('pendente', 'confirmado') 
               AND DATE(a.data_hora) BETWEEN ? AND ?";
$stmt_futuro = mysqli_prepare($conn, $sql_futuro);
mysqli_stmt_bind_param($stmt_futuro, "iss", $id_barbearia, $hoje, $proximos_7);
mysqli_stmt_execute($stmt_futuro);
$caixa_futuro = (float)(mysqli_stmt_get_result($stmt_futuro)->fetch_assoc()['total_estimado'] ?? 0.00);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fluxo de Caixa - BarberManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

    <?php require_once 'layouts/nav.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <main class="col-12 col-md-9 ms-sm-auto col-lg-10 px-3 px-md-4 pt-3">
                
                <div class="d-flex justify-content-between align-items-start pt-3 pb-2 mb-3 border-bottom flex-wrap gap-2">
                    <div>
                        <h1 class="h2 mb-1 fw-bold text-body">Finanças e Caixa</h1>
                        <p class="text-muted small mb-0">Controle de receitas, despesas e pagamentos</p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <form class="d-flex gap-2 align-items-end flex-wrap" method="GET">
                            <div class="d-flex flex-column">
                                <label class="small text-muted mb-0">Início</label>
                                <input type="date" name="data_inicio" class="form-control form-control-sm" value="<?php echo $data_inicio; ?>">
                            </div>
                            <div class="d-flex flex-column">
                                <label class="small text-muted mb-0">Fim</label>
                                <input type="date" name="data_fim" class="form-control form-control-sm" value="<?php echo $data_fim; ?>">
                            </div>
                            <button type="submit" class="btn btn-dark btn-sm"><i class="bi bi-filter"></i> Filtrar</button>
                        </form>
                        <div class="d-flex gap-2 align-items-end">
                            <button class="btn btn-success btn-sm d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalMovimentacao">
                                <i class="bi bi-plus-circle-fill"></i> Novo Lançamento
                            </button>
                            <button onclick="window.print()" class="btn btn-outline-dark btn-sm d-flex align-items-center gap-2 shadow-sm">
                                <i class="bi bi-printer"></i> Relatório
                            </button>
                        </div>
                    </div>
                </div>

                <div class="row g-2 g-md-3 mb-4">
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="card border-0 shadow-sm p-3 bg-success text-white h-100">
                            <span class="text-white-50 small fw-semibold">Receitas (Período)</span>
                            <h4 class="fw-bold mb-0 mt-1">R$ <?php echo number_format($total_receitas, 2, ',', '.'); ?></h4>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="card border-0 shadow-sm p-3 bg-danger text-white h-100">
                            <span class="text-white-50 small fw-semibold">Despesas (Período)</span>
                            <h4 class="fw-bold mb-0 mt-1">R$ <?php echo number_format($total_despesas, 2, ',', '.'); ?></h4>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="card border-0 shadow-sm p-3 <?php echo $saldo_periodo >= 0 ? 'bg-primary' : 'bg-dark'; ?> text-white h-100">
                            <span class="text-white-50 small fw-semibold">Balanço (Período)</span>
                            <h4 class="fw-bold mb-0 mt-1">R$ <?php echo number_format($saldo_periodo, 2, ',', '.'); ?></h4>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="card border-0 shadow-sm p-3 bg-warning text-dark h-100">
                            <span class="text-dark-50 small fw-semibold">Caixa Futuro (7 dias)</span>
                            <h4 class="fw-bold mb-0 mt-1">R$ <?php echo number_format($caixa_futuro, 2, ',', '.'); ?></h4>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-light-subtle">
                    <div class="card-header bg-transparent py-2 py-md-3">
                        <h5 class="mb-0 fw-bold text-body"><i class="bi bi-list-check me-2 text-primary"></i> Histórico de Lançamentos</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-2 ps-md-3 small">Data</th>
                                        <th class="small d-none d-md-table-cell">Descrição</th>
                                        <th class="small">Tipo</th>
                                        <th class="small d-none d-xl-table-cell">Pagamento</th>
                                        <th class="text-end pe-2 pe-md-3 small">Valor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($mov = mysqli_fetch_assoc($resultado_fluxo)): ?>
                                        <tr>
                                            <td class="ps-2 ps-md-3 text-secondary small">
                                                <?php echo date('d/m/Y', strtotime($mov['data_movimentacao'])); ?>
                                            </td>
                                            <td class="d-none d-md-table-cell">
                                                <span class="fw-semibold text-body d-block small"><?php echo htmlspecialchars($mov['descricao']); ?></span>
                                                <span class="text-muted small"><?php echo htmlspecialchars($mov['categoria']); ?></span>
                                            </td>
                                            <td class="small">
                                                <?php if($mov['tipo'] == 'receita'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill small">Receita</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 rounded-pill small">Despesa</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small d-none d-xl-table-cell">
                                                <?php 
                                                if (!empty($mov['metodo_pagamento'])) {
                                                    switch ($mov['metodo_pagamento']) {
                                                        case 'dinheiro':
                                                            echo '<span class="badge bg-success text-white border-0 px-2 py-1 small"><i class="bi bi-cash me-1"></i>Dinheiro</span>';
                                                            break;
                                                        case 'pix':
                                                            echo '<span class="badge bg-info text-dark border-0 px-2 py-1 small"><i class="bi bi-qr-code me-1"></i>Pix</span>';
                                                            break;
                                                        case 'credito':
                                                            echo '<span class="badge bg-primary text-white border-0 px-2 py-1 small">Crédito</span>';
                                                            break;
                                                        case 'debito':
                                                            echo '<span class="badge bg-secondary text-white border-0 px-2 py-1 small">Débito</span>';
                                                            break;
                                                    }
                                                } else {
                                                    echo '<span class="text-muted small">—</span>';
                                                }
                                                ?>
                                            </td>
                                            <td class="text-end pe-2 pe-md-3 fw-bold small <?php echo $mov['tipo'] == 'receita' ? 'text-success' : 'text-danger'; ?>">
                                                <?php echo $mov['tipo'] == 'receita' ? '+ ' : '- '; ?>R$ <?php echo number_format($mov['valor'], 2, ',', '.'); ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>

                                    <?php if(mysqli_num_rows($resultado_fluxo) == 0): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4 small">
                                                <i class="bi bi-wallet2 fs-2 d-block mb-2 opacity-50"></i>
                                                Nenhuma movimentação registrada.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <div class="modal fade" id="modalMovimentacao" tabindex="-1" aria-labelledby="modalMovimentacaoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalMovimentacaoLabel">Nova Movimentação</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="config/salvar_movimentacao.php" method="POST">
                    <?php csrf_field(); ?>
                    <div class="modal-body">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Tipo de Lançamento</label>
                            <div class="d-flex gap-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tipo" id="tipo_receita" value="receita" checked>
                                    <label class="form-check-label text-success small" for="tipo_receita">Entrada</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tipo" id="tipo_despesa" value="despesa">
                                    <label class="form-check-label text-danger small" for="tipo_despesa">Saída</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="descricao" class="form-label fw-semibold small">Descrição</label>
                            <input type="text" class="form-control form-control-sm" id="descricao" name="descricao" placeholder="Ex: Luvas, Aluguel..." required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="valor" class="form-label fw-semibold small">Valor (R$)</label>
                                <input type="number" step="0.01" class="form-control form-control-sm" id="valor" name="valor" placeholder="0,00" required>
                            </div>
                            <div class="col-6">
                                <label for="categoria" class="form-label fw-semibold small">Categoria</label>
                                <input type="text" class="form-control form-control-sm" id="categoria" name="categoria" placeholder="Ex: Produtos..." required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="metodo_pagamento" class="form-label fw-semibold small">Método de Pagamento</label>
                            <select class="form-select form-select-sm" id="metodo_pagamento" name="metodo_pagamento">
                                <option value="" selected>Opcional</option>
                                <option value="dinheiro">Dinheiro</option>
                                <option value="pix">Pix</option>
                                <option value="credito">Crédito</option>
                                <option value="debito">Débito</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="data_movimentacao" class="form-label fw-semibold small">Data da Movimentação</label>
                            <input type="date" class="form-control form-control-sm" id="data_movimentacao" name="data_movimentacao" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold">Salvar Registro</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/theme.js"></script>
</body>
</html>