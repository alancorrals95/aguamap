<?php
// modules/settings/system_tools.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('manage_settings');

// Only admin role can access this page
$current_user = current_user();
if ($current_user['role'] !== 'admin') {
    die("Acceso denegado. Solo administradores pueden acceder a esta página.");
}

$page_title = 'Herramientas del Sistema';
$message = '';
$message_type = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'factory_reset') {
        // Verify confirmation
        $confirmation = $_POST['confirmation'] ?? '';
        if ($confirmation !== 'RESET') {
            $message = 'Confirmación incorrecta. Debes escribir exactamente "RESET".';
            $message_type = 'danger';
        } else {
            try {
                // Disable foreign key checks
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
                
                // Truncate all tables
                $tables = ['charges', 'payments', 'contracts', 'clients', 'receipt_sequences'];
                foreach ($tables as $table) {
                    $pdo->exec("TRUNCATE TABLE `$table`");
                }
                
                // Re-enable foreign key checks
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
                
                $message = 'Sistema reseteado exitosamente. Todos los datos de clientes, contratos, cargos y pagos han sido eliminados.';
                $message_type = 'success';
            } catch (PDOException $e) {
                $message = 'Error al resetear el sistema: ' . $e->getMessage();
                $message_type = 'danger';
            }
        }
    } elseif ($action === 'import_demo') {
        try {
            $demo_sql = file_get_contents(__DIR__ . '/../../database/demo_data.sql');
            if (!$demo_sql) {
                throw new Exception("No se pudo leer el archivo demo_data.sql");
            }
            
            // Execute demo data SQL
            $statements = array_filter(array_map('trim', explode(';', $demo_sql)));
            $count = 0;
            foreach ($statements as $statement) {
                if (!empty($statement)) {
                    $pdo->exec($statement);
                    $count++;
                }
            }
            
            $message = "Datos de demostración importados exitosamente. Se ejecutaron $count sentencias SQL.";
            $message_type = 'success';
        } catch (Exception $e) {
            $message = 'Error al importar datos demo: ' . $e->getMessage();
            $message_type = 'danger';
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
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-tools me-2"></i>Herramientas del Sistema</h2>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Volver
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Zona de Peligro:</strong> Las acciones en esta página son irreversibles y pueden eliminar datos permanentemente.
            </div>

            <div class="row">
                <!-- Import Demo Data -->
                <div class="col-md-6 mb-4">
                    <div class="card card-dashboard h-100">
                        <div class="card-header bg-info text-white fw-bold">
                            <i class="fas fa-database me-2"></i>Importar Datos Demo
                        </div>
                        <div class="card-body">
                            <p>Importa 15 clientes de demostración con sus contratos y algunos cargos pendientes.</p>
                            <ul class="text-muted small mb-3">
                                <li>15 clientes con datos ficticios</li>
                                <li>15 contratos asociados</li>
                                <li>Algunos cargos pendientes de ejemplo</li>
                            </ul>
                            <form method="POST" onsubmit="return confirm('¿Seguro que deseas importar los datos demo? Esto agregará 15 clientes nuevos.');">
                                <input type="hidden" name="action" value="import_demo">
                                <button type="submit" class="btn btn-info w-100">
                                    <i class="fas fa-download me-2"></i>Importar Datos Demo
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Factory Reset -->
                <div class="col-md-6 mb-4">
                    <div class="card card-dashboard h-100 border-danger">
                        <div class="card-header bg-danger text-white fw-bold">
                            <i class="fas fa-exclamation-triangle me-2"></i>Reset de Fábrica
                        </div>
                        <div class="card-body">
                            <p class="text-danger fw-bold">⚠️ PELIGRO: Esta acción eliminará TODOS los datos:</p>
                            <ul class="text-muted small mb-3">
                                <li>Todos los clientes</li>
                                <li>Todos los contratos</li>
                                <li>Todos los cargos y pagos</li>
                                <li>Historial completo del sistema</li>
                            </ul>
                            <p class="small"><strong>NO se eliminarán:</strong> Usuarios, Cajas, Configuración</p>
                            
                            <button type="button" class="btn btn-danger w-100" data-bs-toggle="modal" data-bs-target="#resetModal">
                                <i class="fas fa-trash-alt me-2"></i>Resetear Sistema
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reset Confirmation Modal -->
<div class="modal fade" id="resetModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="action" value="factory_reset">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i>Confirmar Reset de Fábrica</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger mb-3">
                    <strong>ADVERTENCIA FINAL:</strong> Esta acción eliminará permanentemente todos los clientes, contratos, cargos y pagos del sistema. Esta acción NO se puede deshacer.
                </div>
                <p>Para confirmar, escribe la palabra <code>RESET</code> en el campo de abajo:</p>
                <input type="text" name="confirmation" class="form-control" placeholder="Escribe RESET aquí" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger">Confirmar Reset</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
