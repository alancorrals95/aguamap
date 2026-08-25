<?php
// modules/clients/index.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('search_client');

$page_title = 'Padrón de Clientes';

// Search Logic
$search = $_GET['q'] ?? '';
$where = "1=1";
$params = [];

if ($search) {
    if (is_numeric($search)) {
         // Could be phone or contract number (need join)
         $where .= " AND (c.phone LIKE ? OR con.contract_number LIKE ?)";
         $params[] = "%$search%";
         $params[] = "%$search%";
    } else {
        $where .= " AND (c.name LIKE ? OR c.rfc LIKE ? OR c.curp LIKE ? OR c.street LIKE ? OR c.neighborhood LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
}

// Sorting Logic
$sort_by = $_GET['sort'] ?? 'name';
$order = $_GET['order'] ?? 'asc';
$allowed_sorts = ['id', 'name', 'phone', 'rfc', 'main_contract', 'overdue_count'];
if (!in_array($sort_by, $allowed_sorts)) $sort_by = 'name';
$order = strtolower($order) === 'asc' ? 'ASC' : 'DESC';

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Query with Join to get contract count or details
// Group by client to avoid duplicates if joining contracts
$sql = "
    SELECT c.*, 
           COUNT(con.id) as contract_count,
           (SELECT contract_number FROM contracts WHERE client_id = c.id LIMIT 1) as main_contract,
           (SELECT COUNT(*) FROM charges ch 
            JOIN contracts co ON ch.contract_id = co.id 
            WHERE co.client_id = c.id 
            AND ch.status = 'pendiente' 
            AND ch.due_date < CURDATE()) as overdue_count
    FROM clients c
    LEFT JOIN contracts con ON c.id = con.client_id
    WHERE $where
    GROUP BY c.id
    ORDER BY $sort_by $order
    LIMIT $limit OFFSET $offset
";

// Helper for sorting links
function sort_link($column, $label, $current_sort, $current_order) {
    // Toggle order
    $new_order = ($current_sort === $column && $current_order === 'asc') ? 'desc' : 'asc';
    
    // Icon
    $icon = '';
    if ($current_sort === $column) {
        $icon = $current_order === 'asc' ? ' <i class="fas fa-sort-up"></i>' : ' <i class="fas fa-sort-down"></i>';
    } else {
        $icon = ' <i class="fas fa-sort text-muted small"></i>';
    }
    
    // Keep search and page params
    $q = urlencode($_GET['q'] ?? '');
    
    return "<a href='?sort=$column&order=$new_order&q=$q' class='text-decoration-none text-dark fw-bold'>$label $icon</a>";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$clients = $stmt->fetchAll();

// Total for pagination
// Need separate query without limit/group or complex count
// Simplification: just count clients matching criteria
$count_sql = "
    SELECT COUNT(DISTINCT c.id) 
    FROM clients c
    LEFT JOIN contracts con ON c.id = con.client_id
    WHERE $where
";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_rows = $stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-users me-2"></i>Padrón de Clientes</h2>
                <div>
                     <?php if (can('import_csv')): ?>
                        <a href="import.php" class="btn btn-outline-success me-2"><i class="fas fa-file-csv me-2"></i>Importar</a>
                    <?php endif; ?>
                    <?php if (can('create_client')): ?>
                        <a href="create.php" class="btn btn-primary"><i class="fas fa-user-plus me-2"></i>Nuevo Cliente</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card card-dashboard mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-10">
                            <input type="text" name="q" class="form-control" placeholder="Buscar por nombre, contrato, teléfono, RFC o CURP..." value="<?php echo htmlspecialchars($search); ?>">
                            <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort_by); ?>">
                            <input type="hidden" name="order" value="<?php echo htmlspecialchars($order); ?>">
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-secondary">Buscar</button>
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
                                    <th><?php echo sort_link('id', 'ID', $sort_by, $order); ?></th>
                                    <th><?php echo sort_link('name', 'Nombre', $sort_by, $order); ?></th>
                                    <th><?php echo sort_link('phone', 'Teléfono', $sort_by, $order); ?></th>
                                    <th><?php echo sort_link('rfc', 'RFC / CURP', $sort_by, $order); ?></th>
                                    <th>Dirección</th>
                                    <th><?php echo sort_link('main_contract', 'Contrato Principal', $sort_by, $order); ?></th>
                                    <th><?php echo sort_link('overdue_count', 'Estado', $sort_by, $order); ?></th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($clients) > 0): ?>
                                    <?php foreach ($clients as $client): ?>
                                    <tr>
                                        <td><?php echo $client['id']; ?></td>
                                        <td>
                                            <a href="view.php?id=<?php echo $client['id']; ?>" class="fw-bold text-decoration-none">
                                                <?php echo htmlspecialchars($client['name']); ?>
                                            </a>
                                        </td>
                                        <td><?php echo htmlspecialchars($client['phone'] ?? ''); ?></td>
                                        <td>
                                            <small class="d-block"><?php echo htmlspecialchars($client['rfc'] ?? ''); ?></small>
                                            <small class="text-muted"><?php echo htmlspecialchars($client['curp'] ?? ''); ?></small>
                                            <?php if (!empty($client['notes'])): ?>
                                                <div class="mt-1" data-bs-toggle="tooltip" title="<?php echo htmlspecialchars($client['notes']); ?>">
                                                    <span class="badge bg-warning text-dark"><i class="fas fa-sticky-note me-1"></i>Nota</span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php 
                                                    echo htmlspecialchars(($client['street'] ?? '') . ' ' . ($client['number'] ?? '') . ', ' . ($client['neighborhood'] ?? '')); 
                                                ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if (!empty($client['main_contract'])): ?>
                                                <span class="badge bg-primary"><?php echo htmlspecialchars($client['main_contract']); ?></span>
                                                <?php if ($client['contract_count'] > 1): ?>
                                                    <small class="text-muted ms-1">(+<?php echo $client['contract_count'] - 1; ?>)</small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted small">Sin Contrato</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($client['overdue_count'] > 0): ?>
                                                <span class="badge bg-danger">Atrasado</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Al Corriente</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="view.php?id=<?php echo $client['id']; ?>" class="btn btn-sm btn-outline-info" title="Ver Detalles"><i class="fas fa-eye"></i></a>
                                            <?php if (can('edit_client')): ?>
                                                <a href="edit.php?id=<?php echo $client['id']; ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="fas fa-edit"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4">No se encontraron clientes.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?q=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>&sort=<?php echo $sort_by; ?>&order=<?php echo $order; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
      return new bootstrap.Tooltip(tooltipTriggerEl)
    })
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
