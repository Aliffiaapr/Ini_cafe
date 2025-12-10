<?php
session_start();

// --- Konfigurasi Database ---
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "ini_cafe";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// =======================================================
// BAGIAN 1: LOGIKA PROSES MENU (SAMA SEPERTI SEBELUMNYA)
// =======================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $success = false; // Flag untuk status operasi

    // --- 1. TAMBAH MENU (ADD) ---
    if (isset($_POST['add_menu'])) {
        $nama = $_POST['nama'];
        $harga = $_POST['harga'];
        $stok = $_POST['stok'];
        $gambar_db = ""; 

        // Logika File Upload
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $target_dir = "pict/"; // Pastikan folder 'pict' ada
            $file_name = basename($_FILES["gambar"]["name"]);
            $target_file = $target_dir . $file_name;
            
            if (move_uploaded_file($_FILES["gambar"]["tmp_name"], $target_file)) {
                $gambar_db = $file_name;
            }
        }
        if (empty($gambar_db)) {
            $gambar_db = ""; 
        }

        $stmt = $conn->prepare("INSERT INTO menu (nama, harga, stok, gambar) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sdis", $nama, $harga, $stok, $gambar_db); 
        $success = $stmt->execute();
        $stmt->close();

    // --- 2. EDIT MENU (UPDATE) ---
    } elseif (isset($_POST['edit_menu'])) {
        $id = $_POST['id'];
        $nama = $_POST['nama'];
        $harga = $_POST['harga'];
        $stok = $_POST['stok'];
        
        $stmt = $conn->prepare("UPDATE menu SET nama=?, harga=?, stok=? WHERE id=?");
        $stmt->bind_param("sdii", $nama, $harga, $stok, $id); 
        $success = $stmt->execute();
        $stmt->close();
        
    // --- 3. HAPUS MENU (DELETE) ---
    } elseif (isset($_POST['delete_menu'])) {
        $id = $_POST['id'];
        
        $stmt = $conn->prepare("DELETE FROM menu WHERE id=?");
        $stmt->bind_param("i", $id);
        $success = $stmt->execute();
        $stmt->close();
    }
    
    // Pola PRG: REDIRECT setelah POST berhasil
    if ($success) {
        header("Location: admin.php?status=success");
    } else {
        header("Location: admin.php?status=error");
    }
    exit(); 
}

// =======================================================
// BAGIAN 2: PENGAMBILAN DATA UNTUK TAMPILAN
// =======================================================

// 1. Ambil data Menu
$menu_query = "SELECT * FROM menu";
$menu_result = $conn->query($menu_query);
$menus = [];
while ($menu_row = $menu_result->fetch_assoc()) {
    $menus[] = $menu_row;
}

// 2. Ambil data Pesanan (Orders) dengan status 'Pending'
$orders_query = "SELECT id, order_date, total FROM orders WHERE status = 'Pending' ORDER BY order_date ASC";
$orders_result = $conn->query($orders_query);
$pending_orders = [];
while ($order_row = $orders_result->fetch_assoc()) {
    $pending_orders[] = $order_row;
}

?>

<?php include 'navbar.php'; ?> 

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="admin-styles.css">
</head>
<body>
    <div class="container">
        <h1>Admin Dashboard</h1>

        <?php 
        // Tangkap status dari URL
        $current_status = $_GET['status'] ?? '';
        $message = '';
        $css_class = ''; 

        if ($current_status == 'success') {
            $message = 'Operasi berhasil!';
            $css_class = 'alert-success'; 
        } elseif ($current_status == 'error') {
            $message = 'Operasi gagal!';
            $css_class = 'alert-error'; 
        } elseif ($current_status == 'completed_order') {
            $message = 'Pesanan #' . ($_GET['id'] ?? '??') . ' telah berhasil diproses dan dicetak!';
            $css_class = 'alert-info';
        }
        
        if (!empty($message)): 
        ?>
            <div class="box <?php echo $css_class; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="box">
            <h2>Pesanan Masuk (Pending)</h2>
            <p>Berikut adalah daftar pesanan yang menunggu proses cetak struk dan penyelesaian.</p>
            
            <?php if (!empty($pending_orders)): ?>
                <table class="order-table" border="1">
                    <thead>
                        <tr>
                            <th>ID Pesanan</th>
                            <th>Total</th>
                            <th>Waktu Pesanan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_orders as $order): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($order['id']); ?></td>
                                <td>Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></td>
                                <td><?php echo date('d M Y H:i:s', strtotime($order['order_date'])); ?></td>
                                <td>
                                    <a href="kasir.php?order_id=<?php echo $order['id']; ?>">
                                        <button>Cetak Struk</button>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Tidak ada pesanan pending saat ini.</p>
            <?php endif; ?>
        </div>
        
        <div class="box">
            <h2>Manajemen Menu</h2>
            <p>Tambahkan, hapus, dan edit menu makanan serta minuman.</p>
        </div>

        <div class="box">
            <h2>Tambah Menu</h2>
            <form method="POST" enctype="multipart/form-data"> 
                <label for="nama">Nama Menu:</label>
                <input type="text" name="nama" required>
                <br>
                <label for="harga">Harga:</label>
                <input type="number" name="harga" required>
                <br>
                <label for="stok">Stok:</label>
                <input type="number" name="stok" required>
                <br>
                <label for="gambar">Upload Gambar:</label>
                <input type="file" name="gambar" accept="image/*" required> 
                <br>
                <button type="submit" name="add_menu">Tambah Menu</button>
            </form>
        </div>

        <div class="box">
            <h2>Daftar Menu</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Nama Menu</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
                <?php
                foreach ($menus as $menu) {
                    echo "<tr>
                            <td>" . $menu['id'] . "</td>
                            <td>" . $menu['nama'] . "</td>
                            <td>Rp " . number_format($menu['harga'], 0, ',', '.') . "</td>
                            <td>" . $menu['stok'] . "</td>
                            <td>
                                <form method='POST' style='display:inline;' onsubmit=\"return confirm('Yakin ingin menghapus menu ini?');\">
                                    <input type='hidden' name='id' value='" . $menu['id'] . "'>
                                    <button type='submit' name='delete_menu' class='delete'>Hapus</button>
                                </form>
                                <button onclick='editMenu(" . json_encode($menu) . ")' class='edit'>Edit</button>
                            </td>
                        </tr>";
                }
                ?>
            </table>
        </div>

        <div class="box">
            <h2>Edit Menu</h2>
            <form id="editForm" method="POST" style="display:none;">
                <input type="hidden" name="id" id="edit_id">
                <label for="edit_nama">Nama Menu:</label>
                <input type="text" name="nama" id="edit_nama" required>
                <br>
                <label for="edit_harga">Harga:</label>
                <input type="number" name="harga" id="edit_harga" required>
                <br>
                <label for="edit_stok">Stok:</label>
                <input type="number" name="stok" id="edit_stok" required>
                <br>
                <button type="submit" name="edit_menu">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <script>
        function editMenu(menu) {
            document.getElementById('edit_id').value = menu.id;
            document.getElementById('edit_nama').value = menu.nama;
            document.getElementById('edit_harga').value = menu.harga;
            document.getElementById('edit_stok').value = menu.stok;
            document.getElementById('editForm').style.display = 'block';
        }
    </script>
</body>
</html>

<?php
$conn->close();
?>