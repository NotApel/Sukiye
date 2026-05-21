<?php
require_once 'db_config.php';

global $conn;

$action = $_POST['action'] ?? '';

switch ($action) {

    case 'login':
        $identifier = trim($_POST['username'] ?? '');
        $password   = $_POST['password'] ?? '';

        if (!$identifier || !$password) {
            setFlash('error', 'Please fill in all fields.');
            header('Location: index.php');
            exit;
        }

        $stmt = $conn->prepare(
            'SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1'
        );
        $stmt->bind_param('ss', $identifier, $identifier);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user['password'])) {
            setFlash('error', 'Invalid username/email or password.');
            header('Location: index.php');
            exit;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'user_id'  => $user['user_id'],
            'fullname' => $user['fullname'],
            'email'    => $user['email'],
            'username' => $user['username'],
            'role'     => $user['role'],
        ];

        setFlash('success', 'Welcome back, ' . explode(' ', $user['fullname'])[0] . '!');
        $redirect = $user['role'] === 'admin' ? 'admin/dashboard.php' : 'Main_page.php';
        header('Location: ' . $redirect);
        exit;

    case 'register':
        $fullname = trim($_POST['fullname'] ?? '');
        $email    = trim($_POST['email']    ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password']      ?? '';
        $confirm  = $_POST['confirm']       ?? '';

        if (!$fullname || !$email || !$username || !$password || !$confirm) {
            setFlash('error', 'All fields are required.');
            header('Location: register.php');
            exit;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('error', 'Invalid email address.');
            header('Location: register.php');
            exit;
        }
        if (strlen($username) < 3) {
            setFlash('error', 'Username must be at least 3 characters.');
            header('Location: register.php');
            exit;
        }
        if ($password !== $confirm) {
            setFlash('error', 'Passwords do not match.');
            header('Location: register.php');
            exit;
        }
        if (!preg_match('/^(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}$/', $password)) {
            setFlash('error', 'Password must be 8+ characters with uppercase, number & special character.');
            header('Location: register.php');
            exit;
        }

        $chk = $conn->prepare('SELECT user_id FROM users WHERE email = ? OR username = ? LIMIT 1');
        $chk->bind_param('ss', $email, $username);
        $chk->execute();
        $chk->store_result();
        if ($chk->num_rows > 0) {
            setFlash('error', 'Username or email already registered.');
            $chk->close();
            header('Location: register.php');
            exit;
        }
        $chk->close();

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $role = 'customer';
        $ins  = $conn->prepare(
            'INSERT INTO users (fullname, email, username, password, role) VALUES (?, ?, ?, ?, ?)'
        );
        $ins->bind_param('sssss', $fullname, $email, $username, $hash, $role);
        $ins->execute();
        $ins->close();

        setFlash('success', 'Account created! You can now sign in.');
        header('Location: index.php');
        exit;

    case 'logout':
        $_SESSION = [];
        session_destroy();
        header('Location: index.php');
        exit;

    default:
        header('Location: index.php');
        exit;
}
?>
