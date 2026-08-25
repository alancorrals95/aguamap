<?php
// modules/clients/view.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('view_client');

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$id]);
$client = $stmt->fetch();

if (!$client) {
    die("Cliente no encontrado.");
}

// Fetch Contracts
$stmt = $pdo->prepare("SELECT * FROM contracts WHERE client_id = ? ORDER BY id DESC");
$stmt->execute([$id]);
$contracts = $stmt->fetchAll();

// Contract IDs for queries
$contract_ids = array_column($contracts, 'id');
$contract_list = implode(',', $contract_ids);

// Metrics
$last_payment = null;
$total_debt = 0;
$next_due_date = null;

if (!empty($contract_ids)) {
    // 1. Last Payment (Find most recent payment linked to any of the client's contracts)
    $sql_last_pay = "
        SELECT p.* 
        FROM payments p
        JOIN charges ch ON p.id = ch.payment_id
        WHERE ch.contract_id IN ($contract_list)
        ORDER BY p.paid_at DESC 
        LIMIT 1
    ";
    $last_payment = $pdo->query($sql_last_pay)->fetch();

    // 2. Total Debt
    $sql_debt = "SELECT SUM(amount) FROM charges WHERE contract_id IN ($contract_list) AND status = 'pendiente'";
    $total_debt = $pdo->query($sql_debt)->fetchColumn() ?: 0;

    // 3. Next Due Date
    $sql_due = "SELECT MIN(due_date) FROM charges WHERE contract_id IN ($contract_list) AND status = 'pendiente'";
    $next_due_date = $pdo->query($sql_due)->fetchColumn();
}

$page_title = 'Detalle de Cliente';

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-user me-2"></i><?php echo htmlspecialchars($client['name']); ?></h2>
                <div>
                     <a href="index.php" class="btn btn-outline-secondary me-2"><i class="fas fa-arrow-left me-2"></i>Volver</a>
                     <?php if (can('edit_client')): ?>
                        <a href="edit.php?id=<?php echo $client['id']; ?>" class="btn btn-outline-primary me-2"><i class="fas fa-edit me-2"></i>Editar</a>
                     <?php endif; ?>
                     <?php if (can('create_contract')): ?>
                        <a href="../contracts/create.php?client_id=<?php echo $client['id']; ?>" class="btn btn-success"><i class="fas fa-file-contract me-2"></i>Nuevo Contrato</a>
                     <?php endif; ?>
                </div>
            </div>
            
            <div class="row">
                <!-- Client Info -->
                <div class="col-md-4 mb-4">
                    <div class="card card-dashboard h-100">
                        <div class="card-header bg-white fw-bold">Informe del Cliente</div>
                        <div class="card-body">
                            <p class="mb-2"><strong>ID:</strong> <?php echo $client['id']; ?></p>
                            <p class="mb-2"><strong>Teléfono:</strong> <?php echo htmlspecialchars($client['phone'] ?? 'N/A'); ?></p>
                            <p class="mb-2"><strong>Email:</strong> <?php echo htmlspecialchars($client['email'] ?? 'N/A'); ?></p>
                            <p class="mb-1"><i class="fas fa-id-card me-2 text-muted"></i> <strong>RFC:</strong> <?php echo htmlspecialchars($client['rfc'] ?? 'N/A'); ?></p>
                            <p class="mb-1"><i class="fas fa-address-card me-2 text-muted"></i> <strong>CURP:</strong> <?php echo htmlspecialchars($client['curp'] ?? 'N/A'); ?></p>
                            
                            <hr>
                            <h6 class="text-muted mb-2">Notas / Observaciones</h6>
                            <div class="mb-3 p-2 bg-light border rounded">
                                <?php if (!empty($client['notes'])): ?>
                                    <i class="fas fa-sticky-note me-2 text-warning"></i> 
                                    <?php echo nl2br(htmlspecialchars($client['notes'])); ?>
                                <?php else: ?>
                                    <small class="text-muted fst-italic">Sin notas registradas.</small>
                                <?php endif; ?>
                            </div>
                            
                            <hr>
                            <h6 class="text-muted mb-2">Resumen de Cuenta</h6>
                            <ul class="list-group list-group-flush mb-3">
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span><i class="fas fa-file-contract me-2 text-primary"></i> Contratos</span>
                                    <span class="badge bg-primary rounded-pill"><?php echo count($contracts); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span><i class="fas fa-coins me-2 text-danger"></i> Deuda Total</span>
                                    <span class="fw-bold text-danger">$<?php echo number_format($total_debt, 2); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span><i class="fas fa-calendar-check me-2 text-success"></i> Último Pago</span>
                                    <span class="text-end">
                                        <?php if ($last_payment): ?>
                                            <div class="fw-bold text-success">$<?php echo number_format($last_payment['amount_total'], 2); ?></div>
                                            <small class="text-muted"><?php echo date('d/m/Y', strtotime($last_payment['paid_at'])); ?></small>
                                        <?php else: ?>
                                            <span class="text-muted small">Sin historial</span>
                                        <?php endif; ?>
                                    </span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span><i class="fas fa-hourglass-half me-2 text-warning"></i> Próximo Vencimiento</span>
                                    <span class="text-end">
                                        <?php if ($next_due_date): ?>
                                            <div class="fw-bold"><?php echo date('d/m/Y', strtotime($next_due_date)); ?></div>
                                            <?php 
                                            $days = (strtotime($next_due_date) - time()) / (60 * 60 * 24);
                                            if ($days < 0) echo '<small class="text-danger">Vencido hace ' . abs(round($days)) . ' días</small>';
                                            elseif ($days == 0) echo '<small class="text-warning">Vence Hoy</small>';
                                            else echo '<small class="text-muted">En ' . round($days) . ' días</small>';
                                            ?>
                                        <?php else: ?>
                                            <span class="text-muted small">Sin adeudos pendientes</span>
                                        <?php endif; ?>
                                    </span>
                                </li>
                            </ul>
                            

                            
                            <hr>
                            <h6 class="text-muted mb-2">Dirección Fiscal / Contacto</h6>
                            <p class="mb-1">
                                <?php 
                                    $address_parts = [
                                        $client['street'] . ' ' . $client['number'],
                                        $client['neighborhood'],
                                        $client['postal_code'],
                                        $client['municipality'] . ', ' . $client['state']
                                    ];
                                    echo implode('<br>', array_filter($address_parts));
                                ?>
                            </p>
                            <p class="mb-0 text-muted small">Registrado: <?php echo $client['created_at']; ?></p>
                        </div>
                    </div>
                </div>

                <!-- Contracts List -->
                <div class="col-md-8 mb-4">
                    <div class="card card-dashboard h-100">
                        <div class="card-header bg-white fw-bold">Contratos Asociados</div>
                        <div class="card-body">
                            <?php if (count($contracts) > 0): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($contracts as $contract): ?>
                                        <div class="list-group-item px-0 py-3">
                                            <div class="d-flex w-100 justify-content-between align-items-center">
                                                <div>
                                                    <h5 class="mb-1 text-primary">
                                                        <i class="fas fa-file-invoice me-2"></i><?php echo htmlspecialchars($contract['contract_number']); ?>
                                                    </h5>
                                                    <p class="mb-1 small text-muted">
                                                        <?php echo htmlspecialchars($contract['street'] . ', ' . $contract['neighborhood']); ?>
                                                    </p>
                                                    <span class="badge bg-light text-dark border me-1"><?php echo htmlspecialchars($contract['service_type']); ?></span>
                                                    <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($contract['sector']); ?></span>
                                                </div>
                                                <div class="text-end">
                                                    <?php if ($contract['status'] == 'activo'): ?>
                                                        <span class="badge bg-success mb-2">Activo</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark mb-2"><?php echo ucfirst($contract['status']); ?></span>
                                                    <?php endif; ?>
                                                    <div class="d-block">
                                                        <a href="../contracts/view.php?id=<?php echo $contract['id']; ?>" class="btn btn-sm btn-outline-info">Ver Detalles</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="fas fa-folder-open fa-3x mb-3"></i>
                                    <p>No hay contratos registrados para este cliente.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
