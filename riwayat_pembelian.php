<?php
session_start();
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "ini_cafe";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pembelian</title>
    <link rel="stylesheet" href="riwayat-pembelian.css">
</head>
<body>
    <div class="container">
        <h1>Riwayat Pembelian</h1>

        <table>
            <tr>
                <th>ID Transaksi</th>
                <th>Nama Pelanggan</th>
                <th>Total Harga</th>
                <th>Tanggal</th>
            </tr>
            <?php
            $query = "SELECT * FROM riwayat_pembelian";
            $result = $conn->query($query);
            while ($row = $result->fetch_assoc()) {
                echo "<tr>
                        <td>" . $row['id_transaksi'] . "</td>
                        <td>" . $row['nama_pelanggan'] . "</td>
                        <td>Rp " . $row['total_harga'] . "</td>
                        <td>" . $row['tanggal'] . "</td>
                      </tr>";
            }
            ?>
        </table>
    </div>

    <?php $conn->close(); ?>
</body>
</html>
