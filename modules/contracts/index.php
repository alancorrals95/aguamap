<?php
// modules/contracts/index.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('view_client'); // Using view_client as proxy for view_contracts permission if separate one doesn't exist

$page_title = 'Contratos';

// Search logic
$search = $_GET['q'] ?? '';
$where = '';
$params = [];

if ($search) {
    $where = "WHERE con.contract_number LIKE ? OR c.name LIKE ? OR c.rfc LIKE ? OR con.street LIKE ?";
    $term = "%$search%";
    $params = [$term, $term, $term, $term];
}

// Sorting Logic
$sort_by = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'desc';
$allowed_sorts = ['contract_number', 'client_name', 'service_type', 'street', 'status', 'created_at'];
// Map UI columns to SQL columns if needed, but aliases help
if (!in_array($sort_by, $allowed_sorts)) $sort_by = 'created_at';
$order = strtolower($order) === 'asc' ? 'ASC' : 'DESC';

// Handle sorting by joined column
$sql_sort = $sort_by;
if ($sort_by === 'client_name') $sql_sort = 'c.name';
else if ($sort_by === 'contract_number') $sql_sort = 'con.contract_number';
else if ($sort_by === 'service_type') $sql_sort = 'con.service_type';
else if ($sort_by === 'street') $sql_sort = 'con.street';
else if ($sort_by === 'status') $sql_sort = 'con.status';
else if ($sort_by === 'created_at') $sql_sort = 'con.created_at';


// Pagination logic
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Count total (unchanged)
$sql_count = "SELECT COUNT(*) FROM contracts con JOIN clients c ON con.client_id = c.id $where";
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute($params);
$total_records = $stmt_count->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Fetch contracts
$sql = "
    SELECT con.*, c.name as client_name 
    FROM contracts con 
    JOIN clients c ON con.client_id = c.id 
    $where 
    ORDER BY $sql_sort $order 
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$contracts = $stmt->fetchAll();

// Helper for sorting links
function sort_link($column, $label, $current_sort, $current_order) {
    $new_order = ($current_sort === $column && $current_order === 'asc') ? 'desc' : 'asc';
    $icon = '';
    if ($current_sort === $column) {
        $icon = $current_order === 'asc' ? ' <i class="fas fa-sort-up"></i>' : ' <i class="fas fa-sort-down"></i>';
    } else {
        $icon = ' <i class="fas fa-sort text-muted small"></i>';
    }
    $q = urlencode($_GET['q'] ?? '');
    return "<a href='?sort=$column&order=$new_order&q=$q' class='text-decoration-none text-dark fw-bold'>$label $icon</a>";
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Administración de Contratos</h2>
                <!-- Typically contracts are created FROM clients, but we could add a direct link optionally if needed -->
                <!-- <a href="create_select_client.php" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Nuevo Contrato</a> -->
            </div>

            <div class="card card-dashboard mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-2">
                        <div class="col-md-10">
                            <input type="text" name="q" class="form-control" placeholder="Buscar por número, cliente, RFC o calle..." value="<?php echo htmlspecialchars($search); ?>">
                            <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort_by); ?>">
                            <input type="hidden" name="order" value="<?php echo htmlspecialchars($order); ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Buscar</button>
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
                                    <th><?php echo sort_link('contract_number', 'Contrato', $sort_by, $order); ?></th>
                                    <th><?php echo sort_link('client_name', 'Cliente', $sort_by, $order); ?></th>
                                    <th><?php echo sort_link('service_type', 'Servicio', $sort_by, $order); ?></th>
                                    <th><?php echo sort_link('street', 'Dirección', $sort_by, $order); ?></th>
                                    <th><?php echo sort_link('status', 'Estado', $sort_by, $order); ?></th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($contracts) > 0): ?>
                                    <?php foreach ($contracts as $contract): ?>
                                    <tr>
                                        <td class="fw-bold text-primary">
                                            <a href="view.php?id=<?php echo $contract['id']; ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($contract['contract_number']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <a href="../clients/view.php?id=<?php echo $contract['client_id']; ?>" class="text-dark text-decoration-none">
                                                <?php echo htmlspecialchars($contract['client_name']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($contract['service_type']); ?></span> / 
                                            <span class="text-muted small"><?php echo htmlspecialchars($contract['billing_type']); ?></span>
                                        </td>
                                        <td>
                                            <span class="d-inline-block text-truncate" style="max-width: 200px;">
                                                <?php echo htmlspecialchars($contract['street'] . ' ' . $contract['neighborhood']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            $status_colors = [
                                                'activo' => 'success',
                                                'suspendido' => 'warning',
                                                'cancelado' => 'danger'
                                            ];
                                            $color = $status_colors[$contract['status']] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?php echo $color; ?>"><?php echo ucfirst($contract['status']); ?></span>
                                        </td>
                                        <td>
                                            <a href="view.php?id=<?php echo $contract['id']; ?>" class="btn btn-sm btn-outline-info" title="Ver Detalles"><i class="fas fa-eye"></i></a>
                                            <?php if (can('edit_contract')): ?>
                                            <a href="edit.php?id=<?php echo $contract['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar"><i class="fas fa-edit"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4">No se encontraron contratos.</td>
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
                                    <a class="page-link" href="?page=<?php echo $i; ?>&q=<?php echo urlencode($search); ?>&sort=<?php echo $sort_by; ?>&order=<?php echo $order; ?>"><?php echo $i; ?></a>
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
<?php include __DIR__ . '/../../includes/footer.php'; ?>
