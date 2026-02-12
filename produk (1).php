<?php
session_start();
include 'koneksi.php';

// cek apakah sudah login
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];

// PROSES TAMBAH PRODUK
if (isset($_POST['tambah_produk'])) {
    $nm_produk = mysqli_real_escape_string($koneksi, $_POST['nm_produk']);
    $harga = mysqli_real_escape_string($koneksi, $_POST['harga']);
    $stok = mysqli_real_escape_string($koneksi, $_POST['stok']);
    $id_kategori = mysqli_real_escape_string($koneksi, $_POST['id_kategori']);

    // ambil kode produk terakhir
$q = mysqli_query($koneksi, "
    SELECT kd_produk FROM produk
    ORDER BY id_produk DESC
    LIMIT 1
");

$urut = 1;
if ($row = mysqli_fetch_assoc($q)) {
    $angkaTerakhir = substr($row['kd_produk'], -3);
    $urut = (int)$angkaTerakhir + 1;
}

// buat kode produk baru
$kd_produk = 'PRD-' . str_pad($urut, 3, '0', STR_PAD_LEFT);


    $insert = mysqli_query($koneksi, "INSERT INTO produk (kd_produk,nm_produk, harga, stok, id_kategori) 
    VALUES ('$kd_produk','$nm_produk', '$harga', '$stok', '$id_kategori')");

    if ($insert) {
        header("Location: produk.php?status=tambah_sukses");
        exit;
    }
}

// PROSES EDIT PRODUK
if (isset($_POST['edit_produk'])) {
    $id_produk = mysqli_real_escape_string($koneksi, $_POST['id_produk']);
    $nm_produk = mysqli_real_escape_string($koneksi, $_POST['nm_produk']);
    $harga = mysqli_real_escape_string($koneksi, $_POST['harga']);
    $stok = mysqli_real_escape_string($koneksi, $_POST['stok']);
    $id_kategori = mysqli_real_escape_string($koneksi, $_POST['id_kategori']);

    $update = mysqli_query($koneksi, "UPDATE produk SET nm_produk='$nm_produk', harga='$harga', stok='$stok', id_kategori='$id_kategori' 
    WHERE id_produk='$id_produk'");

    if ($update) {
        header("Location: produk.php?status=edit_sukses");
        exit;
    }
}

// PROSES HAPUS PRODUK
// PROSES HAPUS PRODUK
if (isset($_GET['hapus'])) {
    $id_produk = mysqli_real_escape_string($koneksi, $_GET['hapus']);

    // HAPUS DATA TRANSAKSI YANG PAKAI PRODUK INI
    mysqli_query($koneksi, "DELETE FROM transaksi WHERE id_produk='$id_produk'");

    // BARU HAPUS PRODUK
    $delete = mysqli_query($koneksi, "DELETE FROM produk WHERE id_produk='$id_produk'");

    if ($delete) {
        header("Location: produk.php?status=hapus_sukses");
        exit;
    }
}


// Ambil data produk dengan join kategori
$query = mysqli_query($koneksi, "SELECT p.*, k.nm_kategori FROM produk p LEFT JOIN kategori k ON p.id_kategori = k.id_kategori ORDER BY p.id_produk ASC");
$produk = mysqli_fetch_all($query, MYSQLI_ASSOC);

// Ambil data kategori untuk dropdown
$kat_query = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nm_kategori ASC");
$kategori = mysqli_fetch_all($kat_query, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Produk - Kasir App</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
        
        /* Navbar */
        .navbar {
            background: #3a3a3a;
            padding: 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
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
            color: #aab0aa;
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
            background: #465147;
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
        
        /* Main Content */
        .container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 30px;
            background: white;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #3c423c;
        }
        
        .header h2 {
            color: #333;
        }
        
        .btn-add {
            background: #404540;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-add:hover {
            background: #353a36;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        table th {
            background: #2c2d2e;
            color: white;
            padding: 12px;
            text-align: left;
        }
        
        table td {
            border-bottom: 1px solid #ddd;
            padding: 12px;
        }
        
        table tr:hover {
            background: #f9f9f9;
        }
        
        .empty-message {
            text-align: center;
            color: #999;
            padding: 40px;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.4);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 5px;
            width: 500px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .modal-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #5b635b;
        }
        
        .modal-header h2 {
            color: #333;
            margin: 0;
            display: inline-block;
        }
        
        .close-btn {
            float: right;
            font-size: 28px;
            font-weight: bold;
            color: #999;
            cursor: pointer;
        }
        
        .close-btn:hover {
            color: #000;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: bold;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 14px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #4d544e;
            box-shadow: 0 0 5px rgba(76, 175, 80, 0.3);
        }
        
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #343b35;
            color: white;
            border: none;
            border-radius: 3px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 10px;
        }
        
        .btn-submit:hover {
            background: #3e3f3e;
        }
        
        .btn-edit, .btn-hapus {
            padding: 6px 12px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 13px;
            margin-right: 5px;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-edit {
            background: #313331;
            color: white;
        }
        
        .btn-edit:hover {
            background: #bac4bf;
        }
        
        .btn-hapus {
            background: #5f5e5e;
            color: white;
        }
        
        .btn-hapus:hover {
            background: #da190b;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 3px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #4b544e;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="nav-container">
        <div class="nav-brand">KASIR</div>
        <ul class="nav-menu">
            <li><a href="dashboard.php">Home</a></li>
            <li><a href="produk.php" class="active">Produk</a></li>
            <li><a href="pelanggan.php">Pelanggan</a></li>
            <li><a href="transaksi.php">Transaksi</a></li>
            <li><a href="Logout.php">Logout</a></li>
        </ul>
        <div class="nav-user">
            <p><strong><?= htmlspecialchars($username) ?></strong></p>
        </div>
    </div>
</nav>

<!-- Main Content -->
<div class="container">
    <div class="header">
        <h2>Data Produk</h2>
        <button class="btn-add" onclick="openModal()">+ Tambah Produk</button>
    </div>

    <div style="margin: 10px 0 20px 0;">
    <input 
        type="text"
        id="searchProduk"
        placeholder="Cari kode / nama / kategori produk..."
        onkeyup="searchProduk()"
        style="padding:10px;width:300px;border:1px solid #ccc;border-radius:4px;"
    >
</div>
    
    <?php if (isset($_GET['status']) && $_GET['status'] == 'tambah_sukses'): ?>
        <div class="alert alert-success">✓ Produk berhasil ditambahkan!</div>
    <?php elseif (isset($_GET['status']) && $_GET['status'] == 'edit_sukses'): ?>
        <div class="alert alert-success">✓ Produk berhasil diubah!</div>
    <?php elseif (isset($_GET['status']) && $_GET['status'] == 'hapus_sukses'): ?>
        <div class="alert alert-success">✓ Produk berhasil dihapus!</div>
    <?php endif; ?>
    
    <?php if (count($produk) > 0): ?>
        <table id="tabelProduk">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Produk</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($produk as $p): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($p['kd_produk'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($p['nm_produk'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($p['nm_kategori'] ?? 'Tanpa Kategori') ?></td>
                    <td>Rp <?= number_format($p['harga'] ?? 0, 0, ',', '.') ?></td>
                    <td><?= htmlspecialchars($p['stok'] ?? '-') ?></td>
                    <td>
                        <button class="btn-edit" onclick="editProduk(<?= $p['id_produk'] ?>)">Edit</button>
                        <a href="?hapus=<?= $p['id_produk'] ?>" class="btn-hapus" onclick="return confirm('Yakin hapus produk ini?');">Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-message">
            <p>Tidak ada data produk. <a href="#" style="color: #171717;" onclick="openModal(); return false;">Tambah produk sekarang</a></p>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah/Edit -->
<div id="modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <span class="close-btn" onclick="closeModal()">&times;</span>
            <h2 id="modal-title">Tambah Produk Baru</h2>
        </div>
        
        <form id="form-produk" method="post">
            <input type="hidden" id="form-action" name="tambah_produk" value="1">
            <input type="hidden" id="id-produk" name="id_produk">
            
            <div class="form-group">
                <label for="nm_produk">Nama Produk</label>
                <input type="text" id="nm_produk" name="nm_produk" required>
            </div>
            
            <div class="form-group">
                <label for="id_kategori">Kategori</label>
                <select id="id_kategori" name="id_kategori" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($kategori as $k): ?>
                        <option value="<?= $k['id_kategori'] ?>"><?= htmlspecialchars($k['nm_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="harga">Harga</label>
                <input type="text" id="harga" name="harga" min="0" required>
            </div>
            
            <div class="form-group">
                <label for="stok">Stok</label>
                <input type="text" id="stok" name="stok" min="0" required>
            </div>
            
            <button type="submit" class="btn-submit">Simpan Produk</button>
        </form>
    </div>
</div>

<script>
const produkData = <?php echo json_encode($produk); ?>;

function searchProduk() {
    let input = document.getElementById("searchProduk");
    let filter = input.value.toLowerCase();
    let table = document.getElementById("tabelProduk");
    let tr = table.getElementsByTagName("tr");

    for (let i = 1; i < tr.length; i++) {
        let tdKode = tr[i].getElementsByTagName("td")[1];
        let tdNama = tr[i].getElementsByTagName("td")[2];
        let tdKategori = tr[i].getElementsByTagName("td")[3];

        if (tdKode || tdNama || tdKategori) {
            let textKode = tdKode.textContent.toLowerCase();
            let textNama = tdNama.textContent.toLowerCase();
            let textKategori = tdKategori.textContent.toLowerCase();

            tr[i].style.display =
                textKode.includes(filter) ||
                textNama.includes(filter) ||
                textKategori.includes(filter)
                ? ""
                : "none";
        }
    }
}

function openModal() {
    document.getElementById('modal').style.display = 'block';
    document.getElementById('modal-title').textContent = 'Tambah Produk Baru';
    document.getElementById('form-action').name = 'tambah_produk';
    document.getElementById('form-action').value = '1';
    document.getElementById('id-produk').value = '';
    document.getElementById('nm_produk').value = '';
    document.getElementById('id_kategori').value = '';
    document.getElementById('harga').value = '';
    document.getElementById('stok').value = '';
}

function closeModal() {
    document.getElementById('modal').style.display = 'none';
}

function editProduk(id) {
    const produk = produkData.find(p => p.id_produk == id);
    
    if (produk) {
        document.getElementById('modal').style.display = 'block';
        document.getElementById('modal-title').textContent = 'Edit Produk';
        document.getElementById('form-action').name = 'edit_produk';
        document.getElementById('form-action').value = '1';
        document.getElementById('id-produk').value = produk.id_produk;
        document.getElementById('nm_produk').value = produk.nm_produk;
        document.getElementById('id_kategori').value = produk.id_kategori || '';
        document.getElementById('harga').value = produk.harga;
        document.getElementById('stok').value = produk.stok;
    }
}

// Tutup modal jika klik di luar modal
window.onclick = function(event) {
    const modal = document.getElementById('modal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>

</body>
</html>
