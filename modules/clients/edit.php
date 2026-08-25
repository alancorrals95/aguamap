<?php
// modules/clients/edit.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('edit_client');

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$id]);
$client = $stmt->fetch();

if (!$client) {
    die("Cliente no encontrado.");
}

$page_title = 'Editar Cliente';
$error = '';
$success = '';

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
    $state = $_POST['state'];
    $country = $_POST['country'];

    $notes = $_POST['notes'] ?? null;

    if (empty($name)) {
        $error = 'El nombre es obligatorio.';
    } else {
        try {
            $sql = "UPDATE clients SET name=?, phone=?, email=?, rfc=?, curp=?, street=?, number=?, neighborhood=?, postal_code=?, municipality=?, state=?, country=?, notes=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $phone, $email, $rfc, $curp, $street, $number, $neighborhood, $postal_code, $municipality, $state, $country, $notes, $id]);
            
            header("Location: view.php?id=$id");
            exit;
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
            <h2 class="mb-4">Editar Cliente</h2>
            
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
                            <label class="form-label">Nombre Completo <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($client['name']); ?>" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Teléfono</label>
                                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($client['phone'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($client['email'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">RFC</label>
                                <input type="text" name="rfc" class="form-control" value="<?php echo htmlspecialchars($client['rfc'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">CURP</label>
                                <input type="text" name="curp" class="form-control" value="<?php echo htmlspecialchars($client['curp'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Notas / Observaciones</label>
                            <textarea name="notes" class="form-control" rows="3"><?php echo htmlspecialchars($client['notes'] ?? ''); ?></textarea>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Actualizar Cliente</button>
                            <a href="view.php?id=<?php echo $id; ?>" class="btn btn-secondary ms-2">Volver al Detalle</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
