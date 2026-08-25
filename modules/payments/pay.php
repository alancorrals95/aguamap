<?php
// modules/payments/pay.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
// Note: Supervisor cannot pay by default, check if we need special handling or just role check
// The prompt says "Cobranza Solo cobrar... Supervisor Pagos: por defecto NO registra pagos".
// However, the permissions.php logic might allow it if we tweaked it, but let's stick to 'register_payment' permission.
require_permission('register_payment');

$contract_id = $_GET['contract_id'] ?? 0;
$contract = null;
$error = '';
$success = '';

if ($contract_id) {
    $stmt = $pdo->prepare("SELECT con.*, c.name as client_name FROM contracts con JOIN clients c ON con.client_id = c.id WHERE con.id = ?");
    $stmt->execute([$contract_id]);
    $contract = $stmt->fetch();
    
    if (!$contract) $error = "Contrato no encontrado.";
}

// Fetch Pending Charges
$charges = [];
if ($contract) {
    $stmt = $pdo->prepare("SELECT * FROM charges WHERE contract_id = ? AND status = 'pendiente' ORDER BY period ASC");
    $stmt->execute([$contract_id]);
    $charges = $stmt->fetchAll();
}

// Handle Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $contract) {
    $selected_charges = $_POST['charge_ids'] ?? [];
    $method = $_POST['method'];
    $reference = $_POST['reference'];
    $amount_total = 0;
    
    if (empty($selected_charges)) {
        $error = "Debe seleccionar al menos un cargo para pagar.";
    } else {
        // Calculate total and verify charges
        $valid_charges = [];
        foreach ($charges as $charge) {
            if (in_array($charge['id'], $selected_charges)) {
                $amount_total += $charge['amount'];
                $valid_charges[] = $charge;
            }
        }
        
        if ($amount_total > 0) {
            try {
                $pdo->beginTransaction();
                
                // 1. Get/Lock Receipt Sequence
                $year = date('Y');
                $stmt = $pdo->prepare("SELECT last_number FROM receipt_sequences WHERE year = ? FOR UPDATE");
                $stmt->execute([$year]);
                $row = $stmt->fetch();
                
                if (!$row) {
                    $pdo->prepare("INSERT INTO receipt_sequences (year, last_number) VALUES (?, 0)")->execute([$year]);
                    $last_number = 0;
                } else {
                    $last_number = $row['last_number'];
                }
                
                $new_number = $last_number + 1;
                $pdo->prepare("UPDATE receipt_sequences SET last_number = ? WHERE year = ?")->execute([$new_number, $year]);
                
                // Format: AM-YYYY-000001
                $folio = sprintf("AM-%s-%06d", $year, $new_number);
                
                // 2. Determine Cash Register
                $user = current_user();
                $cash_register_id = $_POST['cash_register_id'] ?? $user['default_cash_register_id'];
                
                if (empty($cash_register_id)) {
                    throw new Exception("No hay caja seleccionada ni asignada.");
                }

                // 3. Insert Payment
                $stmt = $pdo->prepare("INSERT INTO payments (receipt_folio, cash_register_id, user_id, amount_total, method, reference, paid_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$folio, $cash_register_id, $user['id'], $amount_total, $method, $reference]);
                $payment_id = $pdo->lastInsertId();
                
                // 4. Update Charges
                $stmt = $pdo->prepare("UPDATE charges SET status = 'pagado', payment_id = ? WHERE id = ?");
                foreach ($valid_charges as $charge) {
                    $stmt->execute([$payment_id, $charge['id']]);
                }
                
                $pdo->commit();
                
                // Redirect to Receipt
                header("Location: receipt.php?id=$payment_id");
                exit;
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Error al procesar el pago: " . $e->getMessage();
            }
        }
    }
}

// Fetch available cash registers if user can choose (or just use default)
// Only needed if we want to allow changing it.
$cash_registers = $pdo->query("SELECT * FROM cash_registers WHERE active = 1")->fetchAll(); 
$user_default_cr = current_user()['default_cash_register_id'];

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
             <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-cash-register me-2"></i>Caja de Cobro</h2>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Search Contract if not selected -->
            <?php if (!$contract): ?>
            <div class="card card-dashboard mb-4">
                <div class="card-body">
                    <form action="../clients/index.php" method="GET">
                        <label class="form-label">Buscar Contrato para Cobrar</label>
                        <div class="input-group">
                            <input type="text" name="q" class="form-control" placeholder="Ingrese número de contrato, nombre o folio...">
                            <button class="btn btn-primary" type="submit">Buscar</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="alert alert-info">Identifique primero al cliente/contrato en el padrón y seleccione "Cobrar" o "Ver Detalle".</div>
            <?php else: ?>

            <div class="row">
                <div class="col-md-4">
                     <div class="card card-dashboard mb-3">
                        <div class="card-header bg-white fw-bold">Datos del Cliente</div>
                        <div class="card-body">
                            <h5><?php echo htmlspecialchars($contract['client_name']); ?></h5>
                            <p class="mb-1 text-muted">Contrato: <strong><?php echo htmlspecialchars($contract['contract_number']); ?></strong></p>
                            <p class="small"><?php echo htmlspecialchars($contract['street'] . ', ' . $contract['neighborhood']); ?></p>
                        </div>
                     </div>
                </div>

                <div class="col-md-8">
                    <form method="POST" id="paymentForm">
                        <div class="card card-dashboard mb-3">
                            <div class="card-header bg-white fw-bold">Cargos Pendientes</div>
                            <div class="card-body p-0">
                                <?php if (count($charges) > 0): ?>
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="50"><input type="checkbox" id="selectAll"></th>
                                            <th>Periodo</th>
                                            <th>Concepto</th>
                                            <th>Vencimiento</th>
                                            <th class="text-end">Monto</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($charges as $charge): ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="charge_ids[]" value="<?php echo $charge['id']; ?>" class="charge-checkbox" data-amount="<?php echo $charge['amount']; ?>">
                                            </td>
                                            <td><?php echo htmlspecialchars($charge['period']); ?></td>
                                            <td><?php echo htmlspecialchars($charge['concept']); ?></td>
                                            <td class="text-danger small"><?php echo htmlspecialchars($charge['due_date']); ?></td>
                                            <td class="text-end"><?php echo CURRENCY_SYMBOL . number_format($charge['amount'], 2); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="fw-bold fs-5">
                                            <td colspan="3" class="text-end">Total a Pagar:</td>
                                            <td class="text-end" id="totalAmount">$0.00</td>
                                        </tr>
                                    </tfoot>
                                </table>
                                <?php else: ?>
                                    <div class="p-4 text-center text-success">
                                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                                        <p>No hay cargos pendientes.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (count($charges) > 0): ?>
                        <div class="card card-dashboard">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Caja</label>
                                        <select name="cash_register_id" class="form-select">
                                            <?php foreach ($cash_registers as $cr): ?>
                                                <option value="<?php echo $cr['id']; ?>" <?php echo $cr['id'] == $user_default_cr ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($cr['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Método de Pago</label>
                                        <select name="method" class="form-select">
                                            <option value="Efectivo">Efectivo</option>
                                            <option value="Tarjeta">Tarjeta</option>
                                            <option value="Transferencia">Transferencia</option>
                                            <option value="Cheque">Cheque</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Referencia (Opcional)</label>
                                        <input type="text" name="reference" class="form-control" placeholder="No. Autorización / Cheque">
                                    </div>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-success btn-lg"><i class="fas fa-check-circle me-2"></i>Procesar Pago</button>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php 
$extra_js = "
<script>
    const checkboxes = document.querySelectorAll('.charge-checkbox');
    const totalDisplay = document.getElementById('totalAmount');
    const selectAll = document.getElementById('selectAll');

    function updateTotal() {
        let total = 0;
        checkboxes.forEach(cb => {
            if (cb.checked) {
                total += parseFloat(cb.getAttribute('data-amount'));
            }
        });
        if(totalDisplay) totalDisplay.textContent = '" . CURRENCY_SYMBOL . "' + total.toFixed(2);
    }

    if(selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateTotal();
        });
    }

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateTotal);
    });

    // Auto-select all by default for quick pay convenience
    window.addEventListener('DOMContentLoaded', (event) => {
        if(checkboxes.length > 0) {
            checkboxes.forEach(cb => cb.checked = true);
            if(selectAll) selectAll.checked = true;
            updateTotal();
        }
    });
</script>
";
include __DIR__ . '/../../includes/footer.php'; 
?>
