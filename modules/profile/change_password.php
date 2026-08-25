<?php
// modules/profile/change_password.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';

require_login();

$page_title = 'Cambiar Contraseña';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if (empty($current) || empty($new) || empty($confirm)) {
        $error = 'Todos los campos son obligatorios.';
    } elseif ($new !== $confirm) {
        $error = 'Las contraseñas nuevas no coinciden.';
    } else {
        // Verify current password
        $user_id = $_SESSION['user_id'];
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $hash = $stmt->fetchColumn();

        if (password_verify($current, $hash)) {
            $new_hash = password_hash($new, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            if ($upd->execute([$new_hash, $user_id])) {
                $success = 'Contraseña actualizada correctamente.';
            } else {
                $error = 'Error al actualizar la contraseña.';
            }
        } else {
            $error = 'La contraseña actual es incorrecta.';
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
            <h2 class="mb-4">Cambiar Contraseña</h2>
            
            <div class="card card-dashboard" style="max-width: 600px;">
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Contraseña Actual</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nueva Contraseña</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirmar Nueva Contraseña</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Actualizar Contraseña</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
