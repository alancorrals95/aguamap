<?php
// modules/payments/cancel.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
// Only admin can cancel
if (!has_role('admin')) {
    die("Acceso denegado. Solo administradores pueden anular pagos.");
}

$id = $_GET['id'] ?? 0;

if ($id) {
    try {
        $pdo->beginTransaction();

        // 1. Check Payment validity
        $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
        $stmt->execute([$id]);
        $payment = $stmt->fetch();

        if (!$payment) {
            throw new Exception("Pago no encontrado.");
        }
        if ($payment['status'] == 'cancelado') {
            throw new Exception("Este pago ya está cancelado.");
        }

        // 2. Mark Payment as Cancelled
        $updatePay = $pdo->prepare("UPDATE payments SET status = 'cancelado', notes = CONCAT(IFNULL(notes, ''), ' [ANULADO POR ADMIN]') WHERE id = ?");
        $updatePay->execute([$id]);

        // 3. Revert associated Charges to 'pendiente'
        // Find charges linked to this payment
        $stmtCharges = $pdo->prepare("SELECT id FROM charges WHERE payment_id = ?");
        $stmtCharges->execute([$id]);
        $charge_ids = $stmtCharges->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($charge_ids)) {
            $updateCharges = $pdo->prepare("UPDATE charges SET status = 'pendiente', payment_id = NULL WHERE payment_id = ?");
            $updateCharges->execute([$id]);
        }

        $pdo->commit();
        header("Location: history.php?msg=Pago anulado correctamente");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error al anular: " . $e->getMessage());
    }
} else {
    header("Location: history.php");
    exit;
}
