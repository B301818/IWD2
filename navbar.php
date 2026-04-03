<?php
// navbar.php — navigation bar included on every authenticated page
$is_guest    = isset($_SESSION['is_guest']) && $_SESSION['is_guest'];
$is_loggedin = isset($_SESSION['account_loggedin']);

// Detect current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
function nav_active($page) {
    global $current_page;
    return ($current_page === $page) ? 'active' : '';
}
?>
<div class="navbar">
    <div class="nav-left">
        <span class="nav-logo">PCT</span>
        <a href="home.php" class="<?= nav_active('home.php') ?>">Run Pipeline</a>
        <a href="example.php" class="<?= nav_active('example.php') ?>">Example</a>
        <a href="history.php" class="<?= nav_active('history.php') ?>">My History</a>
        <a href="help.php" class="<?= nav_active('help.php') ?>">Help</a>
        <a href="about.php" class="<?= nav_active('about.php') ?>">About</a>
        <a href="credits.php" class="<?= nav_active('credits.php') ?>">Credits</a>
    </div>
    <div class="nav-right">
        <a href="https://github.com/YOUR_USERNAME/YOUR_REPO" target="_blank" class="nav-github">
            <svg viewBox="0 0 16 16"><path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8z"/></svg>
            GitHub
        </a>

        <?php if ($is_loggedin): ?>
            <span><?= htmlspecialchars($_SESSION['username']) ?></span>
            <a href="logout.php">Logout</a>
        <?php elseif ($is_guest): ?>
            <span>Guest</span>
            <a href="index.php?logged_out=1&form=register">Register</a>
            <a href="index.php?logged_out=1&form=login">Login</a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="index.php?form=register">Register</a>
            <a href="index.php?form=login">Login</a>
        <?php endif; ?>
    </div>
</div>
