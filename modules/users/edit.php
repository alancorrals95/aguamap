<?php
// modules/users/edit.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('manage_settings');

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    die("Usuario no encontrado.");
}

$page_title = 'Editar Usuario';
$error = '';
$success = '';

// Fetch Cash Registers
$cajas = $pdo->query("SELECT * FROM cash_registers WHERE active = 1")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $role = $_POST['role'];
    $default_cash_register_id = !empty($_POST['default_cash_register_id']) ? $_POST['default_cash_register_id'] : null;
    $password = $_POST['password'];
    $active = isset($_POST['active']) ? 1 : 0;

    if (empty($full_name)) {
        $error = 'El nombre completo es obligatorio.';
    } else {
        try {
            if (!empty($password)) {
                // Update with password
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET full_name=?, role=?, default_cash_register_id=?, active=?, password_hash=? WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$full_name, $role, $default_cash_register_id, $active, $password_hash, $id]);
            } else {
                // Update without password
                $sql = "UPDATE users SET full_name=?, role=?, default_cash_register_id=?, active=? WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$full_name, $role, $default_cash_register_id, $active, $id]);
            }
            
            $success = "Usuario actualizado correctamente.";
            // Refresh
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            
        } catch (PDOException $e) {
            $error = 'Error al actualizar: ' . $e->getMessage();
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
            <h2 class="mb-4">Editar Usuario: <?php echo htmlspecialchars($user['username']); ?></h2>
            
            <div class="card card-dashboard">
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Rol</label>
                                <select name="role" class="form-select" required>
                                    <option value="cobranza" <?php echo $user['role'] == 'cobranza' ? 'selected' : ''; ?>>Cobranza (Cajero)</option>
                                    <option value="supervisor" <?php echo $user['role'] == 'supervisor' ? 'selected' : ''; ?>>Supervisor</option>
                                    <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Caja Asignada</label>
                                <select name="default_cash_register_id" class="form-select">
                                    <option value="">-- Ninguna --</option>
                                    <?php foreach ($cajas as $caja): ?>
                                        <option value="<?php echo $caja['id']; ?>" <?php echo $user['default_cash_register_id'] == $caja['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($caja['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nueva Contraseña <small class="text-muted">(Dejar en blanco para mantener la actual)</small></label>
                            <input type="password" name="password" class="form-control" autocomplete="new-password">
                        </div>
                        
                        <div class="mb-3 form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="active" id="activeInfo" <?php echo $user['active'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="activeInfo">Usuario Activo</label>
                        </div>

                        <div class="mt-4 d-flex justify-content-between">
                            <div>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Guardar Cambios</button>
                                <a href="index.php" class="btn btn-secondary ms-2">Volver</a>
                            </div>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <a href="delete.php?id=<?php echo $user['id']; ?>" class="btn btn-danger" onclick="return confirm('¿Seguro que desea eliminar este usuario?');"><i class="fas fa-trash me-2"></i>Eliminar</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
