<?php
// Mulai session
session_start();

// Koneksi ke database
$servername = "localhost"; 
$username = "root"; 
$password = ""; 
$dbname = "ini_cafe"; 

$conn = new mysqli($servername, $username, $password, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Cek apakah form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_input_username = $_POST['username'];
    $user_input_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Cek apakah password dan konfirmasi password cocok
    if ($user_input_password == $confirm_password) {
        
        // Cek apakah username sudah ada
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check_stmt->bind_param("s", $user_input_username);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            $error = "Username sudah terdaftar. Silakan gunakan username lain.";
            $check_stmt->close();
        } else {
            $check_stmt->close();

            // Hash password
            $hashed_password = password_hash($user_input_password, PASSWORD_DEFAULT);
            $role = 'admin'; // Tetapkan role sebagai 'admin'

            // Prepared Statement untuk INSERT (SS = dua string)
            // PASTIKAN TABEL USERS MEMILIKI KOLOM 'role'
            $insert_stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("sss", $user_input_username, $hashed_password, $role); 
            
            if ($insert_stmt->execute()) {
                // Berhasil mendaftar, redirect ke halaman login
                $insert_stmt->close();
                header("Location: login.php?registration=success");
                exit();
            } else {
                // Error saat eksekusi query
                $error = "Terjadi kesalahan saat mendaftar. Silakan coba lagi.";
                $insert_stmt->close();
            }
        }
    } else {
        $error = "Password dan konfirmasi password tidak cocok.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Akun Admin</title>
    <link rel="stylesheet" href="register-style.css"> 
</head>
<body>
    <div class="container">
        <img src="pict/logo.png" alt="Logo Kafe" class="logo" style="width: 80px; margin-bottom: 20px;"> 
        <h1>Daftar Akun Baru (Admin)</h1>

        <?php if (isset($error)): ?>
            <p style="color: red;"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST">
            <label for="username">Username:</label>
            <input type="text" name="username" required>
            <br>
            <label for="password">Password:</label>
            <input type="password" name="password" required>
            <br>
            <label for="confirm_password">Konfirmasi Password:</label>
            <input type="password" name="confirm_password" required>
            <br>
            <button type="submit">Daftar</button>
        </form>

        <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
        <p style="margin-top: 15px;"><a href="index.php">◀ Kembali ke Halaman Utama</a></p>
    </div>
</body>
</html>