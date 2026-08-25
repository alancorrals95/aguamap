<?php
// includes/security.php - Security utilities

/**
 * Generate CSRF Token
 */
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF Token
 */
function validate_csrf_token($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF Token Input Field
 */
function csrf_field() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Require CSRF Token Validation
 */
function require_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!validate_csrf_token($token)) {
            http_response_code(403);
            die('Error de validación de seguridad. Por favor, recarga la página e intenta nuevamente.');
        }
    }
}

/**
 * Sanitize input string
 */
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    return $data;
}

/**
 * Validate email
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Rate Limiting for Login Attempts
 */
function check_login_attempts($username) {
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    
    // Clean old attempts (older than 15 minutes)
    $current_time = time();
    $_SESSION['login_attempts'] = array_filter(
        $_SESSION['login_attempts'],
        fn($timestamp) => ($current_time - $timestamp) < 900
    );
    
    // Count attempts for this username
    $username_key = md5($username);
    $attempts = $_SESSION['login_attempts'][$username_key] ?? [];
    
    if (count($attempts) >= 5) {
        $last_attempt = max($attempts);
        $wait_time = 900 - ($current_time - $last_attempt);
        if ($wait_time > 0) {
            return [
                'allowed' => false,
                'message' => "Demasiados intentos fallidos. Espera " . ceil($wait_time / 60) . " minutos."
            ];
        }
    }
    
    return ['allowed' => true];
}

/**
 * Record failed login attempt
 */
function record_login_attempt($username) {
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    
    $username_key = md5($username);
    if (!isset($_SESSION['login_attempts'][$username_key])) {
        $_SESSION['login_attempts'][$username_key] = [];
    }
    
    $_SESSION['login_attempts'][$username_key][] = time();
}

/**
 * Clear login attempts (on successful login)
 */
function clear_login_attempts($username) {
    if (isset($_SESSION['login_attempts'])) {
        $username_key = md5($username);
        unset($_SESSION['login_attempts'][$username_key]);
    }
}

/**
 * Set Security Headers
 */
function set_security_headers() {
    // Prevent clickjacking
    header('X-Frame-Options: DENY');
    
    // XSS Protection
    header('X-XSS-Protection: 1; mode=block');
    
    // Prevent MIME sniffing
    header('X-Content-Type-Options: nosniff');
    
    // Referrer Policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Content Security Policy
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com; img-src 'self' data: https:;");
    
    // HSTS (Strict Transport Security) - Only enable if using HTTPS
    // header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

/**
 * Validate file upload
 */
function validate_file_upload($file, $allowed_types = ['image/jpeg', 'image/png', 'image/gif'], $max_size = 5242880) {
    $errors = [];
    
    if (!isset($file['error']) || is_array($file['error'])) {
        $errors[] = 'Parámetros de archivo inválidos.';
        return ['valid' => false, 'errors' => $errors];
    }
    
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            $errors[] = 'El archivo excede el tamaño máximo permitido.';
            return ['valid' => false, 'errors' => $errors];
        default:
            $errors[] = 'Error desconocido al subir el archivo.';
            return ['valid' => false, 'errors' => $errors];
    }
    
    if ($file['size'] > $max_size) {
        $errors[] = 'El archivo excede el tamaño máximo de ' . ($max_size / 1048576) . 'MB.';
    }
    
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_type = $finfo->file($file['tmp_name']);
    
    if (!in_array($mime_type, $allowed_types)) {
        $errors[] = 'Tipo de archivo no permitido.';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'mime_type' => $mime_type
    ];
}

/**
 * Generate random string
 */
function generate_random_string($length = 32) {
    return bin2hex(random_bytes($length / 2));
}
