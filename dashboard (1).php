<?php
session_start();
include 'koneksi.php';

// cek apakah sudah login
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];

// Hitung total produk
$q_produk = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM produk");
$total_produk = mysqli_fetch_assoc($q_produk)['total'];

// Hitung total pelanggan
$q_pelanggan = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pelanggan");
$total_pelanggan = mysqli_fetch_assoc($q_pelanggan)['total'];

// Hitung total transaksi
$q_transaksi = mysqli_query($koneksi, "SELECT COUNT(DISTINCT id_transaksi) as total FROM transaksi");
$total_transaksi = mysqli_fetch_assoc($q_transaksi)['total'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - Kasir App</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 0;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #0e0f0e;
            padding-bottom: 15px;
        }

        .navbar {
            background: #3a3b3c;
            padding: 0;
            box-shadow: 0 2px 5px rgba(11, 11, 11, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }
        
        .nav-brand {
            color: #b6b1a7;
            font-size: 24px;
            font-weight: bold;
            padding: 15px 0;
        }
        
        .nav-menu {
            display: flex;
            list-style: none;
            margin: 0;
        }
        
        .nav-menu li {
            margin: 0;
        }
        
        .nav-menu a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 15px 20px;
            transition: 0.3s;
        }
        .nav-menu a.active {
            background: #465546;
            color: white;
        }
        
        .nav-user {
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .nav-user p {
            margin: 0;
            font-size: 14px;
        }
        
        .container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 30px;
            background: white;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .welcome {
            background: #e8f5e9;
            padding: 20px;
            border-radius: 5px;
            border-left: 5px solid #637464;
            margin-bottom: 30px;
        }
        
        .welcome h2 {
            color: #0b0b0b;
            margin-bottom: 10px;
        }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .menu-card {
            background: linear-gradient(135deg, #3c403c, #141514);
            color: white;
            padding: 30px;
            border-radius: 5px;
            text-align: center;
            transition: 0.3s;
        }
        .menu-card h3 {
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .menu-card p {
            font-size: 14px;
            opacity: 0.9;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="nav-container">
        <div class="nav-brand">KASIR</div>
        <ul class="nav-menu">
            <li><a href="dashboard.php" class="active">Home</a></li>
            <li><a href="produk.php">Produk</a></li>
            <li><a href="pelanggan.php">Pelanggan</a></li>
            <li><a href="transaksi.php">Transaksi</a></li>
            <li><a href="Logout.php">Logout</a></li>
        </ul>
        <div class="nav-user">
            <p><strong><?= ($username) ?></strong></p>
        </div>
    </div>
</nav>

<div class="container">
    <div class="welcome">
        <h2>Selamat datang kembali, <?= htmlspecialchars($username) ?>!</h2>
        <p>Kelola bisnis penjualan Anda dengan mudah melalui menu di atas.</p>
    </div>
<div class="menu-grid">
    <div class="menu-card">
        <h3><?= $total_transaksi ?></h3>
        <p>Total Transaksi</p>
    </div>

    <div class="menu-card">
        <h3><?= $total_pelanggan ?></h3>
        <p>Total Pelanggan</p>
    </div>

    <div class="menu-card">
        <h3><?= $total_produk ?></h3>
        <p>Total Produk</p>
    </div>

</div>

</body>
</html>
