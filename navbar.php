<?php
// Cek apakah sesi sudah dimulai
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 1. Tentukan Role dan Halaman Saat Ini
$is_admin = (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin');
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>INI_CAFE</title>
    <link rel="stylesheet" href="navbar-styles.css"> </head>
<body>

<nav class="navbar">
    <div class="navbar-left">
        <a href="index.php" style="text-decoration: none; color: inherit; display: flex; align-items: center;">
            <img src="pict/logo.png" alt="Logo Sunshine Cafe" class="logo"> <span class="logo-text">INI_CAFE</span>
        </a>
    </div>

    <div class="navbar-center">
        <ul>
            
            <?php if ($is_admin): ?>
                <?php if ($current_page === 'admin.php'): ?>
                    <li><a href="menu.php">Menu</a></li>
                <?php else: ?>
                    <li><a href="admin.php">Dashboard</a></li>
                <?php endif; ?>
            <?php endif; ?>
             
            <?php if (!isset($_SESSION['user'])): ?>
                <li><a href="login.php">Login</a></li>
            <?php else: ?>
                <li><a href="logout.php">Logout</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

</body>
</html>