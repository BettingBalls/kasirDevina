<?php
session_start();
include 'koneksi.php';

// cek apakah sudah login
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

// Ambil data transaksi dengan JOIN ke pelanggan & produk
$id_transaksi = isset($_GET['id']) ? mysqli_real_escape_string($koneksi, $_GET['id']) : '';

if ($id_transaksi == 0) {
    header("Location: transaksi.php");
    exit;
}

$query = mysqli_query($koneksi, "SELECT t.*, COALESCE(pl.nm_pelanggan, 'Umum') as nm_pelanggan, pr.nm_produk FROM transaksi t 
LEFT JOIN pelanggan pl ON t.id_pelanggan = pl.id_pelanggan 
LEFT JOIN produk pr ON t.id_produk = pr.id_produk
WHERE t.id_transaksi='$id_transaksi'");
$transaksi = mysqli_fetch_all($query, MYSQLI_ASSOC);

if (empty($transaksi)) {
    header("Location: transaksi.php");
    exit;
}

// Group data
$total_keseluruhan = 0;
foreach ($transaksi as $item) {
    $total_keseluruhan += floatval($item['subtotal']);
}

$struk = [
    'id_transaksi' => $transaksi[0]['id_transaksi'],
    'tanggal' => $transaksi[0]['tanggal'],
    'nm_pelanggan' => $transaksi[0]['nm_pelanggan'],
    'total' => $total_keseluruhan,
    'items' => $transaksi
];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Struk Transaksi</title>
    <style>
        * {
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }
        
        .struk {
            max-width: 400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        table {
            width: 100%;
            margin-bottom: 15px;
            font-size: 13px;
        }
        
        table td {
            padding: 5px 0;
        }
        
        table td:last-child {
            text-align: right;
        }
        
        .divider {
            border-bottom: 1px solid #000;
            margin: 10px 0;
        }
        
        .total {
            font-weight: bold;
            padding: 10px 0;
        }
        
        .buttons {
            text-align: center;
            margin-top: 20px;
        }
        
        .buttons button,
        .buttons a {
            padding: 8px 15px;
            margin: 0 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .btn-print {
            background: #3f453f;
            color: white;
        }
        
        .btn-back {
            background: #666;
            color: white;
        }
        
        @media print {
            .buttons {
                display: none;
            }
        }
    </style>
</head>
<body>

<div class="struk">
    <div style="text-align: center; margin-bottom: 20px;">
        <h3>STRUK PENJUALAN</h3>
    </div>
    
<table>
<?php foreach ($struk['items'] as $item): ?>
<tr>
    <td><?= htmlspecialchars($item['nm_produk']) ?></td>
    <td style="text-align:right">
        <?= $item['jumlah'] ?> x <?= number_format($item['harga'],0,',','.') ?>
    </td>
</tr>
<?php endforeach; ?>
</table>
    
    <div class="divider"></div>
    
    <table>
        <tr class="total">
            <td>TOTAL</td>
            <td>Rp <?= number_format($struk['total'], 0, ',', '.') ?></td>
        </tr>
    </table>
    
    <div style="text-align: center; font-size: 12px; margin-top: 20px;">
        <p>Terima kasih</p>
    </div>
</div>

<div class="buttons">
    <button class="btn-print" onclick="window.print()">Print / PDF</button>
    <a href="transaksi.php" class="btn-back">Kembali</a>
</div>

</body>
</html>

</body>
</html>
