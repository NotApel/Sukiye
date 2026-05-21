<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sukiye_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('<p style="color:red;">Connection failed: ' . $conn->connect_error . '</p>');
}

$conn->set_charset('utf8mb4');

session_set_cookie_params([
    'lifetime' => 3600,
    'path'     => '/',
    'secure'   => false,
    'httponly' => true,
    'samesite' => 'Strict',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function requireLogin(): void {
    if (!currentUser()) {
        $_SESSION['error'] = 'Please log in to continue.';
        header('Location: index.php');
        exit;
    }
}

function requireAdmin(): void {
    $user = currentUser();
    if (!$user || $user['role'] !== 'admin') {
        $_SESSION['error'] = 'Access denied.';
        header('Location: index.php');
        exit;
    }
}

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash_type']    = $type;
    $_SESSION['flash_message'] = $message;
}

function getFlash(): ?array {
    if (!empty($_SESSION['flash_message'])) {
        $flash = [
            'type'    => $_SESSION['flash_type']    ?? 'info',
            'message' => $_SESSION['flash_message'],
        ];
        unset($_SESSION['flash_type'], $_SESSION['flash_message']);
        return $flash;
    }
    return null;
}
?>
