<?php
include 'koneksi.php';

// Hapus semua data
$delete = mysqli_query($koneksi, "DELETE FROM produk");

// Reset AUTO_INCREMENT ke 1
$reset = mysqli_query($koneksi, "ALTER TABLE produk AUTO_INCREMENT = 1");

if ($delete && $reset) {
    echo "✓ Berhasil menghapus semua data produk dan reset ID ke 1";
    echo "<br><a href='produk.php'>Kembali ke halaman produk</a>";
} else {
    echo "✗ Gagal: " . mysqli_error($koneksi);
}
?>
