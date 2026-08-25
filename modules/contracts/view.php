<?php
// modules/contracts/view.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('view_contract');

$id = $_GET['id'] ?? 0;

// Fetch Contract + Client
$sql = "
    SELECT con.*, c.name as client_name, c.id as client_id, c.rfc
    FROM contracts con
    JOIN clients c ON con.client_id = c.id
    WHERE con.id = ?
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$contract = $stmt->fetch();

if (!$contract) {
    die("Contrato no encontrado.");
}

// Fetch Charges (Account Statement)
$stmt = $pdo->prepare("SELECT * FROM charges WHERE contract_id = ? ORDER BY period DESC, id DESC");
$stmt->execute([$id]);
$charges = $stmt->fetchAll();

// Calculate Balance
$balance = 0;
foreach ($charges as $charge) {
    if ($charge['status'] == 'pendiente') {
        $balance += $charge['amount'];
    }
}

$page_title = 'Detalle de Contrato';

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="fas fa-file-invoice me-2"></i>Contrato: <?php echo htmlspecialchars($contract['contract_number']); ?></h2>
                    <h5 class="text-muted"><a href="../clients/view.php?id=<?php echo $contract['client_id']; ?>" class="text-decoration-none text-secondary"><i class="fas fa-user me-1"></i><?php echo htmlspecialchars($contract['client_name']); ?></a></h5>
                </div>
                <div>
                    <a href="../clients/view.php?id=<?php echo $contract['client_id']; ?>" class="btn btn-outline-secondary me-2">Volver al Cliente</a>
                    <?php if (can('edit_contract')): ?>
                        <a href="edit.php?id=<?php echo $contract['id']; ?>" class="btn btn-outline-primary me-2"><i class="fas fa-edit"></i></a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row">
                <!-- Contract Info -->
                <div class="col-md-4 mb-4">
                    <div class="card card-dashboard h-100">
                         <div class="card-header bg-white fw-bold">Detalles del Servicio</div>
                         <div class="card-body">
                            <p><strong>Dirección:</strong><br>
                            <?php echo htmlspecialchars($contract['street']); ?><br>
                            <?php echo htmlspecialchars($contract['neighborhood']); ?><br>
                            <?php echo htmlspecialchars($contract['municipality'] . ', ' . $contract['state'] . ' ' . $contract['postal_code']); ?>
                            </p>
                            <hr>
                            <p><strong>Sector:</strong> <?php echo htmlspecialchars($contract['sector']); ?></p>
                            <p><strong>Tipo Servicio:</strong> <?php echo htmlspecialchars($contract['service_type']); ?></p>
                            <p><strong>Tipo Cobro:</strong> <?php echo htmlspecialchars($contract['billing_type']); ?></p>
                            <p><strong>Estado:</strong> 
                                <?php if ($contract['status'] == 'activo'): ?>
                                    <span class="badge bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark"><?php echo ucfirst($contract['status']); ?></span>
                                <?php endif; ?>
                            </p>
                         </div>
                    </div>
                </div>

                <!-- Account Statement -->
                <div class="col-md-8 mb-4">
                    <div class="card card-dashboard h-100">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Estado de Cuenta</span>
                            <div>
                                <h4 class="d-inline-block me-3 <?php echo $balance > 0 ? 'text-danger' : 'text-success'; ?>">
                                    Saldo: <?php echo CURRENCY_SYMBOL . number_format($balance, 2); ?>
                                </h4>
                                <?php if ($balance > 0 && can('register_payment')): ?>
                                    <a href="../payments/pay.php?contract_id=<?php echo $contract['id']; ?>" class="btn btn-success btn-sm"><i class="fas fa-cash-register me-1"></i>Pagar</a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-striped mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Periodo</th>
                                            <th>Concepto</th>
                                            <th>Vencimiento</th>
                                            <th>Monto</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($charges) > 0): ?>
                                            <?php foreach ($charges as $charge): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($charge['period']); ?></td>
                                                    <td><?php echo htmlspecialchars($charge['concept']); ?></td>
                                                    <td><?php echo htmlspecialchars($charge['due_date']); ?></td>
                                                    <td><?php echo CURRENCY_SYMBOL . number_format($charge['amount'], 2); ?></td>
                                                    <td>
                                                        <?php if ($charge['status'] == 'pagado'): ?>
                                                            <span class="badge bg-success">Pagado</span>
                                                        <?php elseif ($charge['status'] == 'cancelado'): ?>
                                                            <span class="badge bg-secondary">Cancelado</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">Pendiente</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-3">No hay cargos registrados.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php if (can('create_charge')): ?>
                        <div class="card-footer bg-white">
                            <a href="../billing/create_charge.php?contract_id=<?php echo $contract['id']; ?>" class="btn btn-sm btn-outline-secondary">Agregar Cargo Manual</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
