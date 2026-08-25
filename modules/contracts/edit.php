<?php
// modules/contracts/edit.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('edit_contract');

$id = $_GET['id'] ?? 0;
$error = '';
$success = '';

// Fetch Contract
$stmt = $pdo->prepare("SELECT con.*, c.name as client_name, c.id as client_id FROM contracts con JOIN clients c ON con.client_id = c.id WHERE con.id = ?");
$stmt->execute([$id]);
$contract = $stmt->fetch();

if (!$contract) {
    die("Contrato no encontrado.");
}

$page_title = 'Editar Contrato ' . $contract['contract_number'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect Data
    $sector = $_POST['sector'];
    $street = $_POST['street'];
    $neighborhood = $_POST['neighborhood'];
    $municipality = $_POST['municipality'];
    $state = $_POST['state'];
    $postal_code = $_POST['postal_code'];
    $service_type = $_POST['service_type'];
    $billing_type = $_POST['billing_type'];
    $status = $_POST['status'];
    
    // Contract Number (Allow change? Maybe with caution)
    $contract_number = $_POST['contract_number'];
    
    if (empty($contract_number)) {
        $error = "El número de contrato es obligatorio.";
    } else {
        // Check uniqueness if changed
        if ($contract_number !== $contract['contract_number']) {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE contract_number = ? AND id != ?");
            $chk->execute([$contract_number, $id]);
            if ($chk->fetchColumn() > 0) {
                $error = "El número de contrato ya existe.";
            }
        }
    }

    if (!$error) {
        try {
            $sql = "UPDATE contracts SET 
                    contract_number = ?, 
                    sector = ?, 
                    street = ?, 
                    neighborhood = ?, 
                    municipality = ?, 
                    state = ?, 
                    postal_code = ?, 
                    service_type = ?, 
                    billing_type = ?, 
                    status = ? 
                    WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $contract_number, $sector, $street, $neighborhood, $municipality, $state, $postal_code, 
                $service_type, $billing_type, $status, $id
            ]);
            
            $success = "Contrato actualizado correctamente.";
            // Refresh
            $stmt = $pdo->prepare("SELECT con.*, c.name as client_name, c.id as client_id FROM contracts con JOIN clients c ON con.client_id = c.id WHERE con.id = ?");
            $stmt->execute([$id]);
            $contract = $stmt->fetch();
        } catch (PDOException $e) {
            $error = "Error al actualizar: " . $e->getMessage();
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Editar Contrato</h2>
                <div>
                     <!-- Link to Delete Contract -->
                     <?php if (can('delete_contract')): ?>
                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
                            <i class="fas fa-trash me-2"></i>Eliminar Contrato
                        </button>
                     <?php endif; ?>
                     
                     <!-- Link to Edit Client (Requested feature) -->
                     <a href="../clients/edit.php?id=<?php echo $contract['client_id']; ?>" class="btn btn-outline-secondary ms-2">
                        <i class="fas fa-user-edit me-2"></i>Editar Cliente
                     </a>
                </div>
            </div>
            
            <div class="card card-dashboard">
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label text-muted">Cliente Asociado</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($contract['client_name']); ?>" disabled>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Número de Contrato</label>
                                <input type="text" name="contract_number" class="form-control" value="<?php echo htmlspecialchars($contract['contract_number']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Sector</label>
                                <input type="text" name="sector" class="form-control" value="<?php echo htmlspecialchars($contract['sector']); ?>">
                            </div>
                        </div>

                        <h5 class="mt-3">Dirección del Servicio</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Calle y Número</label>
                                <input type="text" name="street" class="form-control" value="<?php echo htmlspecialchars($contract['street']); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Colonia</label>
                                <input type="text" name="neighborhood" class="form-control" value="<?php echo htmlspecialchars($contract['neighborhood']); ?>">
                            </div>
                        </div>
                         <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Municipio</label>
                                <input type="text" name="municipality" class="form-control" value="<?php echo htmlspecialchars($contract['municipality']); ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Estado</label>
                                <input type="text" name="state" class="form-control" value="<?php echo htmlspecialchars($contract['state']); ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">CP</label>
                                <input type="text" name="postal_code" class="form-control" value="<?php echo htmlspecialchars($contract['postal_code']); ?>">
                            </div>
                        </div>

                        <h5 class="mt-3">Detalles y Estado</h5>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Tipo de Servicio</label>
                                <select name="service_type" class="form-select">
                                    <?php 
                                    $types = ['Doméstico', 'Comercial', 'Industrial', 'Institucion Publica'];
                                    foreach ($types as $t) {
                                        $sel = ($contract['service_type'] == $t) ? 'selected' : '';
                                        echo "<option value='$t' $sel>$t</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                             <div class="col-md-4 mb-3">
                                <label class="form-label">Tipo de Cobro</label>
                                <select name="billing_type" class="form-select">
                                    <option value="Medido" <?php echo ($contract['billing_type'] == 'Medido') ? 'selected' : ''; ?>>Medido</option>
                                    <option value="Cuota Fija" <?php echo ($contract['billing_type'] == 'Cuota Fija') ? 'selected' : ''; ?>>Cuota Fija</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Estado</label>
                                <select name="status" class="form-select">
                                    <option value="activo" <?php echo ($contract['status'] == 'activo') ? 'selected' : ''; ?>>Activo</option>
                                    <option value="suspendido" <?php echo ($contract['status'] == 'suspendido') ? 'selected' : ''; ?>>Suspendido</option>
                                    <option value="cancelado" <?php echo ($contract['status'] == 'cancelado') ? 'selected' : ''; ?>>Cancelado</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Actualizar Contrato</button>
                            <a href="view.php?id=<?php echo $id; ?>" class="btn btn-secondary ms-2">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h1 class="modal-title fs-5">Eliminar Contrato</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>¿Estás seguro que deseas eliminar el contrato <strong><?php echo htmlspecialchars($contract['contract_number']); ?></strong>?</p>
        <p class="text-danger"><i class="fas fa-exclamation-triangle"></i> Esta acción no se puede deshacer y borrará todos los cargos asociados.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <a href="delete.php?id=<?php echo $contract['id']; ?>" class="btn btn-danger">Sí, Eliminar</a>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
