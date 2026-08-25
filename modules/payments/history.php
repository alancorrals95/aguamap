<?php
// modules/payments/history.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('view_statement'); // Or separate 'view_payment_history'

$page_title = 'Historial de Pagos';

// Filters
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$cash_register_id = $_GET['cash_register_id'] ?? '';

// Build Query
$where = "DATE(p.paid_at) BETWEEN ? AND ?";
$params = [$start_date, $end_date];

// Multicaja Filter
if ($cash_register_id) {
    $where .= " AND p.cash_register_id = ?";
    $params[] = $cash_register_id;
} else if (has_role('cobranza')) {
    // Optional restriction: Cobranza only sees their own payments?
    // Request says: "Cobranza... Ver su historial".
    // So if role is cobranza, filter by user_id
    $where .= " AND p.user_id = ?";
    $params[] = $_SESSION['user_id'];
}

$sql = "
    SELECT p.*, cr.name as cash_register_name, u.username as cashier_name,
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
    ORDER BY p.paid_at DESC
    LIMIT :limit OFFSET :offset
";

// Pagination Logic
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k + 1, $v); // Bind existing params (1-indexed)
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$payments = $stmt->fetchAll();

// Count Total for Pagination
$sql_count = "SELECT COUNT(*) FROM payments p WHERE $where";
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute($params); // Re-use params array (without limit/offset)
$total_rows = $stmt_count->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// Fetch Registers for filter (Admin/Supervisor)
$cajas = [];
if (can('view_reports')) { // Admin/Supervisor
    $cajas = $pdo->query("SELECT * FROM cash_registers")->fetchAll();
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <h2 class="mb-4">Historial de Pagos</h2>
            
            <div class="card card-dashboard mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">Desde</label>
                            <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Hasta</label>
                            <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                        </div>
                        <?php if (can('view_reports')): ?>
                        <div class="col-md-3">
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
                        <?php endif; ?>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card card-dashboard">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Folio</th>
                                    <th>Cliente</th>
                                    <th>Contrato</th>
                                    <th>Fecha</th>
                                    <th>Monto</th>
                                    <th>Método</th>
                                    <th>Estado</th>
                                    <th>Caja</th>
                                    <th>Cajero</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($payments) > 0): ?>
                                    <?php foreach ($payments as $pay): ?>
                                    <tr class="<?php echo ($pay['status'] ?? 'completado') == 'cancelado' ? 'table-danger' : ''; ?>">
                                        <td><?php echo htmlspecialchars($pay['receipt_folio']); ?></td>
                                        <td>
                                            <span class="d-inline-block text-truncate" style="max-width: 150px;">
                                                <?php echo htmlspecialchars($pay['client_name'] ?? 'N/A'); ?>
                                            </span>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($pay['contract_number'] ?? 'N/A'); ?></span></td>
                                        <td><?php echo htmlspecialchars($pay['paid_at']); ?></td>
                                        <td class="fw-bold text-success"><?php echo CURRENCY_SYMBOL . number_format($pay['amount_total'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($pay['method']); ?></td>
                                        <td>
                                            <?php if (($pay['status'] ?? 'completado') == 'cancelado'): ?>
                                                <span class="badge bg-danger">Cancelado</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Completado</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($pay['cash_register_name']); ?></td>
                                        <td><?php echo htmlspecialchars($pay['cashier_name']); ?></td>
                                        <td>
                                            <a href="receipt.php?id=<?php echo $pay['id']; ?>" class="btn btn-sm btn-outline-info" target="_blank" title="Imprimir"><i class="fas fa-print"></i></a>
                                            <?php if (has_role('admin') && ($pay['status'] ?? 'completado') != 'cancelado'): ?>
                                                <a href="edit.php?id=<?php echo $pay['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar"><i class="fas fa-edit"></i></a>
                                                <a href="cancel.php?id=<?php echo $pay['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Seguro que desea ANULAR este pago? Se reactivará la deuda.')" title="Anular"><i class="fas fa-ban"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4">No se encontraron pagos en este periodo.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
