<?php
session_start();

// --- Konfigurasi Database ---
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "ini_cafe";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Koneksi Database Gagal: " . $conn->connect_error);
}

// Inisialisasi variabel pesan
$status_message = '';
$is_success = true;

// =========================================================
// BAGIAN 1: PROSES PENYIMPANAN KE DATABASE (Saat tombol diklik)
// =========================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'konfirmasi') {
    
    // Pastikan data sesi masih ada sebelum disimpan
    if (isset($_SESSION['order']) && !empty($_SESSION['order']) && isset($_SESSION['total'])) {
        
        $order = $_SESSION['order'];
        $total = $_SESSION['total'];
        
        // 1. Simpan ke tabel 'orders'
        $stmt_order = $conn->prepare("INSERT INTO orders (total, status) VALUES (?, 'Pending')");
        $stmt_order->bind_param("d", $total);
        
        if ($stmt_order->execute()) {
            $order_id = $conn->insert_id; // Ambil ID pesanan yang baru dibuat
            $stmt_order->close();
            
            // 2. Simpan detail item ke tabel 'order_details'
            $stmt_detail = $conn->prepare("INSERT INTO order_details (order_id, nama_menu, harga, quantity) VALUES (?, ?, ?, ?)");
            $success_details = true;
            
            foreach ($order as $item) {
                // Asumsi field di sesi adalah 'name', 'price', 'quantity'
                $stmt_detail->bind_param("isdi", $order_id, $item['name'], $item['price'], $item['quantity']);
                if (!$stmt_detail->execute()) {
                    $success_details = false;
                    break; // Keluar dari loop jika ada error
                }
            }
            $stmt_detail->close();
            
            // 3. Hapus sesi dan set pesan sukses
            if ($success_details) {
                unset($_SESSION['order']);
                unset($_SESSION['total']);
                $status_message = "Konfirmasi pembayaran berhasil dikirim! ID Pesanan Anda: #{$order_id}. Silakan tunggu Kasir memproses.";
            } else {
                $status_message = "Error: Data detail pesanan gagal disimpan.";
                $is_success = false;
            }

        } else {
            $status_message = "Error: Pesanan utama gagal disimpan.";
            $is_success = false;
        }

    } else {
        $status_message = "Error: Keranjang sesi kosong atau tidak valid.";
        $is_success = false;
    }
    
    // Setelah proses selesai, kita akan menampilkan status di halaman yang sama
}

$conn->close();

// =========================================================
// BAGIAN 2: TAMPILAN (Selalu dieksekusi)
// =========================================================

$order = $_SESSION['order'] ?? [];
$total = $_SESSION['total'] ?? 0;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halaman Pembayaran</title>
    <link rel="stylesheet" href="pembayaran-style.css"> 
</head>
<body>
    <h1>Ringkasan Pesanan</h1>

    <?php if ($status_message): ?>
        <div style="text-align: center; margin-bottom: 20px;">
            <p style="font-size: 1.2rem; color: <?php echo $is_success ? 'green' : 'red'; ?>;">
                <?php echo $status_message; ?>
            </p>
            <h2><a href="menu.php">Kembali ke Menu</a></h2>
        </div>
    <?php endif; ?>

    <?php 
    // Tampilkan tabel ringkasan HANYA JIKA keranjang TIDAK kosong
    if (!empty($order) && !$status_message): // Tidak menampilkan ringkasan setelah sukses kirim 
    ?>
        <table border="1">
            <thead>
                <tr>
                    <th>Nama Menu</th>
                    <th>Harga</th>
                    <th>Jumlah</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php
                foreach ($order as $item) { 
                    $itemTotal = $item['price'] * $item['quantity'];
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($item['name']) . "</td>";
                    echo "<td>Rp " . number_format($item['price'], 0, ',', '.') . "</td>";
                    echo "<td>" . htmlspecialchars($item['quantity']) . "</td>";
                    echo "<td>Rp " . number_format($itemTotal, 0, ',', '.') . "</td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
        <h2>Total Pembayaran: Rp <?php echo number_format($total, 0, ',', '.'); ?></h2>

        <form action="pembayaran.php" method="post" style="text-align: center; margin-top: 20px;">
            <input type="hidden" name="action" value="konfirmasi">
            <button type="submit" style="padding: 15px 30px; font-size: 1.2rem; background-color: #5bc0de; color: white; border: none; border-radius: 5px;">
                Konfirmasi Pembayaran
            </button>
        </form>

        <h2><a href="menu.php">Kembali ke Menu</a></h2>
    <?php elseif (empty($order) && !$status_message): ?>
        <p style="text-align: center; color: red;">Keranjang pesanan Anda kosong. Silakan kembali ke menu.</p>
        <h2><a href="menu.php">Kembali ke Menu</a></h2>
    <?php endif; ?>
</body>
</html>