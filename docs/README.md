# AguaMap - Sistema Comercial de Agua Potable

AguaMap es un sistema web integral para la gestión comercial de organismos operadores de agua potable, diseñado para ser ligero, visual y eficiente.

## Requisitos del Sistema
- **Servidor Web**: Apache (con mod_rewrite opcional).
- **PHP**: Versión 8.0 o superior via PDO.
- **Base de Datos**: MariaDB / MySQL.
- **Navegador**: Moderno con soporte para JavaScript.

## Instalación

1. **Base de Datos**
   - Cree una base de datos vacía (ej. `aguamap_db`).
   - Importe el archivo `database/schema.sql` para crear las tablas.
   - Importe el archivo `database/seed.sql` para cargar los datos iniciales.

2. **Configuración**
   - Edite el archivo `config/config.php` y ajuste las credenciales de la base de datos:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'aguamap_db');
     define('DB_USER', 'su_usuario');
     define('DB_PASS', 'su_password');
     ```
   - Verifique que la URL de la aplicación (`APP_URL`) sea correcta.

3. **Acceso Inicial**
   - **Usuario**: `admin`
   - **Contraseña**: `admin123`
   - **Rol**: Administrador (Acceso total)

## Módulos y Funcionalidades

### 1. Tablero de Control (Dashboard)
- Vista rápida de ingresos del mes y del día.
- Contratos activos y cartera vencida.
- Gráficas de rendimiento (si están habilitadas).
- Accesos directos a operaciones comunes.

### 2. Padrón (Clientes y Contratos)
- Gestión completa de clientes y sus contratos.
- Búsqueda avanzada por nombre, contrato, teléfono, RFC.
- **Importación CSV**: Cargue masivamente su padrón desde `Padrón → Importar`.
  - Formato: `contract_number,name,phone,street,neighborhood,municipality,state,postal_code,rfc,curp,service_type,billing_type,sector,status`

### 3. Caja y Cobranza
- **Multicaja**: Soporte para múltiples puntos de cobro con asignación por usuario.
- **Cobro**: Seleccione un contrato, elija los cargos pendientes y procese el pago.
- **Recibos**: Generación de folios oficiales únicos (`AM-YYYY-000001`) imprimibles en formato ticket.

### 4. Administración
- **Usuarios**: Gestión de roles (Admin, Supervisor, Cobranza) y asignación de cajas.
- **Cajas**: Alta y edición de puntos de venta.
- **Configuración**: Active/desactive módulos y funciones (feature flags).

### 5. Reportes
- **Corte de Caja**: Reporte diario detallado por método de pago y cajero.
- **Historial**: Consulta de todos los pagos realizados con filtros por fecha y caja.

## Roles de Usuario
- **Administrador**: Acceso total al sistema.
- **Supervisor**: Gestión del padrón, reportes e importación. No puede borrar ni cambiar configuraciones críticas.
- **Cobranza**: Solo puede realizar cobros, ver estados de cuenta y su propio historial.

## Soporte
Para soporte técnico, contacte al administrador del sistema.
