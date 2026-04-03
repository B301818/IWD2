<?php
// authenticate.php — handles login form POST
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    $_SESSION['flash_error'] = 'Please enter both username and password.';
    header('Location: index.php?logged_out=1&form=login');
    exit;
}

// Look up user
$stmt = $con->prepare("SELECT user_id, username, password_hash FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password_hash'])) {
    $_SESSION['flash_error'] = 'Invalid username or password.';
    header('Location: index.php?logged_out=1&form=login');
    exit;
}

// Set session
$_SESSION['account_loggedin'] = true;
$_SESSION['user_id']          = $user['user_id'];
$_SESSION['username']         = $user['username'];
unset($_SESSION['is_guest'], $_SESSION['guest_token']);

// Migrate any guest jobs from this browser to the logged-in account
$guest_token = $_COOKIE['guest_token'] ?? null;
if ($guest_token) {
    $stmt = $con->prepare("UPDATE job SET user_id = ?, guest_token = NULL WHERE guest_token = ? AND user_id IS NULL");
    $stmt->execute([$user['user_id'], $guest_token]);
    // Clear guest cookie
    setcookie('guest_token', '', time() - 3600, '/');
}

header('Location: home.php');
exit;
?>
