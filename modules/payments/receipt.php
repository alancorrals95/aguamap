<?php
// modules/payments/receipt.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
// Allow any role that can see statements/payments to view receipt? Or just cobranza/admin?
// Permissions check: 'register_payment' or 'view_statement' should suffice to view receipt.
// Let's use 'view_statement' as base.
// However, typically anyone logged in should be able to view a public receipt if they have the link?
// Better to restrict to authorized roles.
if (!can('register_payment') && !can('view_statement')) {
    die("Acceso denegado.");
}

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("
    SELECT p.*, cr.name as cash_register_name, u.full_name as cashier_name
    FROM payments p
    LEFT JOIN cash_registers cr ON p.cash_register_id = cr.id
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment) {
    die("Recibo no encontrado.");
}

// Fetch Paid Charges
$stmt = $pdo->prepare("
    SELECT ch.*, c.contract_number, cl.name as client_name, c.street, c.neighborhood
    FROM charges ch
    JOIN contracts c ON ch.contract_id = c.id
    JOIN clients cl ON c.client_id = cl.id
    WHERE ch.payment_id = ?
");
$stmt->execute([$id]);
$charges = $stmt->fetchAll();

// Get Client Info from first charge (all should be same contract/client usually, but system supports mixed? implementation above was single contract)
$first_charge = $charges[0] ?? null;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo <?php echo $payment['receipt_folio']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; padding: 20px; }
        .receipt {
            max-width: 80mm; /* Thermal printer width usually */
            margin: 0 auto;
            background: white;
            padding: 15px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
        }
        .header { text-align: center; margin-bottom: 20px; }
        .divider { border-top: 1px dashed #000; margin: 10px 0; }
        .total { font-size: 16px; font-weight: bold; text-align: right; }
        .footer { text-align: center; margin-top: 20px; font-size: 10px; }
        
        @media print {
            body { background: white; padding: 0; }
            .receipt { box-shadow: none; width: 100%; max-width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

<div class="receipt">
    <div class="header">
        <h5><?php echo APP_NAME; ?></h5>
        <p>Sistema de Agua Potable</p>
        <p><strong>Recibo de Pago</strong></p>
        <p>Folio: <?php echo $payment['receipt_folio']; ?></p>
        <p>Fecha: <?php echo $payment['paid_at']; ?></p>
    </div>

    <div class="divider"></div>

    <div class="info">
        <p><strong>Cliente:</strong> <?php echo htmlspecialchars($first_charge['client_name'] ?? 'N/A'); ?></p>
        <p><strong>Contrato:</strong> <?php echo htmlspecialchars($first_charge['contract_number'] ?? 'N/A'); ?></p>
        <p><strong>Caja:</strong> <?php echo htmlspecialchars($payment['cash_register_name']); ?></p>
        <p><strong>Cajero:</strong> <?php echo htmlspecialchars($payment['cashier_name']); ?></p>
    </div>

    <div class="divider"></div>

    <table class="table table-borderless table-sm mb-0">
        <thead>
            <tr>
                <th>Concepto</th>
                <th class="text-end">Monto</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($charges as $charge): ?>
            <tr>
                <td><?php echo htmlspecialchars($charge['concept'] . ' (' . $charge['period'] . ')'); ?></td>
                <td class="text-end"><?php echo CURRENCY_SYMBOL . number_format($charge['amount'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="divider"></div>

    <div class="total">
        TOTAL: <?php echo CURRENCY_SYMBOL . number_format($payment['amount_total'], 2); ?>
    </div>
    
    <?php if($payment['method'] != 'Efectivo'): ?>
    <div class="text-end small">
        Método: <?php echo $payment['method']; ?><br>
        Ref: <?php echo $payment['reference']; ?>
    </div>
    <?php endif; ?>

    <div class="footer">
        <p>¡Gracias por su pago!</p>
        <p>Conserve este recibo para cualquier aclaración.</p>
    </div>

    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-primary btn-sm">Imprimir</button>
        <a href="pay.php" class="btn btn-secondary btn-sm">Nuevo Cobro</a>
        <a href="../contracts/view.php?id=<?php echo $first_charge['contract_id']; ?>" class="btn btn-outline-secondary btn-sm">Volver al Contrato</a>
    </div>
</div>

</body>
</html>
