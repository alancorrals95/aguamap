<?php
// includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
$module = basename(dirname($_SERVER['PHP_SELF']));
?>
<nav id="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-hand-holding-water me-2"></i>AguaMap</h3>
    </div>

    <ul class="list-unstyled components">
        <li class="<?php echo ($module == 'dashboard') ? 'active' : ''; ?>">
            <a href="<?php echo APP_URL; ?>/modules/dashboard/index.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </li>
        
        <?php if (can('search_client')): ?>
        <li class="<?php echo ($module == 'clients' || $module == 'contracts') ? 'active' : ''; ?>">
            <a href="#padronSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                <i class="fas fa-users"></i> Padrón
            </a>
            <ul class="collapse list-unstyled" id="padronSubmenu">
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/clients/index.php">Clientes</a>
                </li>
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/contracts/index.php">Contratos</a>
                </li>
                <?php if (can('import_csv')): ?>
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/clients/import.php">Importar/Exportar</a>
                </li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>

        <?php 
         // Cobranza logic: admin, cobranza, supervisor (can view statement)
         if (can('view_statement') || can('register_payment')): 
        ?>
        <li class="<?php echo ($module == 'payments') ? 'active' : ''; ?>">
            <a href="#cobranzaSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                <i class="fas fa-money-bill-wave"></i> Cobranza
            </a>
            <ul class="collapse list-unstyled" id="cobranzaSubmenu">
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/payments/quick_pay.php" class="fw-bold text-warning"><i class="fas fa-bolt me-1"></i>Cobro Rápido</a>
                </li>
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/payments/index.php">Caja / Cobro</a>
                </li>
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/payments/history.php">Historial de Pagos</a>
                </li>
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/payments/debtors.php" class="text-danger">Cuentas Vencidas</a>
                </li>
            </ul>
        </li>
        <?php endif; ?>

        <?php if (can('view_reports')): ?>
        <li class="<?php echo ($module == 'reports') ? 'active' : ''; ?>">
            <a href="#reportesSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                <i class="fas fa-chart-line"></i> Reportes
            </a>
            <ul class="collapse list-unstyled" id="reportesSubmenu">
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/reports/cash_cut.php">Corte de Caja</a>
                </li>
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/reports/income.php">Ingresos</a>
                </li>
            </ul>
        </li>
        <?php endif; ?>

        <?php if (can('manage_settings')): ?>
        <li class="<?php echo ($module == 'settings' || $module == 'users') ? 'active' : ''; ?>">
            <a href="#configSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                <i class="fas fa-cogs"></i> Admin
            </a>
            <ul class="collapse list-unstyled" id="configSubmenu">
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/users/index.php">Usuarios</a>
                </li>
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/settings/cash_registers.php">Cajas</a>
                </li>
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/settings/system_tools.php" class="text-danger">
                        <i class="fas fa-tools me-1"></i>Herramientas Sistema
                    </a>
                </li>
                <li>
                    <a href="<?php echo APP_URL; ?>/modules/settings/index.php">Configuración</a>
                </li>
            </ul>
        </li>
        <?php endif; ?>
    </ul>
</nav>
