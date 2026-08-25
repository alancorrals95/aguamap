<?php
// modules/clients/import.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('import_csv');

$page_title = 'Importar Padrón CSV';
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    
    if (is_uploaded_file($file)) {
        $handle = fopen($file, "r");
        $header = fgetcsv($handle); // Skip header or check it
        
        // Expected header: contract_number,name,phone,street,neighborhood,municipality,state,postal_code,rfc,curp,service_type,billing_type,sector,status
        
        $stats = ['inserted' => 0, 'updated' => 0, 'errors' => 0];
        $row_num = 1;

        $pdo->beginTransaction();
        try {
            while (($data = fgetcsv($handle)) !== FALSE) {
                $row_num++;
                // Basic validation: need at least contract_number and name
                if (empty($data[0]) || empty($data[1])) {
                    $stats['errors']++;
                    continue;
                }

                $contract_number = $data[0];
                $name = $data[1];
                $phone = $data[2] ?? '';
                $street = $data[3] ?? '';
                $neighborhood = $data[4] ?? '';
                $municipality = $data[5] ?? '';
                $state = $data[6] ?? 'Estado de México';
                $postal_code = $data[7] ?? '';
                $rfc = $data[8] ?? '';
                $curp = $data[9] ?? '';
                $service_type = $data[10] ?? 'Domestico';
                $billing_type = $data[11] ?? 'Medido';
                $sector = $data[12] ?? '';
                $status = strtolower($data[13] ?? 'activo');

                // 1. Find or Create Client
                // Loose matching by Name? Or assume new?
                // For simplicity in bulk import, if we are doing upsert by contract, distinct clients might be tricky.
                // Strategy: Try to find client by name AND phone/rfc?
                // Let's just create a new client if the contract doesn't exist, or update the existing client linked to the contract.
                
                // Check if contract exists
                $stmt = $pdo->prepare("SELECT id, client_id FROM contracts WHERE contract_number = ?");
                $stmt->execute([$contract_number]);
                $existing_contract = $stmt->fetch();

                if ($existing_contract) {
                    // Update Contract
                    $upd_con = $pdo->prepare("UPDATE contracts SET street=?, neighborhood=?, municipality=?, state=?, postal_code=?, service_type=?, billing_type=?, sector=?, status=? WHERE id=?");
                    $upd_con->execute([$street, $neighborhood, $municipality, $state, $postal_code, $service_type, $billing_type, $sector, $status, $existing_contract['id']]);
                    
                    // Update Client
                    $upd_cli = $pdo->prepare("UPDATE clients SET name=?, phone=?, rfc=?, curp=? WHERE id=?");
                    $upd_cli->execute([$name, $phone, $rfc, $curp, $existing_contract['client_id']]);
                    
                    $stats['updated']++;
                } else {
                    // Insert Client
                    $ins_cli = $pdo->prepare("INSERT INTO clients (name, phone, rfc, curp) VALUES (?, ?, ?, ?)");
                    $ins_cli->execute([$name, $phone, $rfc, $curp]);
                    $client_id = $pdo->lastInsertId();

                    // Insert Contract
                    $ins_con = $pdo->prepare("INSERT INTO contracts (client_id, contract_number, street, neighborhood, municipality, state, postal_code, service_type, billing_type, sector, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins_con->execute([$client_id, $contract_number, $street, $neighborhood, $municipality, $state, $postal_code, $service_type, $billing_type, $sector, $status]);
                    
                    $stats['inserted']++;
                }
            }
            $pdo->commit();
            $message = "Importación completada. Insertados: {$stats['inserted']}, Actualizados: {$stats['updated']}, Errores/Omitidos: {$stats['errors']}.";
            $message_type = "success";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error crítico en la importación: " . $e->getMessage();
            $message_type = "danger";
        }
        fclose($handle);
    } else {
        $message = "Error al subir el archivo.";
        $message_type = "danger";
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <h2 class="mb-4">Importar Padrón (CSV)</h2>
            
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="card card-dashboard">
                <div class="card-body">
                    <p class="text-muted">El archivo CSV debe tener el siguiente encabezado y orden:</p>
                    <pre class="bg-light p-2 border rounded">contract_number,name,phone,street,neighborhood,municipality,state,postal_code,rfc,curp,service_type,billing_type,sector,status</pre>
                    
                    <form method="POST" enctype="multipart/form-data" class="mt-4">
                        <div class="mb-3">
                            <label class="form-label">Seleccionar Archivo CSV</label>
                            <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-upload me-2"></i>Importar</button>
                    </form>
                </div>
            </div>
            
            <div class="alert alert-info mt-4">
                <strong>Nota:</strong> Si el número de contrato ya existe, se actualizarán los datos del contrato y del cliente asociado. Si no existe, se creará un nuevo cliente y contrato.
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
