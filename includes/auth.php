<?php
/**
 * includes/auth.php
 * Centralized authentication & session security.
 * Include this at the top of every protected page (before any output).
 *
 * Usage:
 *   require_once '../includes/auth.php';   // from modules/
 *   require_once 'includes/auth.php';      // from root (dashboard.php)
 */

// ── 1. Secure session cookie settings (must be set before session_start) ──
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,          // Cookie expires when browser closes
        'path'     => '/',
        'secure'   => false,      // Set to TRUE when running on HTTPS
        'httponly' => true,        // Prevent JavaScript from reading session cookie
        'samesite' => 'Strict',   // Prevent CSRF via cross-site requests
    ]);
    session_start();
}

// ── 2. Check if user is logged in ──
$_DEPTH = (strpos($_SERVER['PHP_SELF'], '/modules/') !== false) ? '../' : '';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $_DEPTH . 'index.php');
    exit();
}

// ── 3. Session timeout — 2 hours of inactivity ──
$_SESSION_TIMEOUT = 7200; // seconds
if (isset($_SESSION['_last_activity']) && (time() - $_SESSION['_last_activity']) > $_SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    header('Location: ' . $_DEPTH . 'index.php?timeout=1');
    exit();
}
$_SESSION['_last_activity'] = time();

// ── 4. Load DB connection ──
require_once $_DEPTH . 'config/db.php';

// ── 5. Shortcut variables ──
$role     = $_SESSION['role']     ?? '';
$username = $_SESSION['username'] ?? '';
$userId   = $_SESSION['user_id']  ?? 0;
