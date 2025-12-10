<?php
// Wajib ada untuk penanganan sesi (login/role)
session_start(); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Index</title>
    <link rel="stylesheet" href="index-style.css">
</head>
<body>
    <div class="container">
        <div class="header-logo">
            <img src="pict/logo.png" alt="Logo Kafe Digital" style="width: 100px; height: auto; margin-bottom: 20px;">
        </div>
        <h1>Selamat Datang di INI_CAFE</h1>
        <p>Klik lanjutkan untuk melihat menu.</p>
        <div class="button-group">
            <a href="menu.php">
                <button>Lanjutkan</button>
            </a>
        </div>
    </div>
</body>
</html>
