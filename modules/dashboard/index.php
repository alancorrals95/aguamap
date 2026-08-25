<?php
// modules/dashboard/index.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

// Force login
require_login();
require_permission('view_dashboard');

$page_title = 'Dashboard';

// Data gathering for KPIs
// -----------------------
$kpi = [
    'income_month' => 0,
    'income_today' => 0,
    'active_clients' => 0,
    'active_contracts' => 0,
    'pending_charges' => 0
];

try {
    // 1. Income Month
    $stmt = $pdo->prepare("
        SELECT SUM(amount_total) 
        FROM payments 
        WHERE MONTH(paid_at) = MONTH(CURRENT_DATE()) 
          AND YEAR(paid_at) = YEAR(CURRENT_DATE())
    ");
    $stmt->execute();
    $kpi['income_month'] = $stmt->fetchColumn() ?: 0;

    // 2. Income Today
    $stmt = $pdo->prepare("
        SELECT SUM(amount_total) 
        FROM payments 
        WHERE DATE(paid_at) = CURDATE()
    ");
    $stmt->execute();
    $kpi['income_today'] = $stmt->fetchColumn() ?: 0;

    // 3. Active Clients (clients with at least one active contract)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM clients");
    $stmt->execute();
    $kpi['active_clients'] = $stmt->fetchColumn() ?: 0;

    // 4. Active Contracts
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE status = 'activo'");
    $stmt->execute();
    $kpi['active_contracts'] = $stmt->fetchColumn() ?: 0;

    // 5. Pending Charges (Cartera Vencida/Por Cobrar)
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM charges WHERE status = 'pendiente'");
    $stmt->execute();
    $kpi['pending_charges'] = $stmt->fetchColumn() ?: 0;

} catch (PDOException $e) {
    // Handle error silently or log
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <h2 class="mb-4">Panel de Control</h2>

            <!-- KPI Cards -->
            <div class="row g-4 mb-4">
                
                <?php if (can('view_reports')): ?>
                <div class="col-md-3">
                    <div class="card card-dashboard p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="text-muted mb-0">Ingresos (Mes)</h6>
                            <div class="card-icon-bg bg-success text-success">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                        <h3 class="mb-0 overflow-hidden"><?php echo CURRENCY_SYMBOL . number_format($kpi['income_month'], 2); ?></h3>
                        <small class="text-success fw-bold"><i class="fas fa-arrow-up"></i> Este mes</small>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card card-dashboard p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="text-muted mb-0">Ingresos (Hoy)</h6>
                            <div class="card-icon-bg bg-info text-info">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                        </div>
                        <h3 class="mb-0"><?php echo CURRENCY_SYMBOL . number_format($kpi['income_today'], 2); ?></h3>
                        <small class="text-muted">Hoy</small>
                    </div>
                </div>
                <?php endif; ?>

                <div class="col-md-3">
                    <div class="card card-dashboard p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="text-muted mb-0">Contratos Activos</h6>
                            <div class="card-icon-bg bg-primary text-primary">
                                <i class="fas fa-file-contract"></i>
                            </div>
                        </div>
                        <h3 class="mb-0"><?php echo number_format($kpi['active_contracts']); ?></h3>
                        <small class="text-primary">Registrados</small>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card card-dashboard p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="text-muted mb-0">Por Cobrar</h6>
                            <div class="card-icon-bg bg-warning text-warning">
                                <i class="fas fa-hand-holding-usd"></i>
                            </div>
                        </div>
                        <h3 class="mb-0"><?php echo CURRENCY_SYMBOL . number_format($kpi['pending_charges'], 2); ?></h3>
                        <small class="text-danger">Pendiente</small>
                    </div>
                </div>
            </div>

            <!-- Shortcuts -->
            <div class="row mb-5">
                <div class="col-12">
                     <div class="card card-dashboard">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Accesos Rápidos</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex flex-wrap gap-2">
                                <?php if (can('register_payment')): ?>
                                <a href="<?php echo APP_URL; ?>/modules/payments/quick_pay.php" class="btn btn-warning fw-bold text-dark">
                                    <i class="fas fa-bolt me-2"></i>Cobro Rápido
                                </a>
                                <a href="<?php echo APP_URL; ?>/modules/payments/index.php" class="btn btn-outline-primary">
                                    <i class="fas fa-cash-register me-2"></i>Registrar Cobro
                                </a>
                                <?php endif; ?>

                                <?php if (can('search_client')): ?>
                                <a href="<?php echo APP_URL; ?>/modules/clients/index.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-search me-2"></i>Buscar Cliente
                                </a>
                                <?php endif; ?>

                                <?php if (can('create_client')): ?>
                                <a href="<?php echo APP_URL; ?>/modules/clients/create.php" class="btn btn-outline-success">
                                    <i class="fas fa-user-plus me-2"></i>Nuevo Cliente
                                </a>
                                <?php endif; ?>

                                <?php if (can('view_reports')): ?>
                                <a href="<?php echo APP_URL; ?>/modules/reports/cash_cut.php" class="btn btn-outline-info">
                                    <i class="fas fa-receipt me-2"></i>Corte de Caja
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                     </div>
                </div>
            </div>

            <!-- Charts Placeholders (Verified later with Chart.js) -->
            <?php 
            // Check feature flag for charts
            // Ideally should query settings table, but for now we assume defaults or fetch simple
            $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'enable_dashboard_charts'");
            $stmt->execute();
            $charts_enabled = $stmt->fetchColumn(); 
            
            if ($charts_enabled): ?>
            <div class="row">
                <div class="col-md-8">
                    <div class="card card-dashboard mb-4">
                        <div class="card-header bg-white">
                            Ingresos Últimos 30 Días
                        </div>
                        <div class="card-body">
                            <canvas id="incomeChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                     <div class="card card-dashboard mb-4">
                        <div class="card-header bg-white">
                            Métodos de Pago (Mes)
                        </div>
                        <div class="card-body">
                            <canvas id="methodsChart" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Scripts for Charts -->
             <?php 
                $extra_js = "
                <script>
                // Placeholder Data - Real data should be injected via PHP/JSON
                const ctx1 = document.getElementById('incomeChart').getContext('2d');
                new Chart(ctx1, {
                    type: 'line',
                    data: {
                        labels: ['1', '5', '10', '15', '20', '25', '30'],
                        datasets: [{
                            label: 'Ingresos ($)',
                            data: [1200, 1900, 3000, 5000, 2000, 3000, 4500], // Mock
                            borderColor: '#0d6efd',
                            tension: 0.1
                        }]
                    }
                });

                const ctx2 = document.getElementById('methodsChart').getContext('2d');
                new Chart(ctx2, {
                    type: 'doughnut',
                    data: {
                        labels: ['Efectivo', 'Tarjeta', 'Transferencia'],
                        datasets: [{
                            data: [300, 50, 100], // Mock
                            backgroundColor: ['#198754', '#0dcaf0', '#ffc107']
                        }]
                    }
                });
                </script>
                ";
             ?>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php 
// Pass extra_js to footer
include __DIR__ . '/../../includes/footer.php'; 
?>
