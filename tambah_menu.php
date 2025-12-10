<?php
session_start();
$servername = "localhost";
$username = "root"; // ganti dengan username database Anda
$password = ""; // ganti dengan password database Anda
$dbname = "ini_cafe";

$conn = new mysqli($servername, $username, $password, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Cek apakah form telah disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id']) && isset($_POST['quantity'])) {
    
    $id = $_POST['id'];
    $quantity = max(1, (int)$_POST['quantity']); // Pastikan minimal 1

    // 1. GUNAKAN PREPARED STATEMENT UNTUK KEAMANAN
    $stmt = $conn->prepare("SELECT nama, harga FROM menu WHERE id = ?");
    $stmt->bind_param("i", $id); 
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $menu = $result->fetch_assoc();
        $itemName = $menu['nama'];
        $itemPrice = $menu['harga'];

        // Inisialisasi order
        if (!isset($_SESSION['order'])) {
            $_SESSION['order'] = [];
        }

        // Tambahkan item ke dalam sesi pesanan
        if ($quantity > 0) {
            $_SESSION['order'][$id] = [
                'name' => $itemName,
                'price' => $itemPrice,
                'quantity' => $quantity // <-- GANTI DENGAN KUANTITAS BARU DARI FORM
            ];
        } else {
            // Jika kuantitas dikirim 0 (atau kurang), hapus item dari keranjang
            unset($_SESSION['order'][$id]);
        }

        /* 2. PERBAIKAN LOGIKA TOTAL: HITUNG ULANG SETELAH KERANJANG DIUBAH */
        $_SESSION['total'] = 0;
        foreach ($_SESSION['order'] as $item) {
            $_SESSION['total'] += $item['price'] * $item['quantity'];
        }
        
        $_SESSION['message'] = "Item berhasil ditambahkan: $itemName (Jumlah: $quantity)";
    } else {
        $_SESSION['message'] = "Item tidak ditemukan.";
    }
    $stmt->close();
}

$conn->close();

// === PENTING: BARIS DEBUGGING (ECHO/PRINT_R/EXIT) SUDAH DIHAPUS DI SINI ===

// REDIRECT kembali ke menu setelah pemrosesan
header("Location: menu.php");
exit();
?>