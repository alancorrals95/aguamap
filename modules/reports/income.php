<?php
// modules/reports/income.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('view_reports');

$page_title = 'Reporte de Ingresos';

// Filter inputs
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // Default to first day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-t');     // Default to last day of current month

// 1. Fetch Total Income within range
$sql_total = "SELECT SUM(amount_total) FROM payments WHERE DATE(paid_at) BETWEEN ? AND ?";
$stmt = $pdo->prepare($sql_total);
$stmt->execute([$start_date, $end_date]);
$total_income = $stmt->fetchColumn() ?: 0;

// 2. Fetch Income by Method
$sql_methods = "SELECT method, SUM(amount_total) as total FROM payments WHERE DATE(paid_at) BETWEEN ? AND ? GROUP BY method";
$stmt = $pdo->prepare($sql_methods);
$stmt->execute([$start_date, $end_date]);
$income_by_method = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// 3. Fetch Daily Income for Chart
$sql_daily = "SELECT DATE(paid_at) as day, SUM(amount_total) as total FROM payments WHERE DATE(paid_at) BETWEEN ? AND ? GROUP BY DATE(paid_at) ORDER BY day ASC";
$stmt = $pdo->prepare($sql_daily);
$stmt->execute([$start_date, $end_date]);
$daily_income = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare Chart Data
$chart_labels = [];
$chart_data = [];
foreach ($daily_income as $row) {
    $chart_labels[] = date('d/m', strtotime($row['day']));
    $chart_data[] = $row['total'];
}

// 4. Detailed List (Optional limit or full list)
$sql_list = "SELECT p.*, u.username, cr.name as cash_register_name 
             FROM payments p 
             JOIN users u ON p.user_id = u.id 
             JOIN cash_registers cr ON p.cash_register_id = cr.id 
             WHERE DATE(p.paid_at) BETWEEN ? AND ? 
             ORDER BY p.paid_at DESC";
$stmt = $pdo->prepare($sql_list);
$stmt->execute([$start_date, $end_date]);
$payments = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<style>
@media print {
    #sidebar, #content > nav, .card-dashboard form, .btn, .no-print {
        display: none !important;
    }
    #content {
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .card-dashboard {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
    }
    .main-content {
        padding: 0 !important;
    }
}
</style>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0"><i class="fas fa-chart-line me-2"></i>Reporte de Ingresos</h2>
                <button onclick="window.print()" class="btn btn-outline-danger"><i class="fas fa-file-pdf me-2"></i>Imprimir / Guardar PDF</button>
            </div>
            
            <!-- Filters -->
            <div class="card card-dashboard mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Fecha Inicio</label>
                            <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fecha Fin</label>
                            <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-2"></i>Filtrar Reporte</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Totals Cards -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card card-dashboard h-100 bg-primary text-white">
                        <div class="card-body text-center">
                            <h5 class="card-title">Ingreso Total</h5>
                            <h2 class="display-6 fw-bold"><?php echo CURRENCY_SYMBOL . number_format($total_income, 2); ?></h2>
                            <p class="mb-0 small opacity-75"><?php echo count($payments); ?> transacciones</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="card card-dashboard h-100">
                        <div class="card-header bg-white fw-bold">Desglose por Método</div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($income_by_method as $method => $amount): ?>
                                <div class="col-sm-6 mb-3">
                                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                        <span><i class="fas fa-money-bill me-2 text-muted"></i><?php echo htmlspecialchars(ucfirst($method)); ?></span>
                                        <span class="fw-bold"><?php echo CURRENCY_SYMBOL . number_format($amount, 2); ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <?php if (empty($income_by_method)): ?>
                                    <div class="col-12 text-center text-muted">No hay datos en este periodo</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chart -->
            <div class="card card-dashboard mb-4">
                <div class="card-header bg-white fw-bold">Evolución de Ingresos (Diario)</div>
                <div class="card-body">
                    <canvas id="incomeChart" height="80"></canvas>
                </div>
            </div>

            <!-- Detailed Table -->
            <div class="card card-dashboard">
                <div class="card-header bg-white fw-bold">Detalle de Transacciones</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Folio</th>
                                    <th>Fecha</th>
                                    <th>Método</th>
                                    <th>Caja</th>
                                    <th>Usuario</th>
                                    <th class="text-end">Monto</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark border"><?php echo $p['receipt_folio']; ?></span></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($p['paid_at'])); ?></td>
                                    <td><?php echo ucfirst($p['method']); ?></td>
                                    <td><?php echo htmlspecialchars($p['cash_register_name'] ?? '—'); ?></td>
                                    <td><?php echo htmlspecialchars($p['username'] ?? '—'); ?></td>
                                    <td class="text-end fw-bold"><?php echo CURRENCY_SYMBOL . number_format($p['amount_total'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($payments)): ?>
                                    <tr><td colspan="6" class="text-center py-3">No hay pagos en este periodo.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('incomeChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($chart_labels); ?>,
        datasets: [{
            label: 'Ingresos ($)',
            data: <?php echo json_encode($chart_data); ?>,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13, 110, 253, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
