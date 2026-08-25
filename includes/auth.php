<?php
// includes/auth.php

session_start();
require_once __DIR__ . '/db.php';

function login($username, $password) {
    global $pdo;
    
    // Check rate limiting
    require_once __DIR__ . '/security.php';
    $rate_check = check_login_attempts($username);
    if (!$rate_check['allowed']) {
        return ['success' => false, 'message' => $rate_check['message']];
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username AND active = 1 LIMIT 1");
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        // Regenerate session ID to prevent fixation
        session_regenerate_id(true);
        
        // Clear login attempts
        clear_login_attempts($username);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['default_cash_register_id'] = $user['default_cash_register_id'];
        
        // Add session fingerprint for additional security
        $_SESSION['fingerprint'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] . $_SERVER['REMOTE_ADDR']);
        
        return ['success' => true];
    }
    
    // Record failed attempt
    record_login_attempt($username);
    return ['success' => false, 'message' => 'Usuario o contraseña incorrectos'];
}

function logout() {
    session_unset();
    session_destroy();
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function current_user() {
    if (!is_logged_in()) return null;
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role'],
        'full_name' => $_SESSION['full_name'],
        'default_cash_register_id' => $_SESSION['default_cash_register_id']
    ];
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . APP_URL . '/modules/auth/login.php');
        exit;
    }
    
    // Validate session fingerprint
    if (isset($_SESSION['fingerprint'])) {
        $current_fingerprint = hash('sha256', $_SERVER['HTTP_USER_AGENT'] . $_SERVER['REMOTE_ADDR']);
        if ($_SESSION['fingerprint'] !== $current_fingerprint) {
            // Possible session hijacking
            session_unset();
            session_destroy();
            header('Location: ' . APP_URL . '/modules/auth/login.php');
            exit;
        }
    }
}
