<?php
// index.php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . APP_URL . '/modules/dashboard/index.php');
} else {
    header('Location: ' . APP_URL . '/modules/auth/login.php');
}
exit;
