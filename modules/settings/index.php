<?php
// modules/settings/index.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('manage_settings');

$page_title = 'Configuración';
$success_msg = '';
$error_msg = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        $settings_to_update = [
            'enable_billing_periods',
            'enable_charges_module',
            'enable_reports',
            'enable_csv_import_export',
            'enable_dashboard_charts',
            'billing_period_mode'
        ];

        foreach ($settings_to_update as $key) {
            $value = $_POST[$key] ?? '0';
            // Validation for specific keys
            if ($key === 'billing_period_mode' && !in_array($value, ['monthly', 'bimonthly'])) {
                $value = 'monthly';
            }
            // For booleans (checkboxes), if not present in POST, it's 0. But for checkboxes, if present, it's 1.
            // Wait, standard HTML checkboxes send value if checked.
            if ($key !== 'billing_period_mode') {
                $value = isset($_POST[$key]) ? '1' : '0';
            }

            $stmt = $pdo->prepare("UPDATE settings SET setting_value = :value WHERE setting_key = :key");
            $stmt->execute([':value' => $value, ':key' => $key]);
            
            // Insert if not exists (upsert logic could be better but update is fine given seed)
            if ($stmt->rowCount() == 0) {
                 // Check if it exists to verify if it was just no-change update vs missing
                 $check = $pdo->prepare("SELECT 1 FROM settings WHERE setting_key = ?");
                 $check->execute([$key]);
                 if (!$check->fetchColumn()) {
                     $ins = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
                     $ins->execute([$key, $value]);
                 }
            }
        }

        $pdo->commit();
        $success_msg = 'Configuración actualizada correctamente.';
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_msg = 'Error al guardar: ' . $e->getMessage();
    }
}

// Fetch Current Settings
$current_settings = [];
$stmt = $pdo->query("SELECT * FROM settings");
while ($row = $stmt->fetch()) {
    $current_settings[$row['setting_key']] = $row['setting_value'];
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div id="content">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <div class="main-content">
            <h2 class="mb-4"><i class="fas fa-cogs me-2"></i>Configuración del Sistema</h2>

            <?php if ($success_msg): ?>
                <div class="alert alert-success"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            <?php if ($error_msg): ?>
                <div class="alert alert-danger"><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <div class="card card-dashboard">
                <div class="card-body">
                    <form method="POST">
                        <h5 class="card-title mb-3">Funcionalidades Experimentales</h5>
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="enable_dashboard_charts" name="enable_dashboard_charts" value="1" <?php echo ($current_settings['enable_dashboard_charts'] ?? '0') == '1' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="enable_dashboard_charts">Habilitar Gráficas en Dashboard</label>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="enable_reports" name="enable_reports" value="1" <?php echo ($current_settings['enable_reports'] ?? '0') == '1' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="enable_reports">Habilitar Módulo de Reportes</label>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="enable_csv_import_export" name="enable_csv_import_export" value="1" <?php echo ($current_settings['enable_csv_import_export'] ?? '0') == '1' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="enable_csv_import_export">Habilitar Importar/Exportar CSV</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="enable_charges_module" name="enable_charges_module" value="1" <?php echo ($current_settings['enable_charges_module'] ?? '0') == '1' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="enable_charges_module">Habilitar Módulo de Cargos</label>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="enable_billing_periods" name="enable_billing_periods" value="1" <?php echo ($current_settings['enable_billing_periods'] ?? '0') == '1' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="enable_billing_periods">Habilitar Periodos de Facturación</label>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <h5 class="card-title mb-3">Facturación</h5>
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label for="billing_period_mode" class="form-label">Modo de Periodo de Cobro</label>
                                <select class="form-select" id="billing_period_mode" name="billing_period_mode">
                                    <option value="monthly" <?php echo ($current_settings['billing_period_mode'] ?? 'monthly') == 'monthly' ? 'selected' : ''; ?>>Mensual</option>
                                    <option value="bimonthly" <?php echo ($current_settings['billing_period_mode'] ?? '') == 'bimonthly' ? 'selected' : ''; ?>>Bimestral</option>
                                </select>
                                <div class="form-text">Define cómo se generan y visualizan los periodos de cobro.</div>
                            </div>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Guardar Cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
