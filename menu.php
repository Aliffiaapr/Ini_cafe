<?php
// Mulai session
session_start();

// Inisialisasi variabel pengecekan Admin
$is_admin = (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin');

// 1. Tentukan Keranjang Belanja (menggunakan 'order' sesuai tambah_menu.php)
$keranjang = $_SESSION['order'] ?? []; // Gunakan operator Null Coalescing PHP 7+
// Koneksi ke database
$servername = "localhost";
$username = "root"; // ganti dengan username database Anda
$password = ""; // ganti dengan password database Anda
$dbname = "ini_cafe";

$conn = new mysqli($servername, $username, $password, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ambil data menu dari database
$query = "SELECT * FROM menu";
$result = $conn->query($query);

?>

<?php include 'navbar.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Menu</title>
    <link rel="stylesheet" href="menu-style.css"> 
</head>
<body>
    <h1>Daftar Menu</h1>
    <table border="1">
        <thead>
            <tr>
                <th>Gambar</th>
                <th>Nama Menu</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
       <?php
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                
                // 2. Cek Kuantitas di Keranjang
                $menu_id = $row['id'];
                
                // Jika menu_id ada di session keranjang, ambil kuantitasnya, jika tidak, set 0.
                $current_quantity = isset($keranjang[$menu_id]) ? $keranjang[$menu_id]['quantity'] : 0;
                
                // Atur nilai minimum di input:
                // Jika kuantitas saat ini > 0, min harus 1 (untuk mencegah input 0 saat sudah ada item)
                // Jika kuantitas saat ini = 0, min bisa 0 atau 1
                // Kita set min=1 agar customer harus memasukkan minimal 1 saat baru memesan.
                $min_quantity = 0; 

                echo "<tr style='background-color: #FF7F50;'>";
                
                // Kolom 1-4
                echo "<td><img src='pict/" . $row["gambar"] . "' alt='" . $row["nama"] . "' style='width:100px;height:auto;'></td>";
                echo "<td>" . $row["nama"] . "</td>";
                echo "<td>Rp " . number_format($row["harga"], 0, ',', '.') . "</td>";
                echo "<td>" . $row["stok"] . "</td>";

                // KOLOM 5: AKSI (Tombol Tambah ke Keranjang)
                echo "<td>";
                echo "
                    <form action='tambah_menu.php' method='post' style='display:inline;'>
                        <input type='hidden' name='id' value='" . $menu_id . "'>
                        
                        <input type='number' name='quantity' min='" . $min_quantity . "' value='" . $current_quantity . "' style='width: 40px;'>
                        <button type='submit'>Tambah</button>
                    </form>
                ";
                echo "</td>"; 
                
                echo "</tr>";
            }
        } else {
            // colspan diubah menjadi 5
            echo "<tr><td colspan='5'>Tidak ada menu tersedia.</td></tr>";
        }
        ?>
        </tbody>
    </table>
    
    <?php 
    // Tambahkan kondisi tambahan: Tampilkan HANYA jika ada item di keranjang (opsional tapi disarankan)
    if (!$is_admin && !empty($keranjang) && count($keranjang) > 0): ?>
        <div style="text-align: center; margin-top: 20px;">
            <h2>
                <form action="pembayaran.php" method="post" style="display: inline-block;">
                    <button type="submit" 
                            style="padding: 15px 30px; font-size: 1.2rem; background-color: #ff7300ff; color: white; border: none; border-radius: 5px; cursor: pointer;">
                        Bayar
                    </button>
                </form>
            </h2>
        </div>
    <?php endif; ?>
    
</body>
</html>

<?php
$conn->close();
?>