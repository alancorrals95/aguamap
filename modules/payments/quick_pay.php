<?php
// modules/payments/quick_pay.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('register_payment');

// Search logic
$search = $_GET['q'] ?? '';
$results = [];

// Base query structure
$sql_base = "
    SELECT c.id as client_id, c.name, c.street, c.number, c.neighborhood,
           SUM(ch.amount) as total_debt_calc
    FROM clients c
    LEFT JOIN contracts con ON c.id = con.client_id
    LEFT JOIN charges ch ON con.id = ch.contract_id
    WHERE ch.status = 'pendiente'
";

if ($search) {
    // Search Mode
    $sql = "
        SELECT c.id as client_id, c.name, c.street, c.number, c.neighborhood
        FROM clients c
        LEFT JOIN contracts con ON c.id = con.client_id
        WHERE c.name LIKE ? OR c.rfc LIKE ? OR con.contract_number LIKE ?
        GROUP BY c.id
        LIMIT 20
    ";
    $stmt = $pdo->prepare($sql);
    $term = "%$search%";
    $stmt->execute([$term, $term, $term]);
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Default Mode: Top Debtors
    $sql = "
        SELECT c.id as client_id, c.name, c.street, c.number, c.neighborhood,
               SUM(ch.amount) as total_debt_raw
        FROM clients c
        JOIN contracts con ON c.id = con.client_id
        JOIN charges ch ON con.id = ch.contract_id
        WHERE ch.status = 'pendiente'
        GROUP BY c.id
        ORDER BY total_debt_raw DESC
        LIMIT 10
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Populate Contracts & Finalize Results
foreach ($clients as &$client) {
    $stmt_con = $pdo->prepare("
        SELECT con.id, con.contract_number, con.service_type,
               (SELECT IFNULL(SUM(amount), 0) FROM charges WHERE contract_id = con.id AND status='pendiente') as debt
        FROM contracts con
        WHERE con.client_id = ?
    ");
    $stmt_con->execute([$client['client_id']]);
    $client['contracts'] = $stmt_con->fetchAll(PDO::FETCH_ASSOC);
    
    $client['total_debt'] = array_sum(array_column($client['contracts'], 'debt'));
}

// Filter out those with 0 debt if in search mode (optional, but good for cleanup)
// In default mode, query ensures they have debt.
$results = $clients;

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <h2 class="mb-4"><i class="fas fa-bolt me-2 text-warning"></i>Cobro Rápido</h2>

            <!-- Search Section -->
            <div class="card card-dashboard mb-4">
                <div class="card-body">
                    <form method="GET" action="quick_pay.php">
                        <label class="form-label fw-bold">Buscar Cliente</label>
                        <div class="input-group input-group-lg">
                            <input type="text" name="q" class="form-control" placeholder="Nombre, Contrato, Colonia..." value="<?php echo htmlspecialchars($search); ?>" autofocus>
                            <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Buscar</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Results -->
            <?php if ($search && empty($results)): ?>
                <div class="alert alert-warning">No se encontraron clientes para "<?php echo htmlspecialchars($search); ?>".</div>
            <?php endif; ?>

            <?php if (!$search): ?>
                <h5 class="mb-3 text-muted">Principales Deudores (Top 10)</h5>
            <?php endif; ?>

            <?php if (!empty($results)): ?>
                <div class="row">
                    <?php foreach ($results as $r): ?>
                    <div class="col-md-6 mb-3">
                        <div class="card card-dashboard h-100 <?php echo $r['total_debt'] > 0 ? 'border-danger' : 'border-success'; ?>">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <h5 class="card-title"><?php echo htmlspecialchars($r['name']); ?></h5>
                                    <span class="badge bg-secondary"><?php echo count($r['contracts']); ?> Contratos</span>
                                </div>
                                <p class="card-text small mb-2"><?php echo htmlspecialchars($r['street'] . ' ' . $r['neighborhood']); ?></p>
                                
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <div>
                                        <span class="d-block text-muted small">Deuda Total Agrupada:</span>
                                        <span class="fs-4 fw-bold <?php echo $r['total_debt'] > 0 ? 'text-danger' : 'text-success'; ?>">
                                            <?php echo CURRENCY_SYMBOL . number_format($r['total_debt'] ?? 0, 2); ?>
                                        </span>
                                    </div>
                                    
                                    <button type="button" class="btn btn-primary btn-lg" 
                                            onclick='openPayModal(<?php echo json_encode($r); ?>)'>
                                        <i class="fas fa-hand-holding-usd me-2"></i>Cobrar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Payment Modal -->
            <div class="modal fade" id="quickPayModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title"><i class="fas fa-bolt me-2"></i>Cobro Rápido</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="process_quick_pay.php" method="POST">
                            <div class="modal-body">
                                
                                <div class="mb-3">
                                    <label class="form-label">Cliente</label>
                                    <input type="text" class="form-control fw-bold" id="modalClientName" readonly>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Seleccionar Contrato a Pagar</label>
                                    <select name="contract_id" id="modalContractSelect" class="form-select" required>
                                        <!-- Populated via JS -->
                                    </select>
                                </div>

                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <label class="form-label">Fecha de Pago</label>
                                        <input type="datetime-local" name="payment_date" class="form-control" value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <label class="form-label">Método</label>
                                        <select name="method" class="form-select">
                                            <option value="Efectivo">Efectivo</option>
                                            <option value="Tarjeta">Tarjeta</option>
                                            <option value="Transferencia">Transferencia</option>
                                            <option value="Cheque">Cheque</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold text-success">Monto a Pagar ($)</label>
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text">$</span>
                                        <input type="number" name="amount" id="modalAmount" class="form-control fw-bold" step="0.01" required>
                                    </div>
                                    <small class="text-muted" id="debtHelpText"></small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Referencia (Opcional)</label>
                                    <input type="text" name="reference" class="form-control" placeholder="Folio externo, cheque...">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-success btn-lg px-4">Procesar e Imprimir</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <script>
            function openPayModal(clientData) {
                document.getElementById('modalClientName').value = clientData.name;
                
                const select = document.getElementById('modalContractSelect');
                select.innerHTML = '';
                
                let selectedDebt = 0;

                // Populate contracts
                if (clientData.contracts && clientData.contracts.length > 0) {
                    clientData.contracts.forEach((con, index) => {
                        const option = document.createElement('option');
                        option.value = con.id;
                        const debt = parseFloat(con.debt);
                        const symbol = '<?php echo CURRENCY_SYMBOL; ?>';
                        
                        let text = con.contract_number + ' | ' + con.service_type;
                        if (debt > 0) {
                            text += ' | Deuda: ' + symbol + debt.toFixed(2);
                            if (index === 0) selectedDebt = debt; // Default to first
                        } else {
                            text += ' | Al Corriente';
                        }
                        
                        option.text = text;
                        option.dataset.debt = debt;
                        select.appendChild(option);
                    });
                } else {
                    const option = document.createElement('option');
                    option.text = "Sin contratos";
                    select.appendChild(option);
                }

                // Update amount when contract changes
                select.onchange = function() {
                    const selectedOption = this.options[this.selectedIndex];
                    const debt = parseFloat(selectedOption.dataset.debt || 0);
                    updateAmountField(debt);
                };

                // Initialize amount
                const firstOption = select.options[0];
                if(firstOption) {
                     updateAmountField(parseFloat(firstOption.dataset.debt || 0));
                }
                
                var myModal = new bootstrap.Modal(document.getElementById('quickPayModal'));
                myModal.show();
            }

            function updateAmountField(debt) {
                 document.getElementById('modalAmount').value = debt > 0 ? debt.toFixed(2) : '';
                 document.getElementById('debtHelpText').innerText = 'Deuda del Contrato: <?php echo CURRENCY_SYMBOL; ?>' + debt.toFixed(2);
            }
            </script>

        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
