<?php
// modules/payments/process_quick_pay.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('register_payment');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contract_id = $_POST['contract_id'];
    $amount_paid = floatval($_POST['amount']);
    $payment_date = $_POST['payment_date'];
    $method = $_POST['method'];
    $reference = $_POST['reference'] ?? '';

    if ($amount_paid <= 0) {
        render_error_page("El monto debe ser mayor a 0.");
    }

    try {
        $pdo->beginTransaction();

        // 1. Fetch Pending Charges (Oldest First)
        $stmt = $pdo->prepare("SELECT * FROM charges WHERE contract_id = ? AND status = 'pendiente' ORDER BY period ASC, id ASC");
        $stmt->execute([$contract_id]);
        $charges = $stmt->fetchAll();

        $remaining_payment = $amount_paid;
        $paid_charges_ids = [];

        // 2. Distribute Payment
        foreach ($charges as $charge) {
            if ($remaining_payment <= 0) break;

            $charge_amount = floatval($charge['amount']);

            if ($remaining_payment >= $charge_amount) {
                // Pay fully
                $paid_charges_ids[] = $charge['id'];
                $remaining_payment -= $charge_amount;
            } else {
                // Partial Payment needed -> Split Charge
                // A. Create new charge for the UNPAID remainder
                $unpaid_amount = $charge_amount - $remaining_payment;
                
                $sql_split = "INSERT INTO charges (contract_id, period, concept, amount, status, due_date) VALUES (?, ?, ?, ?, 'pendiente', ?)";
                $stmt_split = $pdo->prepare($sql_split);
                $stmt_split->execute([
                    $charge['contract_id'], 
                    $charge['period'], 
                    $charge['concept'] . ' (Restante)', 
                    $unpaid_amount, 
                    $charge['due_date']
                ]);

                // B. Update CURRENT charge to match the PAID amount
                $sql_update = "UPDATE charges SET amount = ?, concept = ? WHERE id = ?";
                $stmt_update = $pdo->prepare($sql_update);
                $stmt_update->execute([
                    $remaining_payment, 
                    $charge['concept'] . ' (Parcial)', 
                    $charge['id']
                ]);

                // Pay this modified charge
                $paid_charges_ids[] = $charge['id'];
                $remaining_payment = 0;
            }
        }

        // 3. Create Payment Record (if anything was paid)
        if (!empty($paid_charges_ids)) {
            // Receipt Sequence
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
            $folio = sprintf("AM-%s-%06d", $year, $new_number);

            // Insert Payment
            $user_id = $_SESSION['user_id'];
            $cash_register_id = current_user()['default_cash_register_id'] ?? 1; // Fallback
            
            // NOTE: amount_total in payment should be the original amount paid by user
            // Even if there was a surplus (users paying in advance is a different complexity, 
            // for now we assume surplus is ignored or we'd need a 'Credit' system. 
            // Current simple logic relies on charges. If payment > total debt, we strictly 
            // only apply to debt. Real-world would need 'Saldo a Favor'.
            // Let's cap amount_recorded to what was actually applied to charges to keep DB consistent,
            // or we insert the full amount and nullify the difference? 
            // To be safe: we only record what was applied.
            $applied_amount = $amount_paid - $remaining_payment;

            $sql_pay = "INSERT INTO payments (receipt_folio, cash_register_id, user_id, amount_total, method, reference, paid_at, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Cobro Rápido', 'completado')";
            $stmt_pay = $pdo->prepare($sql_pay);
            $stmt_pay->execute([$folio, $cash_register_id, $user_id, $applied_amount, $method, $reference, $payment_date]);
            $payment_id = $pdo->lastInsertId();

            // Link Charges
            $sql_link = "UPDATE charges SET status = 'pagado', payment_id = ? WHERE id = ?";
            $stmt_link = $pdo->prepare($sql_link);
            foreach ($paid_charges_ids as $c_id) {
                $stmt_link->execute([$payment_id, $c_id]);
            }

            $pdo->commit();
            header("Location: receipt.php?id=$payment_id");
            exit;

// ... Inside try/catch block ...

        } else {
            // No charges found
            throw new Exception("No hay cargos pendientes para cubrir con este monto (o el saldo es $0).");
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        render_error_page($e->getMessage());
    }
}

// ...
function render_error_page($message) {
    include __DIR__ . '/../../includes/header.php';
    echo '<div class="wrapper">';
    include __DIR__ . '/../../includes/sidebar.php';
    echo '<div id="content">';
    include __DIR__ . '/../../includes/navbar.php';
    
    echo '
            <div class="main-content">
                <div class="container mt-5">
                    <div class="card border-danger shadow-sm">
                        <div class="card-header bg-danger text-white fw-bold">
                            <i class="fas fa-exclamation-triangle me-2"></i> Error en Procesamiento
                        </div>
                        <div class="card-body text-center p-5">
                            <h3 class="text-danger mb-4">No se pudo completar el pago</h3>
                            <p class="lead text-muted mb-4">' . htmlspecialchars($message) . '</p>
                            <a href="quick_pay.php" class="btn btn-secondary btn-lg"><i class="fas fa-arrow-left me-2"></i>Volver a Intentar</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>';
    include __DIR__ . '/../../includes/footer.php';
    exit;
}
?>
