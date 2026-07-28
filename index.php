<?php
/**
 * Smart AI Library Management System
 * Main Entry Point
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/auth.php';

// Check if user is logged in
if (is_logged_in()) {
    // Redirect to dashboard
    header('Location: ' . APP_URL . '/views/dashboard/index.php');
    exit;
} else {
    // Redirect to login
    header('Location: ' . APP_URL . '/views/auth/login.php');
    exit;
}