<?php
// modules/settings/cash_registers.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('manage_settings');

$page_title = 'Gestión de Cajas';

// Handle Actions (Add/Edit/Toggle)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = $_POST['name'];
        $location = $_POST['location'];
        $stmt = $pdo->prepare("INSERT INTO cash_registers (name, location, active) VALUES (?, ?, 1)");
        $stmt->execute([$name, $location]);
    } elseif ($action === 'edit') {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $location = $_POST['location'];
        $stmt = $pdo->prepare("UPDATE cash_registers SET name = ?, location = ? WHERE id = ?");
        $stmt->execute([$name, $location, $id]);
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        // Check usage
        $check = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE cash_register_id = ?");
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            // Soft delete
            $pdo->prepare("UPDATE cash_registers SET active = 0 WHERE id = ?")->execute([$id]);
        } else {
            // Hard delete
            $pdo->prepare("DELETE FROM cash_registers WHERE id = ?")->execute([$id]);
        }
    }
    
    // Redirect to avoid resubmission
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Fetch Cajas
$stmt = $pdo->query("SELECT * FROM cash_registers ORDER BY id ASC");
$cajas = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-cash-register me-2"></i>Gestión de Cajas</h2>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
                    <i class="fas fa-plus me-2"></i>Nueva Caja
                </button>
            </div>

            <div class="card card-dashboard">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Ubicación</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cajas as $caja): ?>
                                <tr>
                                    <td><?php echo $caja['id']; ?></td>
                                    <td><?php echo htmlspecialchars($caja['name']); ?></td>
                                    <td><?php echo htmlspecialchars($caja['location']); ?></td>
                                    <td>
                                        <?php if ($caja['active']): ?>
                                            <span class="badge bg-success">Activa</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactiva</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editModal" 
                                                data-id="<?php echo $caja['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($caja['name']); ?>"
                                                data-location="<?php echo htmlspecialchars($caja['location']); ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('¿Seguro que desea eliminar esta caja?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $caja['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="createModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="action" value="create">
            <div class="modal-header">
                <h5 class="modal-title">Nueva Caja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="name" class="form-control" required placeholder="Ej. Caja 1">
                </div>
                <div class="mb-3">
                    <label class="form-label">Ubicación</label>
                    <input type="text" name="location" class="form-control" placeholder="Ej. Ventanilla Principal">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-header">
                <h5 class="modal-title">Editar Caja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Ubicación</label>
                    <input type="text" name="location" id="edit_location" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<?php 
$extra_js = "
<script>
    var editModal = document.getElementById('editModal');
    editModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var id = button.getAttribute('data-id');
        var name = button.getAttribute('data-name');
        var location = button.getAttribute('data-location');
        
        var modalTitle = editModal.querySelector('.modal-title');
        var inputId = editModal.querySelector('#edit_id');
        var inputName = editModal.querySelector('#edit_name');
        var inputLocation = editModal.querySelector('#edit_location');
        
        inputId.value = id;
        inputName.value = name;
        inputLocation.value = location;
    });
</script>
";
include __DIR__ . '/../../includes/footer.php'; 
?>
