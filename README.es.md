# AguaMap v1.0 - Sistema de Gestión de Agua Potable

**Sistema completo de gestión de cobro de servicios de agua potable y alcantarillado.**

[English](README.md) · [Español](README.es.md)

---

## 📋 Características

- ✅ **Gestión de Clientes** - CRUD completo con notas y búsqueda
- ✅ **Gestión de Contratos** - Múltiples contratos por cliente
- ✅ **Facturación y Cargos** - Generación automática de períodos
- ✅ **Cobro Rápido** - Interfaz optimizada para pagos
- ✅ **Reportes Avanzados** - Deudores, cortes de caja, ingresos
- ✅ **Multi-Caja** - Soporte para múltiples puntos de cobro
- ✅ **Multi-Usuario** - Roles: Admin, Supervisor, Cobranza
- ✅ **Seguridad** - CSRF, Rate limiting, Session fingerprinting
- ✅ **Datos Demo** - 15 clientes de prueba incluidos

---

## 🚀 Instalación

### Requisitos del Servidor

- **PHP** >= 8.0
- **MySQL / MariaDB** >= 10.3
- **Apache** con mod_rewrite habilitado
- **Extensiones PHP**: PDO, pdo_mysql, mbstring

### Pasos de Instalación

1. **Crear Base de Datos**
   ```sql
   CREATE DATABASE aguamap_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. **Subir Archivos**
   - Sube todos los archivos al servidor
   - Asegúrate de incluir el archivo `.htaccess`

3. **Permisos**
   ```bash
   chmod 755 -R ./
   mkdir logs
   chmod 777 logs
   ```

4. **Ejecutar Instalador**
   - Navega a: `http://tu-dominio.com/install.php`
   - Completa el formulario:
     - Datos de conexión a BD
     - Nombre de tu empresa
     - Usuario administrador
     - (Opcional) Importar datos demo

5. **Eliminar Instalador**
   ```bash
   rm install.php install_process.php
   ```

6. **¡Listo!**
   - Accede a: `http://tu-dominio.com`
   - Login con tus credenciales de admin

---

## 🔐 Seguridad

Este sistema incluye múltiples capas de seguridad:

- 🛡️ **Anti SQL Injection** - Prepared statements
- 🛡️ **Anti XSS** - Output sanitization + CSP headers
- 🛡️ **CSRF Protection** - Token system
- 🛡️ **Rate Limiting** - Límite de intentos de login
- 🛡️ **Session Security** - Fingerprinting & hijacking detection
- 🛡️ **.htaccess Protection** - Bloqueo de archivos sensibles

**Importante para Producción:**
1. Usa **HTTPS** (SSL/TLS)
2. Cambia `display_errors = 0` en `config.php`
3. Revisa `SECURITY.md` para el checklist completo

---

## 📁 Estructura del Proyecto

```
AguaMap/
├── config/              # Configuración
├── database/            # SQL schema y demo data
├── includes/            # Archivos comunes (auth, db, security)
├── modules/             # Módulos principales
│   ├── auth/           # Login/Logout
│   ├── clients/        # Gestión de clientes
│   ├── contracts/      # Gestión de contratos
│   ├── payments/       # Cobros y pagos
│   ├── reports/        # Reportes
│   ├── settings/       # Configuración y admin
│   └── users/          # Gestión de usuarios
├── assets/             # CSS/JS/Imágenes
├── logs/               # Logs de errores
├── .htaccess           # Protección Apache
├── SECURITY.md         # Documentación de seguridad
└── index.php           # Punto de entrada
```

---

## 👥 Roles de Usuario

| Rol | Permisos |
|-----|----------|
| **Admin** | Acceso total, gestión de usuarios, configuración |
| **Supervisor** | Reportes, visualización completa, sin configuración |
| **Cobranza** | Registro de pagos, cobro rápido, clientes básicos |

---

## 💡 Uso Rápido

### Agregar un Cliente Nuevo
1. Menu: **Clientes** > **Nuevo Cliente**
2. Completa los datos básicos + dirección
3. El contrato se creará automáticamente

### Registrar un Pago
1. Menu: **Pagos** > **Cobro Rápido**
2. Busca al cliente por nombre o número
3. Selecciona los cargos pendientes
4. Confirma el pago e imprime recibo

### Ver Deudores
1. Menu: **Reportes** > **Reporte de Deudores**
2. Filtra por fecha o sector
3. Exporta o imprime el listado

### Corte de Caja
1. Menu: **Reportes** > **Corte de Caja**
2. Selecciona el rango de fechas
3. Verifica los totales por método de pago

---

## 🔧 Herramientas de Sistema (Admin)

Accede desde: **Admin** > **Herramientas Sistema**

- **Importar Demo Data** - Carga 15 clientes de prueba
- **Reset de Fábrica** - Borra TODOS los datos (⚠️ irreversible)

---

## 📞 Soporte y Contribución

**Versión:** 1.0.0  
**Fecha de Lanzamiento:** Febrero 2026  
**Licencia:** Propietaria

Para reportar bugs o solicitar funcionalidades, contacta al administrador del sistema.

---

## 📖 Documentación Adicional

- `SECURITY.md` - Guía completa de seguridad
- `database/schema.sql` - Estructura de la base de datos
- `database/demo_data.sql` - Datos de demostración

---

## ⚠️ Importante

1. **Cambia las contraseñas** después de la instalación
2. **Elimina install.php** después de instalar
3. **Configura backups automáticos** de la base de datos
4. **Usa HTTPS** en producción
5. **Mantén PHP actualizado**

---

**¡Gracias por usar AguaMap!** 💧
