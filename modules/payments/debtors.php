<?php
// modules/payments/debtors.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('view_reports');

$page_title = 'Cuentas Vencidas';

// Filters & Sorting
$search = $_GET['q'] ?? '';
$sort_by = $_GET['sort'] ?? 'total_debt';
$order = $_GET['order'] ?? 'desc';

// Prevent SQL Injection in sort
$allowed_sorts = ['name', 'contract_number', 'neighborhood', 'pending_bills', 'oldest_debt', 'total_debt'];
if (!in_array($sort_by, $allowed_sorts)) $sort_by = 'total_debt';
$order = strtolower($order) === 'asc' ? 'ASC' : 'DESC';

// Build Query
$where = "ch.status = 'pendiente' AND ch.due_date < CURDATE()";
$params = [];

if ($search) {
    $where .= " AND (c.name LIKE ? OR con.contract_number LIKE ? OR c.street LIKE ? OR con.neighborhood LIKE ?)";
    $term = "%$search%";
    $params = [$term, $term, $term, $term];
}

$sql = "
    SELECT c.id as client_id, c.name, c.phone, c.email,
           con.id as contract_id, con.contract_number, 
           con.street, con.neighborhood, con.municipality,
           COUNT(ch.id) as pending_bills,
           SUM(ch.amount) as total_debt,
           MIN(ch.due_date) as oldest_debt
    FROM clients c
    JOIN contracts con ON c.id = con.client_id
    JOIN charges ch ON con.id = ch.contract_id
    WHERE $where
    GROUP BY c.id, con.id
    ORDER BY $sort_by $order
    LIMIT 200
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$debtors = $stmt->fetchAll();

// Helper for sorting links
function sort_link($column, $label, $current_sort, $current_order) {
    $new_order = ($current_sort === $column && $current_order === 'desc') ? 'asc' : 'desc';
    $icon = '';
    if ($current_sort === $column) {
        $icon = $current_order === 'desc' ? ' <i class="fas fa-sort-down"></i>' : ' <i class="fas fa-sort-up"></i>';
    } else {
        $icon = ' <i class="fas fa-sort text-muted small"></i>';
    }
    // Keep search param
    $q = $_GET['q'] ?? '';
    return "<a href='?sort=$column&order=$new_order&q=$q' class='text-decoration-none text-dark fw-bold'>$label $icon</a>";
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            
            <!-- Header & Actions -->
            <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                <h2 class="mb-0 text-danger"><i class="fas fa-exclamation-circle me-2"></i>Cuentas Vencidas</h2>
                <button onclick="window.print()" class="btn btn-primary shadow-sm"><i class="fas fa-file-pdf me-2"></i>Imprimir Reporte (PDF)</button>
            </div>

            <!-- Search Filter -->
            <div class="card card-dashboard mb-4 no-print">
                <div class="card-body">
                    <form method="GET" class="row g-2">
                         <div class="col-md-10">
                            <input type="text" name="q" class="form-control" placeholder="Buscar por cliente, contrato o dirección..." value="<?php echo htmlspecialchars($search); ?>">
                            <!-- Keep sort params hidden -->
                            <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort_by); ?>">
                            <input type="hidden" name="order" value="<?php echo htmlspecialchars($order); ?>">
                         </div>
                         <div class="col-md-2">
                             <button type="submit" class="btn btn-secondary w-100">Filtrar</button>
                         </div>
                    </form>
                </div>
            </div>
            
            <!-- Print Header -->
            <div class="d-none d-print-block text-center mb-4">
                 <h3><?php echo APP_NAME; ?></h3>
                 <h4>Reporte de Cartera Vencida</h4>
                 <p>Fecha de Emisión: <?php echo date('d/m/Y H:i'); ?></p>
            </div>

            <div class="card card-dashboard border-danger">
                <div class="card-body p-0">
                    <!-- Expanded Table -->
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0 text-nowrap" id="debtorsTable">
                            <thead class="bg-danger text-white">
                                <tr>
                                    <th><?php echo sort_link('contract_number', 'Contrato', $sort_by, $order); ?></th>
                                    <th><?php echo sort_link('name', 'Cliente', $sort_by, $order); ?></th>
                                    <th>Datos de Contacto</th>
                                    <th><?php echo sort_link('neighborhood', 'Dirección del Servicio', $sort_by, $order); ?></th>
                                    <th class="text-center"><?php echo sort_link('pending_bills', 'Recibos', $sort_by, $order); ?></th>
                                    <th><?php echo sort_link('oldest_debt', 'Vencido Desde', $sort_by, $order); ?></th>
                                    <th class="text-end"><?php echo sort_link('total_debt', 'Deuda Total', $sort_by, $order); ?></th>
                                    <th class="no-print">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($debtors) > 0): ?>
                                    <?php foreach ($debtors as $row): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($row['contract_number']); ?></span>
                                        </td>
                                        <td class="fw-bold text-wrap" style="max-width: 200px;">
                                            <?php echo htmlspecialchars($row['name']); ?>
                                        </td>
                                        <td>
                                            <?php if($row['phone']): ?>
                                                <div class="small"><i class="fas fa-phone me-1 text-muted"></i><?php echo htmlspecialchars($row['phone']); ?></div>
                                            <?php endif; ?>
                                            <?php if($row['email']): ?>
                                                <div class="small text-truncate" style="max-width: 150px;"><i class="fas fa-envelope me-1 text-muted"></i><?php echo htmlspecialchars($row['email']); ?></div>
                                            <?php endif; ?>
                                            <?php if(!$row['phone'] && !$row['email']) echo '<span class="text-muted small">--</span>'; ?>
                                        </td>
                                        <td class="text-wrap" style="max-width: 250px;">
                                            <small class="d-block text-muted">
                                            <?php echo htmlspecialchars($row['street']); ?>
                                            </small>
                                            <strong><?php echo htmlspecialchars($row['neighborhood']); ?></strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-warning text-dark"><?php echo $row['pending_bills']; ?></span>
                                        </td>
                                        <td class="text-danger fw-bold">
                                            <?php echo date('d/m/Y', strtotime($row['oldest_debt'])); ?>
                                            <small class="d-block text-muted fw-normal">
                                                (Hace <?php 
                                                    $days = (strtotime('now') - strtotime($row['oldest_debt'])) / (60*60*24);
                                                    echo floor($days); 
                                                ?> días)
                                            </small>
                                        </td>
                                        <td class="text-end fw-bold fs-5 text-danger">
                                            <?php echo CURRENCY_SYMBOL . number_format($row['total_debt'], 2); ?>
                                        </td>
                                        <td class="no-print">
                                            <a href="../payments/pay.php?contract_id=<?php echo $row['contract_id']; ?>" class="btn btn-sm btn-success shadow-sm" title="Cobrar"><i class="fas fa-dollar-sign"></i></a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-success">
                                            <i class="fas fa-check-circle fa-3x mb-3"></i><br>
                                            ¡Sin cuentas vencidas con los filtros actuales!
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Instructions for Operators (Visible only in Print) -->
             <div class="d-none d-print-block mt-4 pt-4 border-top">
                <div class="row">
                    <div class="col-6">
                        <p class="mb-5">__________________________<br>Firma del Gestor</p>
                    </div>
                    <div class="col-6 text-end">
                        <p class="mb-5">__________________________<br>Recibido</p>
                    </div>
                </div>
                <p class="text-center text-muted small">Este documento es confidencial y para uso exclusivo de gestión de cobranza.</p>
            </div>

        </div>
    </div>
</div>

<style>
/* Print Optimizations */
@media print {
    @page { size: landscape; margin: 10mm; }
    .no-print { display: none !important; }
    .d-print-block { display: block !important; }
    .wrapper { margin: 0; padding: 0; width: 100%; display: block; }
    #sidebar, #content > nav { display: none; }
    .main-content { margin: 0; padding: 0; }
    .card { border: none !important; box-shadow: none !important; }
    
    table { width: 100%; font-size: 10pt; border-collapse: collapse; }
    th, td { border: 1px solid #000 !important; padding: 5px !important; color: #000 !important; }
    th a { text-decoration: none !important; color: #000 !important; pointer-events: none; }
    .badge { border: 1px solid #000; color: #000 !important; font-weight: bold; padding: 2px 4px; }
    .bg-danger { background-color: #ddd !important; -webkit-print-color-adjust: exact; } /* Gray header for print */
    .text-success, .text-danger, .text-warning { color: #000 !important; } /* Force black text */
}

/* Horizontal Scroll Indicator */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
</style>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
