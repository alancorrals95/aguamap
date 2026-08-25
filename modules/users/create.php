<?php
// modules/users/create.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('manage_settings');

$page_title = 'Nuevo Usuario';
$error = '';

// Fetch Cash Registers for dropdown
$cajas = $pdo->query("SELECT * FROM cash_registers WHERE active = 1")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $full_name = trim($_POST['full_name']);
    $role = $_POST['role'];
    $default_cash_register_id = !empty($_POST['default_cash_register_id']) ? $_POST['default_cash_register_id'] : null;

    if (empty($username) || empty($password) || empty($full_name)) {
        $error = 'Usuario, Contraseña y Nombre son obligatorios.';
    } else {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'El nombre de usuario ya existe.';
        } else {
            try {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (username, password_hash, full_name, role, default_cash_register_id, active) VALUES (?, ?, ?, ?, ?, 1)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$username, $password_hash, $full_name, $role, $default_cash_register_id]);
                
                header("Location: index.php");
                exit;
            } catch (PDOException $e) {
                $error = 'Error al crear usuario: ' . $e->getMessage();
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
            <h2 class="mb-4">Nuevo Usuario</h2>
            
            <div class="card card-dashboard">
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre de Usuario (Login) <span class="text-danger">*</span></label>
                                <input type="text" name="username" class="form-control" required autocomplete="off">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contraseña <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" required autocomplete="new-password">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nombre Completo <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Rol <span class="text-danger">*</span></label>
                                <select name="role" class="form-select" required>
                                    <option value="cobranza">Cobranza (Cajero)</option>
                                    <option value="supervisor">Supervisor</option>
                                    <option value="admin">Administrador</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Caja Asignada</label>
                                <select name="default_cash_register_id" class="form-select">
                                    <option value="">-- Ninguna --</option>
                                    <?php foreach ($cajas as $caja): ?>
                                        <option value="<?php echo $caja['id']; ?>"><?php echo htmlspecialchars($caja['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">La caja que abrirá por defecto al cobrar.</small>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Crear Usuario</button>
                            <a href="index.php" class="btn btn-secondary ms-2">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
