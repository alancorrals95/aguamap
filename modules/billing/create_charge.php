<?php
// modules/billing/create_charge.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('create_charge');

$contract_id = $_GET['contract_id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM contracts WHERE id = ?");
$stmt->execute([$contract_id]);
$contract = $stmt->fetch();

if (!$contract) {
    die("Contrato no encontrado.");
}

$page_title = 'Nuevo Cargo';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $period = $_POST['period']; // YYYY-MM
    $concept = $_POST['concept'];
    $amount = $_POST['amount'];
    $due_date = $_POST['due_date'];

    if (empty($amount) || empty($period)) {
        $error = 'Monto y Periodo son obligatorios.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO charges (contract_id, period, concept, amount, due_date, status) VALUES (?, ?, ?, ?, ?, 'pendiente')");
            $stmt->execute([$contract_id, $period, $concept, $amount, $due_date]);
            header("Location: ../contracts/view.php?id=$contract_id");
            exit;
        } catch (PDOException $e) {
            $error = 'Error al guardar: ' . $e->getMessage();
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
            <h2 class="mb-4">Nuevo Cargo al Contrato <?php echo htmlspecialchars($contract['contract_number']); ?></h2>
            
            <div class="card card-dashboard">
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Periodo (Mes/Año)</label>
                                <input type="month" name="period" class="form-control" value="<?php echo date('Y-m'); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Fecha de Vencimiento</label>
                                <input type="date" name="due_date" class="form-control" value="<?php echo date('Y-m-t'); ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Concepto</label>
                            <input type="text" name="concept" class="form-control" value="Consumo de Agua Potable" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Monto Total</label>
                            <div class="input-group">
                                <span class="input-group-text"><?php echo CURRENCY_SYMBOL; ?></span>
                                <input type="number" step="0.01" name="amount" class="form-control" required>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Guardar Cargo</button>
                            <a href="../contracts/view.php?id=<?php echo $contract_id; ?>" class="btn btn-secondary ms-2">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
