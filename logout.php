<?php
// logout.php — destroy session and redirect to login
session_start();
session_unset();
session_destroy();
// Clear guest cookie so index.php doesn't auto-redirect back
if (isset($_COOKIE['guest_token'])) {
    setcookie('guest_token', '', time() - 3600, '/');
}
header('Location: index.php?logged_out=1');
exit;
?>
