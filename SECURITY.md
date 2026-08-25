# Guía de Seguridad - AguaMap

Esta aplicación ha sido reforzada con múltiples capas de seguridad para proteger contra ataques comunes. A continuación se detallan todas las medidas implementadas:

## 🛡️ Capas de Seguridad Implementadas

### 1. **Protección contra SQL Injection**
- ✅ Uso exclusivo de PDO con prepared statements
- ✅ Todos los queries utilizan binding de parámetros
- ✅ Nunca se concatenan variables directamente en SQL

**Archivo:** Todos los archivos que usan `$pdo->prepare()`

### 2. **Protección contra CSRF (Cross-Site Request Forgery)**
- ✅ Sistema de tokens CSRF implementado
- ✅ Funciones disponibles: `generate_csrf_token()`, `validate_csrf_token()`, `csrf_field()`
- ✅ Uso: Añadir `<?php echo csrf_field(); ?>` en formularios críticos

**Archivos:**
- `includes/security.php` - Funciones CSRF
- Para activar en un formulario: usar `require_csrf()` al inicio del archivo

### 3. **Protección contra XSS (Cross-Site Scripting)**
- ✅ Todos los outputs usan `htmlspecialchars()`
- ✅ Content Security Policy (CSP) headers configurados
- ✅ X-XSS-Protection header activado

**Archivo:** `includes/security.php` - función `set_security_headers()`

### 4. **Rate Limiting (Limitación de Intentos)**
- ✅ Máximo 5 intentos de login fallidos cada 15 minutos
- ✅ Bloqueo temporal automático
- ✅ Limpieza automática de intentos antiguos

**Archivo:** `includes/security.php` - funciones `check_login_attempts()`, `record_login_attempt()`

### 5. **Seguridad de Sesiones**
- ✅ Session fingerprinting (detecta hijacking)
- ✅ Regeneración de session ID en cada login
- ✅ HttpOnly cookies (no accesibles desde JavaScript)
- ✅ Secure cookies (solo HTTPS en producción)
- ✅ SameSite=Strict (protección CSRF adicional)
- ✅ Validación de User-Agent + IP

**Archivos:**
- `includes/auth.php` - Función `login()` y `require_login()`
- `config/config.production.php` - Configuración de sesiones

### 6. **Protección a Nivel de Servidor (.htaccess)**
- ✅ Bloqueo de acceso directo a archivos sensibles (.sql, .config, .bak)
- ✅ Deshabilitación de listado de directorios
- ✅ Límite de tamaño de request (10MB)
- ✅ Headers de seguridad HTTP
- ✅ Deshabilitación de firma del servidor
- ✅ Protección de archivos config.php

**Archivo:** `.htaccess`

### 7. **Headers de Seguridad HTTP**
- ✅ `X-Frame-Options: DENY` - Previene clickjacking
- ✅ `X-XSS-Protection: 1; mode=block` - Protección XSS del navegador
- ✅ `X-Content-Type-Options: nosniff` - Previene MIME sniffing
- ✅ `Referrer-Policy: strict-origin-when-cross-origin`
- ✅ `Content-Security-Policy` - Controla fuentes de contenido
- ⚠️ `Strict-Transport-Security` - Comentado, activar solo con HTTPS

**Archivo:** `includes/security.php` - función `set_security_headers()`

### 8. **Validación y Sanitización de Inputs**
- ✅ Función `sanitize_input()` para limpiar datos
- ✅ Función `validate_email()` para emails
- ✅ Función `validate_file_upload()` para archivos
- ✅ Validación de tipos MIME reales (no solo extensión)

**Archivo:** `includes/security.php`

### 9. **Protección de Contraseñas**
- ✅ Hashing con `password_hash()` (bcrypt)
- ✅ Verificación con `password_verify()`
- ✅ Nunca se almacenan contraseñas en texto plano

**Archivo:** `includes/auth.php`

### 10. **Configuración de Producción**
- ✅ `display_errors` = 0 (errores no visibles al público)
- ✅ Logging de errores a archivo
- ✅ Cookies seguras configuradas
- ✅ Template de configuración separado

**Archivo:** `config/config.production.php`

---

## 📋 Checklist de Despliegue a Producción

Antes de subir a un servidor público, verifica:

### Obligatorio:
- [ ] 1. Renombrar `config/config.production.php` a `config/config.php` y configurar credenciales reales
- [ ] 2. Cambiar todas las contraseñas (DB, admin)
- [ ] 3. Establecer `APP_URL` correcto (con HTTPS)
- [ ] 4. Eliminar o renombrar `install.php` y `install_process.php`
- [ ] 5. Asegurar que el servidor usa HTTPS (SSL/TLS)
- [ ] 6. Verificar que `.htaccess` esté activo (Apache con mod_rewrite)
- [ ] 7. Crear directorio `logs/` con permisos de escritura
- [ ] 8. Configurar backups automáticos de la base de datos

### Recomendado:
- [ ] 9. Activar `Strict-Transport-Security` header (línea 51 en `security.php`)
- [ ] 10. Configurar firewall del servidor (UFW, iptables)
- [ ] 11. Instalar fail2ban para protección adicional
- [ ] 12. Mantener PHP y MariaDB actualizados
- [ ] 13. Crear usuario de BD con permisos mínimos (no usar root)
- [ ] 14. Configurar CSP más restrictivo si es necesario
- [ ] 15. Implementar WebAuthn/2FA para admin (futuro)

---

## 🚨 Notas Importantes

### Sobre CSRF Protection
Por defecto, las funciones CSRF están disponibles pero NO se aplican automáticamente. Para proteger un formulario:

```php
// Al inicio del archivo que procesa el POST
require_once __DIR__ . '/../../includes/security.php';
require_csrf(); // Valida el token

// En el formulario HTML
<form method="POST">
    <?php echo csrf_field(); ?>
    <!-- resto del formulario -->
</form>
```

### Sobre HTTPS
**CRÍTICO:** En producción, SIEMPRE usa HTTPS. Sin HTTPS, las siguientes protecciones se debilitan:
- Cookies seguras
- Strict Transport Security
- Protección contra man-in-the-middle

### Límites del Sistema
Ningún sistema es 100% "inhackeable". Esta configuración protege contra:
- ✅ SQL Injection
- ✅ XSS (Cross-Site Scripting)
- ✅ CSRF (Cross-Site Request Forgery)
- ✅ Session Hijacking
- ✅ Brute Force (login)
- ✅ Clickjacking
- ✅ Directory Traversal
- ✅ MIME Sniffing

**NO protege contra:**
- ❌ Ataques DDoS a gran escala (necesitas Cloudflare u otro CDN)
- ❌ Zero-day exploits en PHP/Apache
- ❌ Acceso físico al servidor
- ❌ Ingeniería social

---

## 🔧 Mantenimiento

### Logs de Seguridad
Revisar periódicamente:
- `logs/php_errors.log` - Errores PHP
- Logs de Apache: `/var/log/apache2/error.log`
- Intentos de login fallidos (en sesión)

### Actualizaciones
- Mantener PHP >= 8.0
- Actualizar librerías (Bootstrap, Font Awesome via CDN, auto-actualizable)
- Revisar dependencias de seguridad mensualmente

### Monitoreo
Considera añadir:
- Alertas de intentos de login fallidos por email
- Logging de acciones administrativas
- Detección de anomalías en tráfico

---

## 📞 Soporte

Si encuentras una vulnerabilidad:
1. NO la publiques públicamente
2. Contacta al administrador del sistema
3. Proporciona detalles para reproducir el problema

---

**Última actualización:** Febrero 2026  
**Versión de Seguridad:** 1.0
