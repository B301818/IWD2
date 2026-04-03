<?php
// register_handler.php — handles registration form POST
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?form=register');
    exit;
}

$username         = trim($_POST['username'] ?? '');
$email            = trim($_POST['email'] ?? '');
$password         = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';

// Validation
if (strlen($username) < 3) {
    $_SESSION['flash_error'] = 'Username must be at least 3 characters.';
    header('Location: index.php?form=register');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['flash_error'] = 'Please enter a valid email address.';
    header('Location: index.php?form=register');
    exit;
}

if (strlen($password) < 6) {
    $_SESSION['flash_error'] = 'Password must be at least 6 characters.';
    header('Location: index.php?form=register');
    exit;
}

if ($password !== $password_confirm) {
    $_SESSION['flash_error'] = 'Passwords do not match.';
    header('Location: index.php?form=register');
    exit;
}

// Check username not taken
$stmt = $con->prepare("SELECT user_id FROM users WHERE username = ?");
$stmt->execute([$username]);
if ($stmt->fetch()) {
    $_SESSION['flash_error'] = 'Username already taken.';
    header('Location: index.php?form=register');
    exit;
}

// Check email not taken
$stmt = $con->prepare("SELECT user_id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    $_SESSION['flash_error'] = 'Email already registered.';
    header('Location: index.php?form=register');
    exit;
}

// Create user
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $con->prepare("INSERT INTO users (username, password_hash, email) VALUES (?, ?, ?)");
$stmt->execute([$username, $hash, $email]);
$new_user_id = $con->lastInsertId();

// Migrate guest jobs to this new account
$guest_token = $_COOKIE['guest_token'] ?? null;
if ($guest_token) {
    $stmt = $con->prepare("UPDATE job SET user_id = ?, guest_token = NULL WHERE guest_token = ? AND user_id IS NULL");
    $stmt->execute([$new_user_id, $guest_token]);
    setcookie('guest_token', '', time() - 3600, '/');
}

// Log them in
$_SESSION['account_loggedin'] = true;
$_SESSION['user_id']          = $new_user_id;
$_SESSION['username']         = $username;
unset($_SESSION['is_guest'], $_SESSION['guest_token']);

header('Location: home.php');
exit;
?>
