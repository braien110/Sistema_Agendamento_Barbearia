<?php
$tipoUsuarioNav = isset($_SESSION['usuario_tipo']) ? $_SESSION['usuario_tipo'] : 'funcionario';
$idBarbeariaNav = isset($_SESSION['barbearia_id']) ? (int)$_SESSION['barbearia_id'] : 0;
$paginaAtual = basename($_SERVER['PHP_SELF']);

// Buscar link de suporte para esta barbearia
$whatsappSuporte = "5518996689939"; // Número de suporte configurado
?>

<!-- NAVBAR SUPERIOR (Fixa no topo) -->
<nav class="navbar navbar-expand-md bg-body-secondary fixed-top border-bottom px-2 px-md-3 menu-superior">
    <div class="container-fluid p-0">
        <a class="navbar-brand fw-bold text-primary d-flex align-items-center gap-2 flex-shrink-0" href="index.php" style="font-size: 1.1rem;">
            <i class="bi bi-scissors"></i><span class="d-none d-sm-inline">BarberManager</span>
        </a>
        
        <!-- Botão Hambúrguer Mobile -->
        <button class="navbar-toggler border-0 p-1" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list fs-5"></i>
        </button>
    </div>
</nav>

<!-- MENU DE NAVEGAÇÃO -->
<div class="collapse navbar-collapse d-md-block bg-body-tertiary sidebar border-end" id="sidebarMenu">
    <div class="pt-2 pt-md-3 px-2 px-md-3 pb-3 content-nav-wrapper">
        <ul class="nav flex-column gap-1 list-unstyled m-0">
            
            <li class="nav-item">
                <a class="nav-link rounded d-flex align-items-center py-2 px-2 small <?php echo $paginaAtual === 'index.php' ? 'bg-primary text-white fw-bold shadow-sm' : 'text-body hover-bg'; ?>" href="index.php">
                    <i class="bi bi-speedometer2 me-2"></i> <span>Painel</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link rounded d-flex align-items-center py-2 px-2 small <?php echo $paginaAtual === 'agenda.php' ? 'bg-primary text-white fw-bold shadow-sm' : 'text-body hover-bg'; ?>" href="agenda.php">
                    <i class="bi bi-calendar3 me-2"></i> <span>Agenda</span>
                </a>
            </li>

            <?php if ($tipoUsuarioNav === 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link rounded d-flex align-items-center py-2 px-2 small <?php echo $paginaAtual === 'financeiro.php' ? 'bg-primary text-white fw-bold shadow-sm' : 'text-body hover-bg'; ?>" href="financeiro.php">
                        <i class="bi bi-cash-coin me-2"></i> <span>Finanças</span>
                    </a>
                </li>
            <?php endif; ?>

            <li class="nav-item">
                <a class="nav-link rounded d-flex align-items-center py-2 px-2 small <?php echo $paginaAtual === 'servicos.php' ? 'bg-primary text-white fw-bold shadow-sm' : 'text-body hover-bg'; ?>" href="servicos.php">
                    <i class="bi bi-tags me-2"></i> <span>Serviços</span>
                </a>
            </li>

            <?php if ($tipoUsuarioNav === 'impossivel'): ?>
                <li class="nav-item">
                    <a class="nav-link rounded d-flex align-items-center py-2 px-2 small <?php echo $paginaAtual === 'clientes.php' ? 'bg-primary text-white fw-bold shadow-sm' : 'text-body hover-bg'; ?>" href="clientes.php">
                        <i class="bi bi-person-heart me-2"></i> <span>Clientes</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($tipoUsuarioNav === 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link rounded d-flex align-items-center py-2 px-2 small <?php echo $paginaAtual === 'colaboradores.php' ? 'bg-primary text-white fw-bold shadow-sm' : 'text-body hover-bg'; ?>" href="colaboradores.php">
                        <i class="bi bi-people me-2"></i> <span>Equipe</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($tipoUsuarioNav === 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link rounded d-flex align-items-center py-2 px-2 small <?php echo $paginaAtual === 'desativos.php' ? 'bg-primary text-white fw-bold shadow-sm' : 'text-body hover-bg'; ?>" href="desativos.php">
                        <i class="bi bi-archive me-2"></i> <span>Desativados</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($tipoUsuarioNav === 'superadmin'): ?>
                <li class="nav-item">
                    <a class="nav-link rounded d-flex align-items-center py-2 px-2 small <?php echo $paginaAtual === 'superadmin.php' ? 'bg-dark text-white fw-bold shadow-sm' : 'text-danger hover-bg fw-bold'; ?>" href="superadmin.php">
                        <i class="bi bi-shield-lock me-2"></i> <span>Painel SaaS</span>
                    </a>
                </li>
            <?php endif; ?>

            <li class="nav-item">
                <a class="nav-link rounded d-flex align-items-center py-2 px-2 small <?php echo $paginaAtual === 'perfil.php' ? 'bg-primary text-white fw-bold shadow-sm' : 'text-body hover-bg'; ?>" href="perfil.php">
                    <i class="bi bi-person-circle me-2"></i> <span>Meu Perfil</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link rounded d-flex align-items-center py-2 px-2 small text-success hover-bg" href="https://wa.me/<?php echo $whatsappSuporte; ?>" target="_blank">
                    <i class="bi bi-whatsapp me-2"></i> <span>Suporte Técnico</span>
                </a>
            </li>

            <hr class="my-2 text-muted">

            <div class="d-grid gap-2 mt-2">
                <button id="themeToggle" class="btn btn-sm btn-outline-secondary w-100 py-2 d-flex align-items-center justify-content-center gap-2 small"></button>
                <a href="logout.php" class="btn btn-sm btn-danger w-100 py-2 d-flex align-items-center justify-content-center gap-2 small">
                    <i class="bi bi-box-arrow-right"></i> <span>Sair</span>
                </a>
            </div>
        </ul>
    </div>
</div>

<style>
    /* Estilos Gerais */
    .hover-bg:hover { background-color: var(--bs-secondary-hover-bg); }
    .menu-superior { height: 56px; z-index: 1030; }

    /* Ajuste global do espaçamento superior do conteúdo da página */
    body { padding-top: 56px; }

    /* --- COMPORTAMENTO DESKTOP --- */
    @media (min-width: 768px) {
        .sidebar {
            position: fixed;
            top: 56px;
            bottom: 0;
            left: 0;
            z-index: 100;
            width: 16.666667%; /* col-md-2 */
            overflow-x: hidden;
            overflow-y: auto;
            display: block !important;
        }
        main {
            margin-left: 0; /* O grid do bootstrap se encarrega do resto */
        }
    }

    /* --- COMPORTAMENTO MOBILE (Correção da suavidade e do Scroll) --- */
    @media (max-width: 767.98px) {
        .sidebar {
            width: 100%;
            position: fixed; /* Força acompanhar a tela mesmo com scroll */
            top: 56px;
            left: 0;
            z-index: 1020;
            border: none !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            max-height: calc(100vh - 56px);
            overflow-y: auto;
        }

        /* Força uma transição limpa, leve e sem trancos */
        .collapsing {
            position: fixed !important;
            top: 56px;
            left: 0;
            width: 100%;
            z-index: 1020;
            transition: height 0.35s cubic-bezier(0.4, 0, 0.2, 1) !important; /* Suavidade Premium */
        }

        main {
            margin-left: 0 !important;
        }
    }
</style>