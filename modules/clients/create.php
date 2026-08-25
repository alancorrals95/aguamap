<?php
// modules/clients/create.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('create_client');
// Also requires contract permission implicitly or check it
if (!can('create_contract')) {
    die("Necesitas permiso de crear contratos para registrar clientes completos.");
}

$page_title = 'Nuevo Cliente y Contrato';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $rfc = $_POST['rfc'];
    $curp = $_POST['curp'];
    
    // Address fields
    $street = $_POST['street'];
    $number = $_POST['number'];
    $neighborhood = $_POST['neighborhood'];
    $postal_code = $_POST['postal_code'];
    $municipality = $_POST['municipality'];
    $state = $_POST['state'] ?? 'Estado de México';
    $country = $_POST['country'] ?? 'México';

    // Contract fields
    $contract_number_input = $_POST['contract_number']; // Optional
    $sector = $_POST['sector'];
    $service_type = $_POST['service_type'] ?? 'Domestico';
    $billing_type = $_POST['billing_type'] ?? 'Medido';

    if (empty($name) || empty($street) || empty($neighborhood) || empty($municipality) || empty($state)) {
        $error = 'Nombre, Calle, Colonia, Municipio y Estado son obligatorios.';
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Insert Client
            $notes = $_POST['notes'] ?? null;
            $sql = "INSERT INTO clients (name, phone, email, rfc, curp, street, number, neighborhood, postal_code, municipality, state, country, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $phone, $email, $rfc, $curp, $street, $number, $neighborhood, $postal_code, $municipality, $state, $country, $notes]);
            $client_id = $pdo->lastInsertId();

            // 2. Generate/Validate Contract Number
            if (empty($contract_number_input)) {
                // Auto-generate: YYYY-000ID
                $contract_number = date('Y') . '-' . str_pad($client_id, 4, '0', STR_PAD_LEFT);
            } else {
                $contract_number = $contract_number_input;
                // Check duplicate
                $check = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE contract_number = ?");
                $check->execute([$contract_number]);
                if ($check->fetchColumn() > 0) {
                    throw new Exception("El número de contrato '$contract_number' ya existe.");
                }
            }

            // 3. Insert Contract (Use Client Address for Service Address)
            $sql_con = "INSERT INTO contracts (client_id, contract_number, street, neighborhood, municipality, state, postal_code, service_type, billing_type, sector, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'activo')";
            $stmt_con = $pdo->prepare($sql_con);
            $full_street = $street . ' ' . $number; // Combine for contract field usually
            $stmt_con->execute([$client_id, $contract_number, $full_street, $neighborhood, $municipality, $state, $postal_code, $service_type, $billing_type, $sector]);
            $contract_id = $pdo->lastInsertId();

            $pdo->commit();
            
            header("Location: view.php?id=$client_id");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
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
            <h2 class="mb-4">Nuevo Cliente</h2>
            
            <div class="card card-dashboard">
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Nombre Completo <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Teléfono</label>
                                <input type="text" name="phone" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">RFC</label>
                                <input type="text" name="rfc" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">CURP</label>
                                <input type="text" name="curp" class="form-control">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Notas / Observaciones <small class="text-muted">(Opcional)</small></label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Información adicional sobre el cliente..."></textarea>
                        </div>

                        <h5 class="mt-4 mb-3 text-muted border-bottom pb-2">Dirección</h5>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Calle <span class="text-danger">*</span></label>
                                <input type="text" name="street" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Número <span class="text-danger">*</span></label>
                                <input type="text" name="number" class="form-control" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Colonia <span class="text-danger">*</span></label>
                                <input type="text" name="neighborhood" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Código Postal <span class="text-danger">*</span></label>
                                <input type="text" name="postal_code" class="form-control" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Municipio <span class="text-danger">*</span></label>
                                <input type="text" name="municipality" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Estado <span class="text-danger">*</span></label>
                                <input type="text" name="state" class="form-control" value="Estado de México" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">País</label>
                                <input type="text" name="country" class="form-control" value="México" readonly>
                            </div>
                        </div>

                        <h5 class="mt-4 mb-3 text-muted border-bottom pb-2">Datos del Contrato Inicial</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Número de Contrato <small class="text-muted">(Opcional - Automático si se deja vacío)</small></label>
                                <input type="text" name="contract_number" class="form-control" placeholder="Ej. 2026-0001 (Dejar vacío para auto-generar)">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Sector</label>
                                <input type="text" name="sector" class="form-control" placeholder="Ej. Sector Centro">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tipo de Servicio</label>
                                <select name="service_type" class="form-select">
                                    <option value="Domestico" selected>Doméstico</option>
                                    <option value="Comercial">Comercial</option>
                                    <option value="Industrial">Industrial</option>
                                    <option value="Institucion Publica">Institución Pública</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tipo de Cobro</label>
                                <select name="billing_type" class="form-select">
                                    <option value="Medido" selected>Medido</option>
                                    <option value="Cuota Fija">Cuota Fija</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Guardar Cliente y Generar Contrato</button>
                            <a href="index.php" class="btn btn-secondary ms-2">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
