<?php
session_start();

// --- Konfigurasi Database ---
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "ini_cafe";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Koneksi Gagal: " . $conn->connect_error);
}

$order_details = [];
$total_bayar = 0;
$order_id = $_GET['order_id'] ?? null;
$order_date = '';
$data_found = false;
$status_message = '';

// =========================================================
// BAGIAN 1: PROSES UPDATE STATUS PESANAN (Dipicu oleh POST dari form di bawah)
// =========================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id_process'])) {
    $id_to_process = $_POST['order_id_process'];
    
    // 1. Update status pesanan menjadi 'Completed'
    $stmt_update = $conn->prepare("UPDATE orders SET status = 'Completed' WHERE id = ?");
    $stmt_update->bind_param("i", $id_to_process);

    if ($stmt_update->execute()) {
        $status_message = "Pesanan #{$id_to_process} berhasil diselesaikan. Mencetak struk...";
        
        // Simpan ID pesanan di sesi untuk memicu script JS (cetak & redirect)
        $_SESSION['print_and_redirect_id'] = $id_to_process;
        
    } else {
        $status_message = "Error saat update status pesanan.";
    }
    $stmt_update->close();
    
    // Set order_id agar tampilan tetap bisa memuat detail struk sebelum redirect
    $order_id = $id_to_process; 
}


// =========================================================
// BAGIAN 2: PENGAMBILAN DATA STRUK (Saat diakses via GET/setelah POST)
// =========================================================
if ($order_id) {
    
    // 1. Ambil data pesanan utama (untuk mendapatkan total dan tanggal)
    $stmt_order = $conn->prepare("SELECT total, order_date FROM orders WHERE id = ?");
    $stmt_order->bind_param("i", $order_id);
    $stmt_order->execute();
    $result_order = $stmt_order->get_result();

    if ($result_order->num_rows > 0) {
        $order_row = $result_order->fetch_assoc();
        $total_bayar = $order_row['total'];
        $order_date = $order_row['order_date'];
        
        // 2. Ambil detail item dalam pesanan
        $stmt_details = $conn->prepare("SELECT nama_menu, harga, quantity FROM order_details WHERE order_id = ?");
        $stmt_details->bind_param("i", $order_id);
        $stmt_details->execute();
        $result_details = $stmt_details->get_result();

        if ($result_details->num_rows > 0) {
            while ($row = $result_details->fetch_assoc()) {
                $order_details[] = [
                    'name' => $row['nama_menu'],
                    'price' => $row['harga'],
                    'quantity' => $row['quantity']
                ];
            }
            $data_found = true;
        }
        $stmt_details->close();
    }
    $stmt_order->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran #<?php echo htmlspecialchars($order_id); ?></title>
    <link rel="stylesheet" href="kasir-style.css"> 
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script> 
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>
    <style>
        /* CSS Tambahan untuk Cetak */
        @media print {
            body * { visibility: hidden; }
            #struk-content, #struk-content * { visibility: visible; }
            #struk-content { position: absolute; left: 0; top: 0; width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div id="struk-content">
        <h1>Struk Pembayaran</h1>
        
        <?php if ($status_message): ?>
            <h2 class="no-print" style="color: green; text-align: center;"><?php echo $status_message; ?></h2>
        <?php endif; ?>

        <?php if ($data_found): ?>
            <p><strong>ID Pesanan:</strong> #<?php echo htmlspecialchars($order_id); ?></p>
            <p><strong>Waktu Pesanan:</strong> <?php echo date('d M Y H:i:s', strtotime($order_date)); ?></p>

            <table border="1" id="struk-table">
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
                    foreach ($order_details as $item) {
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

            <h2>Total Pembayaran: Rp <?php echo number_format($total_bayar, 0, ',', '.'); ?></h2>
            
            <div class="button-group no-print">
                <form action="kasir.php" method="post" style="display:inline;">
                    <input type="hidden" name="order_id_process" value="<?php echo htmlspecialchars($order_id); ?>">
                    <button type="submit">Konfirmasi & Cetak Struk</button>
                </form>
                
                <button id="save-pdf">Simpan sebagai PDF</button>
            </div>
            
            <h2 class="no-print"><a href="admin.php">Kembali ke Admin</a></h2> 

        <?php else: ?>
            <p style="color: red;">Error: Data Pesanan ID #<?php echo htmlspecialchars($order_id); ?> tidak ditemukan atau tidak valid.</p>
            <h2 class="no-print"><a href="admin.php">Kembali ke Admin</a></h2>
        <?php endif; ?>
    </div>
    
    <script>
        // Logika JavaScript untuk Cetak dan Redirect setelah POST berhasil
        <?php if (isset($_SESSION['print_and_redirect_id'])): ?>
            window.onload = function() {
                // Panggil dialog cetak
                window.print();
                
                // Hapus ID sesi setelah dicetak (gunakan AJAX atau PHP Redirect)
                // Karena kita tidak bisa UNSET sesi via JS, kita langsung redirect.
                // Status update sudah dilakukan di sisi server.
                
                setTimeout(function() {
                    // Redirect kembali ke halaman admin
                    window.location.href = 'admin.php?status=completed_order&id=<?php echo $_SESSION['print_and_redirect_id']; ?>';
                }, 100); 

                // Hapus sesi cetak agar tidak terulang jika user kembali ke halaman ini
                // (Biasanya dilakukan di admin.php setelah membaca status)

            };
            // Hapus session ini setelah digunakan agar tidak ter-trigger lagi jika user menekan tombol back
            <?php unset($_SESSION['print_and_redirect_id']); ?>
        <?php endif; ?>


        // Logika jsPDF untuk Simpan sebagai PDF (Tidak memicu update database)
        // Pastikan Anda sudah menyertakan library jsPDF di <head>
        document.getElementById('save-pdf').addEventListener('click', function() {
            // Gunakan library yang sudah di-load (window.jspdf.jsPDF)
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            doc.text("Struk Pembayaran Sunshine Cafe", 14, 15);
            doc.text("ID Pesanan: #<?php echo htmlspecialchars($order_id); ?>", 14, 25);
            doc.text("Waktu: <?php echo date('d M Y H:i:s', strtotime($order_date)); ?>", 14, 30);
            
            // Menggunakan autoTable untuk tabel HTML
            doc.autoTable({
                html: '#struk-table',
                startY: 35,
                theme: 'grid',
                headStyles: { fillColor: [200, 200, 200], textColor: [0, 0, 0] },
                styles: { fontSize: 10, cellPadding: 2 },
            });

            // Mendapatkan posisi Y setelah tabel
            const finalY = doc.autoTable.previous.finalY;

            doc.text(`Total Pembayaran: Rp <?php echo number_format($total_bayar, 0, ',', '.'); ?>`, 14, finalY + 10);
            
            doc.save('struk_pesanan_<?php echo htmlspecialchars($order_id); ?>.pdf');
        });
    </script>
</body>
</html>