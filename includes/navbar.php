<?php
$current_user = current_user();

// Fetch Cash Register Name if assigned
$cr_name = '';
if (isset($current_user['default_cash_register_id'])) {
    global $pdo;
    if (isset($pdo)) {
        $stmt = $pdo->prepare("SELECT name FROM cash_registers WHERE id = ?");
        $stmt->execute([$current_user['default_cash_register_id']]);
        $cr = $stmt->fetch();
        $cr_name = $cr ? $cr['name'] : 'Sin Caja';
    }
}
?>
<nav class="navbar navbar-expand-lg main-navbar sticky-top px-4 py-3">
    <div class="container-fluid p-0 d-flex justify-content-between align-items-center w-100">
        <button type="button" id="sidebarCollapse" class="btn navbar-btn">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="d-flex align-items-center gap-3">
            
            <?php if (can('register_payment')): ?>
                <a href="<?php echo APP_URL; ?>/modules/payments/quick_pay.php" class="btn btn-warning fw-bold d-none d-md-inline-block rounded-pill px-3 shadow-sm h-100 d-flex align-items-center">
                    <i class="fas fa-bolt me-2"></i>Cobro Rápido
                </a>
            <?php endif; ?>

            <?php if ($cr_name): ?>
                <span class="badge bg-light text-dark border px-3 py-2 rounded-pill d-none d-md-inline-block h-100 d-flex align-items-center">
                    <i class="fas fa-cash-register me-2 text-muted"></i> <?php echo htmlspecialchars($cr_name); ?>
                </span>
            <?php endif; ?>

            <div class="dropdown">
                <a class="nav-link dropdown-toggle text-dark d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                        <?php echo strtoupper(substr($current_user['full_name'], 0, 1)); ?>
                    </div>
                    <span class="d-none d-md-block fw-medium"><?php echo htmlspecialchars($current_user['full_name']); ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-3 mt-2">
                    <li class="px-3 py-2 text-muted small text-uppercase fw-bold"><?php echo ucfirst($current_user['role']); ?></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item py-2" href="<?php echo APP_URL; ?>/modules/profile/change_password.php"><i class="fas fa-key me-2 text-muted"></i>Cambiar Contraseña</a></li>
                    <?php if (can('manage_settings')): ?>
                        <li><a class="dropdown-item py-2" href="<?php echo APP_URL; ?>/modules/settings/index.php"><i class="fas fa-cog me-2 text-muted"></i>Configuración</a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger py-2" href="<?php echo APP_URL; ?>/modules/auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>
