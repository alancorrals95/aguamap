<?php
// modules/contracts/create.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('create_contract');

$client_id = $_GET['client_id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$client_id]);
$client = $stmt->fetch();

if (!$client) {
    die("Debes seleccionar un cliente válido.");
}

$page_title = 'Nuevo Contrato';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contract_number = $_POST['contract_number'];
    $street = $_POST['street'];
    $neighborhood = $_POST['neighborhood'];
    $municipality = $_POST['municipality'];
    $state = $_POST['state'] ?? 'Estado de México'; // Default
    $postal_code = $_POST['postal_code'];
    $service_type = $_POST['service_type'];
    $billing_type = $_POST['billing_type'];
    $sector = $_POST['sector'];

    if (empty($contract_number)) {
        $error = 'El número de contrato es obligatorio.';
    } else {
        // Check duplicate
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE contract_number = ?");
        $stmt->execute([$contract_number]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'El número de contrato ya existe.';
        } else {
            try {
                $sql = "INSERT INTO contracts (client_id, contract_number, street, neighborhood, municipality, state, postal_code, service_type, billing_type, sector, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'activo')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$client_id, $contract_number, $street, $neighborhood, $municipality, $state, $postal_code, $service_type, $billing_type, $sector]);
                
                $new_id = $pdo->lastInsertId();
                header("Location: view.php?id=$new_id");
                exit;
            } catch (PDOException $e) {
                $error = 'Error al guardar: ' . $e->getMessage();
            }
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
            <h2 class="mb-4">Nuevo Contrato para <?php echo htmlspecialchars($client['name']); ?></h2>
            
            <div class="card card-dashboard">
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Número de Contrato <span class="text-danger">*</span></label>
                                <input type="text" name="contract_number" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Sector</label>
                                <input type="text" name="sector" class="form-control" placeholder="Ej. Sector 1">
                            </div>
                        </div>

                        <h5 class="mt-3">Dirección del Servicio</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Calle y Número</label>
                                <input type="text" name="street" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Colonia</label>
                                <input type="text" name="neighborhood" class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Municipio</label>
                                <input type="text" name="municipality" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Estado</label>
                                <input type="text" name="state" class="form-control" value="Estado de México">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">CP</label>
                                <input type="text" name="postal_code" class="form-control">
                            </div>
                        </div>

                        <h5 class="mt-3">Detalles del Servicio</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tipo de Servicio</label>
                                <select name="service_type" class="form-select">
                                    <option value="Doméstico">Doméstico</option>
                                    <option value="Comercial">Comercial</option>
                                    <option value="Industrial">Industrial</option>
                                    <option value="Institucion Publica">Institución Pública</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tipo de Cobro</label>
                                <select name="billing_type" class="form-select">
                                    <option value="Medido">Medido</option>
                                    <option value="Cuota Fija">Cuota Fija</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Guardar Contrato</button>
                            <a href="../clients/view.php?id=<?php echo $client_id; ?>" class="btn btn-secondary ms-2">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
