<?php
require_once 'config/conexao.php';
require_once 'config/helpers.php';
require_once 'config/security.php';
verificarLogado();

$tipoUsuario = $_SESSION['usuario_tipo'];
$id_barbearia = isset($_SESSION['barbearia_id']) ? (int)$_SESSION['barbearia_id'] : 1;

// SEGURANÇA: Se não for admin, bloqueia acesso
if ($tipoUsuario !== 'admin') {
    header("Location: index.php");
    exit;
}

// Buscar filtros
$filtro_busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';
$filtro_ordenar = isset($_GET['ordenar']) ? $_GET['ordenar'] : 'mais_recente';

// Construir query dinamicamente com prepared statements
$sql = "SELECT u.id, u.nome, u.email, u.telefone, u.data_cadastro, 
        COUNT(a.id) as total_agendamentos,
        SUM(CASE WHEN a.status = 'concluido' THEN 1 ELSE 0 END) as agendamentos_concluidos,
        SUM(s.preco) as valor_total
        FROM usuarios u
        LEFT JOIN agendamentos a ON u.id = a.cliente_id AND a.barbearia_id = ?
        LEFT JOIN servicos s ON a.servico_id = s.id
        WHERE u.barbearia_id = ? AND u.tipo = 'cliente' AND u.ativo = 1";

$params = [$id_barbearia, $id_barbearia];
$tipos = "ii";

// Adicionar filtro de busca
if (!empty($filtro_busca)) {
    $sql .= " AND (u.nome LIKE ? OR u.email LIKE ? OR u.telefone LIKE ?)";
    $busca = "%{$filtro_busca}%";
    $params = array_merge($params, [$busca, $busca, $busca]);
    $tipos .= "sss";
}

// Agrupar por cliente
$sql .= " GROUP BY u.id";

// Ordenação
switch ($filtro_ordenar) {
    case 'mais_gastos':
        $sql .= " ORDER BY valor_total DESC NULLS LAST";
        break;
    case 'mais_frequentes':
        $sql .= " ORDER BY total_agendamentos DESC";
        break;
    case 'alfabetico':
        $sql .= " ORDER BY u.nome ASC";
        break;
    default:
        $sql .= " ORDER BY u.data_cadastro DESC";
}

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $tipos, ...$params);
}

mysqli_stmt_execute($stmt);
$resultado_clientes = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Clientes - BarberManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php require_once 'layouts/nav.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-4">
        <div class="pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2 mb-0 fw-bold text-body">Gestão de Clientes</h1>
            <p class="text-muted small mb-0">Histórico de clientes, agendamentos e gastos</p>
        </div>

        <!-- Filtros -->
        <div class="card p-3 shadow-sm mb-4">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold">Buscar Cliente</label>
                    <input type="text" name="busca" class="form-control form-control-sm" 
                           placeholder="Nome, email ou telefone..." 
                           value="<?php echo htmlspecialchars($filtro_busca); ?>">
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <label class="form-label small fw-semibold">Ordenar por</label>
                    <select name="ordenar" class="form-select form-select-sm">
                        <option value="mais_recente" <?php echo $filtro_ordenar === 'mais_recente' ? 'selected' : ''; ?>>Mais Recentes</option>
                        <option value="mais_frequentes" <?php echo $filtro_ordenar === 'mais_frequentes' ? 'selected' : ''; ?>>Mais Frequentes</option>
                        <option value="mais_gastos" <?php echo $filtro_ordenar === 'mais_gastos' ? 'selected' : ''; ?>>Maior Consumo</option>
                        <option value="alfabetico" <?php echo $filtro_ordenar === 'alfabetico' ? 'selected' : ''; ?>>Alfabético</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-3 pt-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-search me-1"></i>Filtrar</button>
                </div>
            </form>
        </div>

        <!-- Tabela de Clientes -->
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small ps-3">Nome do Cliente</th>
                            <th class="small text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($cliente = mysqli_fetch_assoc($resultado_clientes)): ?>
                            <tr>
                                <td class="small ps-3">
                                    <strong><?php echo safe($cliente['nome']); ?></strong>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-2">
                                        <a href="agenda.php?cliente_id=<?php echo $cliente['id']; ?>" class="btn btn-sm btn-primary py-1 px-3">
                                            <i class="bi bi-calendar-plus"></i> Novo Agendamento
                                        </a>
                                        <a href="cliente_detalhes.php?id=<?php echo $cliente['id']; ?>" class="btn btn-sm btn-outline-secondary py-1">
                                            <i class="bi bi-eye"></i> Histórico
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if (mysqli_num_rows($resultado_clientes) == 0): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3 small">
                                    <i class="bi bi-inbox me-2"></i>Nenhum cliente encontrado.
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
