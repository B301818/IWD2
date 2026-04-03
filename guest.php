<?php
// guest.php — sets up a guest session with a cookie token
session_start();

// Generate a random 64-char token
$token = bin2hex(random_bytes(32));

// Store in cookie for 30 days
setcookie('guest_token', $token, time() + (86400 * 30), '/');

// Set session
$_SESSION['is_guest']    = true;
$_SESSION['guest_token'] = $token;

header('Location: home.php');
exit;
?>
