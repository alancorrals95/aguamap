<?php
// install.php - Setup Wizard for AguaMap v1.0

// Check if already installed
if (file_exists(__DIR__ . '/config/config.php')) {
    $config_content = file_get_contents(__DIR__ . '/config/config.php');
    if (strpos($config_content, 'DB_NAME') !== false && strpos($config_content, 'PLACEHOLDER') === false) {
        header('Location: index.php');
        exit;
    }
}

$error = '';
$success = '';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalación - AguaMap v1.0</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .install-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
            overflow: hidden;
        }
        .install-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .install-header h1 {
            font-size: 2rem;
            font-weight: bold;
            margin: 0;
        }
        .install-body {
            padding: 40px;
        }
        .form-label {
            font-weight: 600;
            color: #495057;
        }
        .btn-install {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px 40px;
            font-weight: bold;
            transition: transform 0.2s;
        }
        .btn-install:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        .section-title {
            border-left: 4px solid #667eea;
            padding-left: 12px;
            margin-bottom: 20px;
            font-weight: bold;
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="install-card">
        <div class="install-header">
            <i class="fas fa-water fa-3x mb-3"></i>
            <h1>AguaMap v1.0</h1>
            <p class="mb-0">Sistema de Gestión de Agua Potable</p>
        </div>
        
        <div class="install-body">
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="install_process.php">
                <!-- Database Configuration -->
                <h5 class="section-title">Conexión a Base de Datos</h5>
                <div class="mb-3">
                    <label class="form-label">Host de Base de Datos</label>
                    <input type="text" name="db_host" class="form-control" value="localhost" required>
                    <small class="text-muted">Usualmente "localhost"</small>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Nombre de la Base de Datos</label>
                    <input type="text" name="db_name" class="form-control" placeholder="aguamap_db" required>
                    <small class="text-muted">La base de datos debe existir previamente</small>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Usuario de BD</label>
                        <input type="text" name="db_user" class="form-control" value="root" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contraseña de BD</label>
                        <input type="password" name="db_pass" class="form-control" placeholder="Contraseña">
                    </div>
                </div>
                
                <hr class="my-4">
                
                <!-- Application Settings -->
                <h5 class="section-title">Configuración de la Aplicación</h5>
                <div class="mb-3">
                    <label class="form-label">Nombre de la Empresa / Negocio</label>
                    <input type="text" name="app_name" class="form-control" placeholder="Ej: Agua Potable Municipal" required>
                    <small class="text-muted">Este será el título de la plataforma</small>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">URL de la Aplicación</label>
                    <input type="text" name="app_url" class="form-control" value="<?php echo 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']); ?>" required>
                    <small class="text-muted">La URL donde está instalado el sistema</small>
                </div>
                
                <hr class="my-4">
                
                <!-- Admin User -->
                <h5 class="section-title">Usuario Administrador</h5>
                <div class="mb-3">
                    <label class="form-label">Nombre Completo</label>
                    <input type="text" name="admin_name" class="form-control" placeholder="Administrador del Sistema" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Usuario (Login)</label>
                    <input type="text" name="admin_username" class="form-control" placeholder="admin" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="admin_password" class="form-control" placeholder="Mínimo 6 caracteres" required minlength="6">
                </div>
                
                <hr class="my-4">
                
                <!-- Demo Data -->
                <div class="mb-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="import_demo" id="importDemo" value="1">
                        <label class="form-check-label" for="importDemo">
                            <strong>Importar 15 clientes de demostración</strong>
                            <br><small class="text-muted">Útil para probar el sistema (recomendado para instalación de prueba)</small>
                        </label>
                    </div>
                </div>
                
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg btn-install">
                        <i class="fas fa-rocket me-2"></i>Instalar AguaMap
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
