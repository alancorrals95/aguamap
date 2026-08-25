<?php
// modules/reports/cash_cut.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('view_reports');

$page_title = 'Corte de Caja';

$date = $_GET['date'] ?? date('Y-m-d');
$cash_register_id = $_GET['cash_register_id'] ?? '';

// --- Queries ---

// 1. Filter Logic
$where = "DATE(p.paid_at) = ?";
$params = [$date];

if ($cash_register_id) {
    $where .= " AND p.cash_register_id = ?";
    $params[] = $cash_register_id;
}

// 2. Summary Stats
// Total Income
$sql_total = "SELECT SUM(amount_total) FROM payments p WHERE $where";
$stmt = $pdo->prepare($sql_total);
$stmt->execute($params);
$total_income = $stmt->fetchColumn() ?: 0;

// By Method
$sql_method = "SELECT method, SUM(amount_total) as total, COUNT(*) as count FROM payments p WHERE $where GROUP BY method";
$stmt = $pdo->prepare($sql_method);
$stmt->execute($params);
$by_method = $stmt->fetchAll();

// By Cashier
$sql_cashier = "SELECT u.full_name, SUM(p.amount_total) as total, COUNT(*) as count 
                FROM payments p 
                JOIN users u ON p.user_id = u.id 
                WHERE $where 
                GROUP BY u.id";
$stmt = $pdo->prepare($sql_cashier);
$stmt->execute($params);
$by_cashier = $stmt->fetchAll();

// 3. Detailed Payment List (Who Paid)
$sql_details = "
    SELECT p.*, cr.name as cash_register_name, u.full_name as cashier_name,
           (SELECT c.name FROM charges ch 
            JOIN contracts con ON ch.contract_id = con.id 
            JOIN clients c ON con.client_id = c.id 
            WHERE ch.payment_id = p.id LIMIT 1) as client_name,
           (SELECT con.contract_number FROM charges ch 
            JOIN contracts con ON ch.contract_id = con.id 
            WHERE ch.payment_id = p.id LIMIT 1) as contract_number
    FROM payments p
    LEFT JOIN cash_registers cr ON p.cash_register_id = cr.id
    LEFT JOIN users u ON p.user_id = u.id
    WHERE $where
    ORDER BY p.paid_at ASC
";
$stmt = $pdo->prepare($sql_details);
$stmt->execute($params);
$detailed_payments = $stmt->fetchAll();


// 4. Detailed Debtor List (Who Didn't Pay / Overdue)
// Note: "Did not pay *today*" is hard to define without scheduled payments. 
// We show current overdue accounts as general info.
// Limit to 50 to avoid massive prints.
$sql_debtors = "
    SELECT c.name, con.contract_number, con.neighborhood,
           SUM(ch.amount) as total_debt,
           MIN(ch.due_date) as oldest_debt,
           COUNT(ch.id) as pending_bills
    FROM clients c
    JOIN contracts con ON c.id = con.client_id
    JOIN charges ch ON con.id = ch.contract_id
    WHERE ch.status = 'pendiente' AND ch.due_date < ?
    GROUP BY c.id, con.id
    ORDER BY total_debt DESC
    LIMIT 100
";
$stmt_debtors = $pdo->prepare($sql_debtors);
$stmt_debtors->execute([$date]); // Due before current report date
$debtors = $stmt_debtors->fetchAll();


// Fetch Registers for Dropdown
$cajas = $pdo->query("SELECT * FROM cash_registers")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            
            <!-- Filter Form (Hidden on Print) -->
            <div class="card card-dashboard mb-4 no-print">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Fecha del Corte</label>
                            <input type="date" name="date" class="form-control" value="<?php echo $date; ?>">
                        </div>
                        <div class="col-md-4">
                             <label class="form-label">Caja</label>
                             <select name="cash_register_id" class="form-select">
                                 <option value="">Todas</option>
                                 <?php foreach ($cajas as $caja): ?>
                                    <option value="<?php echo $caja['id']; ?>" <?php echo $caja['id'] == $cash_register_id ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($caja['name']); ?>
                                    </option>
                                 <?php endforeach; ?>
                             </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary w-100">Generar Corte</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Print Header -->
            <div class="print-header text-center mb-4 d-none d-print-block">
                <h3><?php echo APP_NAME; ?></h3>
                <h4>Corte de Caja Detallado</h4>
                <p>Fecha: <?php echo date('d/m/Y', strtotime($date)); ?> | Generado por: <?php echo current_user()['full_name']; ?></p>
            </div>

            <!-- Summary Cards -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card card-dashboard bg-light border-primary">
                        <div class="card-body text-center">
                            <h5 class="card-title text-primary">Ingresos Totales (Cobrados)</h5>
                            <h2 class="fw-bold"><?php echo CURRENCY_SYMBOL . number_format($total_income, 2); ?></h2>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-4">
                     <div class="card h-100">
                        <div class="card-header fw-bold">Por Método</div>
                        <div class="card-body p-0">
                            <table class="table table-striped mb-0">
                                <thead><tr><th>Método</th><th class="text-end">Monto</th></tr></thead>
                                <tbody>
                                    <?php foreach ($by_method as $m): ?>
                                    <tr>
                                        <td><?php echo $m['method']; ?> (<?php echo $m['count']; ?>)</td>
                                        <td class="text-end fw-bold"><?php echo CURRENCY_SYMBOL . number_format($m['total'], 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                     </div>
                </div>
                <div class="col-md-6 mb-4">
                     <div class="card h-100">
                        <div class="card-header fw-bold">Por Cajero</div>
                        <div class="card-body p-0">
                            <table class="table table-striped mb-0">
                                <thead><tr><th>Cajero</th><th class="text-end">Monto</th></tr></thead>
                                <tbody>
                                    <?php foreach ($by_cashier as $c): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($c['full_name']); ?></td>
                                        <td class="text-end fw-bold"><?php echo CURRENCY_SYMBOL . number_format($c['total'], 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                     </div>
                </div>
            </div>

            <!-- Detailed Payments Section -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white fw-bold">
                    <i class="fas fa-check-circle me-2"></i>Detalle de Pagos Recibidos
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover mb-0" style="font-size: 0.9rem;">
                            <thead class="table-light">
                                <tr>
                                    <th>Hora</th>
                                    <th>Folio</th>
                                    <th>Cliente</th>
                                    <th>Contrato</th>
                                    <th>Método</th>
                                    <th class="text-end">Monto</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($detailed_payments)): ?>
                                    <?php foreach ($detailed_payments as $pay): ?>
                                    <tr>
                                        <td><?php echo date('H:i', strtotime($pay['paid_at'])); ?></td>
                                        <td><?php echo $pay['receipt_folio']; ?></td>
                                        <td><?php echo htmlspecialchars(substr($pay['client_name'] ?? '—', 0, 30)); ?></td>
                                        <td><?php echo htmlspecialchars($pay['contract_number'] ?? '—'); ?></td>
                                        <td><?php echo $pay['method']; ?></td>
                                        <td class="text-end text-success fw-bold"><?php echo CURRENCY_SYMBOL . number_format($pay['amount_total'], 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center p-3">No hubo pagos este día.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Unpaid / Debtors Section -->
            <div class="card mb-4 page-break-before">
                <div class="card-header bg-danger text-white fw-bold">
                    <i class="fas fa-exclamation-circle me-2"></i>Reporte de Morosidad (Cuentas Vencidas al <?php echo $date; ?>)
                    <span class="float-end badge bg-white text-danger">Top 100</span>
                </div>
                <div class="card-body p-0">
                     <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover mb-0" style="font-size: 0.85rem;">
                            <thead class="table-light">
                                <tr>
                                    <th>Cliente</th>
                                    <th>Contrato</th>
                                    <th>Colonia</th>
                                    <th>Vencido Desde</th>
                                    <th class="text-end">Deuda Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($debtors)): ?>
                                    <?php foreach ($debtors as $debtor): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars(substr($debtor['name'] ?? '—', 0, 30)); ?></td>
                                        <td><?php echo htmlspecialchars($debtor['contract_number'] ?? '—'); ?></td>
                                        <td><?php echo htmlspecialchars($debtor['neighborhood'] ?? '—'); ?></td>
                                        <td class="text-danger"><?php echo $debtor['oldest_debt']; ?></td>
                                        <td class="text-end fw-bold text-danger"><?php echo CURRENCY_SYMBOL . number_format($debtor['total_debt'], 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center p-3 text-success">¡No hay cuentas vencidas registradas!</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (count($debtors) >= 100): ?>
                        <div class="p-2 text-center text-muted fst-italic border-top">
                            Se muestran los 100 deudores principales. Para ver la lista completa, use el reporte de Cuentas Vencidas.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Print Button (Floating) -->
            <button onclick="window.print()" class="btn btn-primary btn-lg rounded-circle shadow-lg position-fixed start-30 bottom-0 mb-5 ms-5 no-print" style="z-index: 1000; width: 60px; height: 60px;">
                <i class="fas fa-print fa-lg"></i>
            </button>

        </div>
    </div>
</div>

<style>
@media print {
    .no-print { display: none !important; }
    .d-print-block { display: block !important; }
    .card { border: 1px solid #ddd; box-shadow: none !important; }
    .card-header { background-color: #f8f9fa !important; color: black !important; border-bottom: 2px solid #000; }
    .text-white { color: black !important; }
    .bg-success, .bg-danger, .bg-primary { background-color: transparent !important; }
    .main-content { margin: 0; padding: 0; width: 100%; }
    .wrapper { width: 100%; display: block; }
    #sidebar { display: none; }
    .page-break-before { page-break-before: always; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #000 !important; padding: 4px !important; }
}
</style>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
