<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['account_loggedin'])) {
    header('Location: home.php');
    exit;
}

if (isset($_COOKIE['guest_token']) && !isset($_GET['logged_out'])) {
    $_SESSION['is_guest']    = true;
    $_SESSION['guest_token'] = $_COOKIE['guest_token'];
    header('Location: home.php');
    exit;
}

$show    = (isset($_GET['form']) && $_GET['form'] === 'register') ? 'register' : 'login';
$error   = $_SESSION['flash_error'] ?? '';
$success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= $show === 'register' ? 'Register' : 'Login' ?> — Protein Conservation Tool</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="login-wrap">
    <h1>Protein Conservation Tool</h1>

    <img src="https://structuralbioinformatician.wordpress.com/wp-content/uploads/2013/03/1ece.gif"
         alt="Rotating protein structure"
         style="display:block;margin:12px auto;max-width:160px;border:none;">

    <?php if ($error): ?>
        <div class="notice" style="border-color:red;background:#fff0f0;"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="notice" style="border-color:green;background:#f0fff0;"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($show === 'login'): ?>

        <h2 style="border:none;margin-bottom:16px;">Login</h2>
        <form action="authenticate.php" method="POST">
            <div class="input-group">
                <label>Username</label>
                <input type="text" name="username" required>
            </div>
            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit">Login</button>
        </form>
        <p>No account? <a href="?form=register">Register</a></p>

        <div class="divider">or</div>

        <form action="guest.php" method="POST">
            <button type="submit" class="btn-ghost" style="width:100%;">Continue as Guest</button>
        </form>
        <p>Guest results are saved to your browser for 30 days.</p>

    <?php else: ?>

        <h2 style="border:none;margin-bottom:16px;">Register</h2>
        <form action="register_handler.php" method="POST">
            <div class="input-group">
                <label>Username</label>
                <input type="text" name="username" required minlength="3">
            </div>
            <div class="input-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" required minlength="6">
            </div>
            <div class="input-group">
                <label>Confirm Password</label>
                <input type="password" name="password_confirm" required>
            </div>
            <button type="submit">Register</button>
        </form>
        <p>Already have an account? <a href="?form=login">Login</a></p>

    <?php endif; ?>
</div>

</body>
</html>
