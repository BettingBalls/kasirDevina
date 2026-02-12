<?php
include 'koneksi.php';

// tanggal hari ini
$today = date('Y-m-d');

// ambil 1 baris per id_transaksi
$query = mysqli_query($koneksi, "
    SELECT id_transaksi, tanggal, total
    FROM transaksi
    WHERE DATE(tanggal) = '$today'
    GROUP BY id_transaksi
");

// header excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=transaksi_harian_$today.xls");

echo "<table border='1'>
<tr>
    <th>No</th>
    <th>ID Transaksi</th>
    <th>Tanggal</th>
    <th>Total</th>
</tr>";

$no = 1;
$grandTotal = 0;

while ($row = mysqli_fetch_assoc($query)) {
    $grandTotal += $row['total'];

    echo "<tr>
        <td>{$no}</td>
        <td>{$row['id_transaksi']}</td>
        <td>{$row['tanggal']}</td>
        <td>Rp " . number_format($row['total'], 0, ',', '.') . "</td>
    </tr>";

    $no++;
}

// total akhir
echo "<tr>
    <td colspan='3'><strong>TOTAL HARI INI</strong></td>
    <td><strong>Rp " . number_format($grandTotal, 0, ',', '.') . "</strong></td>
</tr>";

echo "</table>";
