<?php
session_start();
include 'koneksi.php';

// cek apakah sudah login
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];

// PROSES TAMBAH PELANGGAN
if (isset($_POST['tambah_pelanggan'])) {
    $nm_pelanggan = mysqli_real_escape_string($koneksi, $_POST['nm_pelanggan']);
    $NoHp = mysqli_real_escape_string($koneksi, $_POST['NoHp']);

    $insert = mysqli_query($koneksi, "INSERT INTO pelanggan (nm_pelanggan, NoHp) 
                                      VALUES ('$nm_pelanggan', '$NoHp')");

    if ($insert) {
        header("Location: pelanggan.php?status=tambah_sukses");
        exit;
    }
}

// PROSES EDIT PELANGGAN
if (isset($_POST['edit_pelanggan'])) {
    $id_pelanggan = mysqli_real_escape_string($koneksi, $_POST['id_pelanggan']);
    $nm_pelanggan = mysqli_real_escape_string($koneksi, $_POST['nm_pelanggan']);
    $NoHp = mysqli_real_escape_string($koneksi, $_POST['NoHp']);

    $update = mysqli_query($koneksi, "UPDATE pelanggan SET nm_pelanggan='$nm_pelanggan', NoHp='$NoHp' 
                                      WHERE id_pelanggan='$id_pelanggan'");

    if ($update) {
        header("Location: pelanggan.php?status=edit_sukses");
        exit;
    }
}

// PROSES HAPUS PELANGGAN
if (isset($_GET['hapus'])) {
    $id_pelanggan = mysqli_real_escape_string($koneksi, $_GET['hapus']);

    // transaksi tetap ada, pelanggan jadi NULL
    mysqli_query($koneksi, "UPDATE transaksi SET id_pelanggan=NULL WHERE id_pelanggan='$id_pelanggan'");

    // hapus pelanggan
    mysqli_query($koneksi, "DELETE FROM pelanggan WHERE id_pelanggan='$id_pelanggan'");

    header("Location: pelanggan.php?status=hapus_sukses");
    exit;
}

// Ambil data pelanggan
$query = mysqli_query($koneksi, "SELECT * FROM pelanggan ORDER BY id_pelanggan DESC");
$pelanggan = mysqli_fetch_all($query, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Pelanggan - Kasir App</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
        
        /* Navbar */
        .navbar {
            background: #38393a;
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
            color: #a3b0a3;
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
            background: #444a44;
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
            border-bottom: 2px solid #3d453e;
        }
        
        .header h2 {
            color: #333;
        }
        
        .btn-add {
            background: #4c534c;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-add:hover {
            background: #4e544e;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        table th {
            background: #343638;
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
            border-bottom: 2px solid #424943;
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
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 14px;
            font-family: Arial, sans-serif;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #373d37;
            box-shadow: 0 0 5px rgba(76, 175, 80, 0.3);
        }
        
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #3f413f;
            color: white;
            border: none;
            border-radius: 3px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 10px;
        }
        
        .btn-submit:hover {
            background: #9baa9c;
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
            background: #515551;
            color: white;
        }
        
        .btn-edit:hover {
            background: #9aa89b;
        }
        
        .btn-hapus {
            background: #f44336;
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
            color: #4a4d4a;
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
            <li><a href="produk.php">Produk</a></li>
            <li><a href="pelanggan.php" class="active">Pelanggan</a></li>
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
        <h2>Data Pelanggan</h2>
        <button class="btn-add" onclick="openModal()">+ Tambah Pelanggan</button>
    </div>
    
    <?php if (isset($_GET['status']) && $_GET['status'] == 'tambah_sukses'): ?>
        <div class="alert alert-success">✓ Pelanggan berhasil ditambahkan!</div>
    <?php elseif (isset($_GET['status']) && $_GET['status'] == 'edit_sukses'): ?>
        <div class="alert alert-success">✓ Pelanggan berhasil diubah!</div>
    <?php elseif (isset($_GET['status']) && $_GET['status'] == 'hapus_sukses'): ?>
        <div class="alert alert-success">✓ Pelanggan berhasil dihapus!</div>
    <?php endif; ?>
    
    <?php if (count($pelanggan) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Pelanggan</th>
                    <th>No. HP</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($pelanggan as $p): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($p['nm_pelanggan'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($p['NoHp'] ?? '-') ?></td>
                    <td>
                        <button class="btn-edit" onclick="editPelanggan(<?= $p['id_pelanggan'] ?>)">Edit</button>
                        <a href="?hapus=<?= $p['id_pelanggan'] ?>" class="btn-hapus" onclick="return confirm('Yakin hapus pelanggan ini?');">Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-message">
            <p>Tidak ada data pelanggan. <a href="#" style="color: #474d47;" onclick="openModal(); return false;">Tambah pelanggan sekarang</a></p>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah/Edit -->
<div id="modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <span class="close-btn" onclick="closeModal()">&times;</span>
            <h2 id="modal-title">Tambah Pelanggan Baru</h2>
        </div>
        
        <form id="form-pelanggan" method="post">
            <input type="hidden" id="form-action" name="tambah_pelanggan" value="1">
            <input type="hidden" id="id-pelanggan" name="id_pelanggan">
            
            <div class="form-group">
                <label for="nm_pelanggan">Nama Pelanggan</label>
                <input type="text" id="nm_pelanggan" name="nm_pelanggan" required>
            </div>
            
            <div class="form-group">
                <label for="NoHp">No. HP</label>
                <input type="text" id="NoHp" name="NoHp" required>
            </div>
            
            <button type="submit" class="btn-submit">Simpan Pelanggan</button>
        </form>
    </div>
</div>

<script>
const pelangganData = <?php echo json_encode($pelanggan); ?>;

function openModal() {
    document.getElementById('modal').style.display = 'block';
    document.getElementById('modal-title').textContent = 'Tambah Pelanggan Baru';
    document.getElementById('form-action').name = 'tambah_pelanggan';
    document.getElementById('form-action').value = '1';
    document.getElementById('id-pelanggan').value = '';
    document.getElementById('nm_pelanggan').value = '';
    document.getElementById('NoHp').value = '';
}

function closeModal() {
    document.getElementById('modal').style.display = 'none';
}

function editPelanggan(id) {
    const pelanggan = pelangganData.find(p => p.id_pelanggan == id);
    
    if (pelanggan) {
        document.getElementById('modal').style.display = 'block';
        document.getElementById('modal-title').textContent = 'Edit Pelanggan';
        document.getElementById('form-action').name = 'edit_pelanggan';
        document.getElementById('form-action').value = '1';
        document.getElementById('id-pelanggan').value = pelanggan.id_pelanggan;
        document.getElementById('nm_pelanggan').value = pelanggan.nm_pelanggan;
        document.getElementById('NoHp').value = pelanggan.NoHp;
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
