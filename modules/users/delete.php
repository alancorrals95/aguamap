<?php
// modules/users/delete.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('manage_settings');

$id = $_GET['id'] ?? 0;

if ($id == $_SESSION['user_id']) {
    die("No puedes eliminarte a ti mismo.");
}

// Hard delete if possible, otherwise soft delete
// Check if user has payments
$check = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE user_id = ?");
$check->execute([$id]);
$count = $check->fetchColumn();

if ($count > 0) {
    // Has history: Soft Delete
    $stmt = $pdo->prepare("UPDATE users SET active = 0 WHERE id = ?");
    $stmt->execute([$id]);
} else {
    // Clean: Hard Delete
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);
}

header("Location: index.php");
exit;
