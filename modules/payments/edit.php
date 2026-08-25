<?php
// modules/payments/edit.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
if (!has_role('admin')) {
    die("Acceso denegado.");
}

$id = $_GET['id'] ?? 0;
$error = '';
$success = '';

$stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment) die("Pago no encontrado.");
if ($payment['status'] == 'cancelado') die("No se puede editar un pago cancelado.");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = $_POST['method'];
    $reference = $_POST['reference'];
    $notes = $_POST['notes'];
    $paid_at = $_POST['paid_at']; // Allow changing date

    try {
        $sql = "UPDATE payments SET method = ?, reference = ?, notes = ?, paid_at = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$method, $reference, $notes, $paid_at, $id]);
        $success = "Pago actualizado.";
        
        // Refresh
        $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
        $stmt->execute([$id]);
        $payment = $stmt->fetch();
        
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <h2>Editar Pago <?php echo htmlspecialchars($payment['receipt_folio']); ?></h2>
            
            <div class="card card-dashboard">
                <div class="card-body">
                    <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
                    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Método de Pago</label>
                                <select name="method" class="form-select">
                                    <?php 
                                    $methods = ['Efectivo', 'Tarjeta', 'Transferencia', 'Cheque'];
                                    foreach ($methods as $m) {
                                        $sel = ($payment['method'] == $m) ? 'selected' : '';
                                        echo "<option value='$m' $sel>$m</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Fecha y Hora</label>
                                <input type="datetime-local" name="paid_at" class="form-control" value="<?php echo date('Y-m-d\TH:i', strtotime($payment['paid_at'])); ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Referencia</label>
                            <input type="text" name="reference" class="form-control" value="<?php echo htmlspecialchars($payment['reference'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notas</label>
                            <textarea name="notes" class="form-control"><?php echo htmlspecialchars($payment['notes'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                        <a href="history.php" class="btn btn-secondary">Volver</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
