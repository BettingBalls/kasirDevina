<?php
session_start();
include 'koneksi.php';

// cek apakah sudah login
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
$username = $_SESSION['username'];

// PROSES TAMBAH TRANSAKSI (Multiple items, 1 row per item)
if (isset($_POST['tambah_transaksi'])) {
    $id_transaksi = 'TRX' . date('YmdHis');
    $tanggal = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $nm_pelanggan = mysqli_real_escape_string($koneksi, $_POST['nm_pelanggan']);
    $NoHp = isset($_POST['NoHp']) && $_POST['NoHp'] !== ''
    ? mysqli_real_escape_string($koneksi, $_POST['NoHp'])
    : NULL;


    // INSERT pelanggan manual
mysqli_query($koneksi, "
    INSERT INTO pelanggan (nm_pelanggan, NoHp)
    VALUES ('$nm_pelanggan', " . ($NoHp === NULL ? "NULL" : "'$NoHp'") . ")
");

// ambil id_pelanggan yang barusan dibuat
$id_pelanggan = mysqli_insert_id($koneksi);

    // Ambil items dari array
    $items = isset($_POST['items']) ? $_POST['items'] : [];
    
    if (empty($items)) {
        header("Location: transaksi.php?status=item_kosong");
        exit;
    }
    
    // Cek stok & hitung total
    $total_transaksi = 0;
    $stok_cukup = true;
    $pesan_error = '';
    
    foreach ($items as $item) {
        $id_prod = $item['id_produk'];
        $jml = $item['jumlah'];
        
        // Cek stok di database
        $cek_stok = mysqli_query($koneksi, "SELECT stok, nm_produk FROM produk WHERE id_produk='$id_prod'");
        $stok_data = mysqli_fetch_assoc($cek_stok);
        
        if (!$stok_data) {
            $stok_cukup = false;
            $pesan_error .= "Produk tidak ditemukan. ";
            break;
        }
        
        if ($stok_data['stok'] < $jml) {
            $stok_cukup = false;
            $pesan_error .= "Stok {$stok_data['nm_produk']} hanya {$stok_data['stok']}, " . 
                           "tapi Anda pesan {$jml}. ";
            break;
        }
        
        $total_transaksi += floatval($item['subtotal']);
    }
    
    if (!$stok_cukup) {
        header("Location: transaksi.php?status=stok_kurang&msg=" . urlencode($pesan_error));
        exit;
    }
    
    // Insert semua items dengan id_transaksi yang sama
    // Gunakan multi-insert atau loop dengan id_transaksi yang sama
    $values = [];
    foreach ($items as $item) {
        $id_prod = $item['id_produk'];
        $jml = $item['jumlah'];
        $harga = $item['harga'];
        $subtotal = $item['subtotal'];
        
    $values[] = "(
    '$id_transaksi',
    '$tanggal',
    '$id_pelanggan',
    '$nm_pelanggan',
    '$id_prod',
    '$jml',
    '$harga',
    '$subtotal',
    '$total_transaksi'
)";
    }
    
    $values_str = implode(',', $values);
    $insert = mysqli_query($koneksi, "INSERT INTO transaksi 
    (id_transaksi, tanggal, id_pelanggan, nm_pelanggan, id_produk, jumlah, harga, subtotal, total) 
    VALUES $values_str");
    if ($insert) {
        // Kurangi stok untuk setiap produk
        foreach ($items as $item) {
            $id_prod = $item['id_produk'];
            $jml = $item['jumlah'];
            mysqli_query($koneksi, "UPDATE produk SET stok = stok - $jml WHERE id_produk='$id_prod'");
        }
        
        header("Location: transaksi.php?status=tambah_sukses");
        exit;
    }
}
// PROSES HAPUS TRANSAKSI
if (isset($_GET['hapus'])) {
    $id_transaksi = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    $delete = mysqli_query($koneksi, "DELETE FROM transaksi WHERE id_transaksi='$id_transaksi'");

    if ($delete) {
        header("Location: transaksi.php?status=hapus_sukses");
        exit;
    }
}

// Ambil data transaksi
$transaksi = [];
$query = mysqli_query($koneksi, "SELECT t.*, pr.nm_produk FROM transaksi t LEFT JOIN produk pr ON t.id_produk = pr.id_produk ORDER BY t.tanggal DESC, t.id_pelanggan DESC");
if ($query) {
    $transaksi = mysqli_fetch_all($query, MYSQLI_ASSOC);
}

// Group transaksi by tanggal + id_pelanggan (satu pelanggan di hari yang sama = 1 transaksi)
$transaksi_grouped = [];
foreach ($transaksi as $t) {
    $key = $t['id_transaksi'];    
    if (!isset($transaksi_grouped[$key])) {
        $transaksi_grouped[$key] = [
            'id_transaksi' => $t['id_transaksi'], // ID transaksi pertama (untuk Edit/Hapus)
            'tanggal' => $t['tanggal'],
            'id_pelanggan' => $t['id_pelanggan'],
            'nm_pelanggan' => $t['nm_pelanggan'],
            'total' => 0,
            'items' => []
        ];
    }
    
    $transaksi_grouped[$key]['total'] = floatval($t['total']);
    $transaksi_grouped[$key]['items'][] = $t;
}
$transaksi_grouped = array_values($transaksi_grouped);

// Ambil data produk untuk dropdown
$prod_query = mysqli_query($koneksi, "SELECT * FROM produk ORDER BY nm_produk ASC");
$produk = mysqli_fetch_all($prod_query, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Transaksi - Kasir App</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
        
        /* Navbar */
        .navbar {
            background: #3d3d3e;
            padding: 0;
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
            color: #9ea49e;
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
            background: #4f5c4e;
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
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #484f49;
        }
        
        .header h2 {
            color: #333;
        }
        
        .btn-add {
            background: #4a544b;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        table th {
            background: #3a3b3d;
            color: white;
            padding: 12px;
            text-align: left;
        }
        
        table td {
            border-bottom: 1px solid #ddd;
            padding: 12px;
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
            width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #4b554c;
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
            border-color: #505a51;
        }
        
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #464e46;
            color: white;
            border: none;
            border-radius: 3px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 10px;
        }
        
        .btn-hapus {
            padding: 6px 12px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 13px;
            margin-right: 5px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-hapus {
            background: #f44336;
            color: white;
        }
        .btn-edit {
         padding: 6px 12px;
         border: none;
         border-radius: 3px;
         cursor: pointer;
         font-size: 13px;
         margin-right: 5px;
         background: #768477;
         color: white;
}

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 3px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #404642;
            border: 1px solid #c3e6cb;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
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
            <li><a href="pelanggan.php">Pelanggan</a></li>
            <li><a href="transaksi.php" class="active">Transaksi</a></li>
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
        <h2>Data Transaksi</h2>
        <button class="btn-add" onclick="openModal()">+ Transaksi Baru</button>
    </div>

    <a href="export_transaksi_harian.php" class="btn-add" style="background:#2f6f4f;">
    Export Transaksi Hari Ini
</a>
    
    <?php if (isset($_GET['status']) && $_GET['status'] == 'tambah_sukses'): ?>
        <div class="alert alert-success">✓ Transaksi berhasil ditambahkan! Stok produk telah dikurangi.</div>
    <?php elseif (isset($_GET['status']) && $_GET['status'] == 'hapus_sukses'): ?>
        <div class="alert alert-success">✓ Transaksi berhasil dihapus!</div>
    <?php elseif (isset($_GET['status']) && $_GET['status'] == 'stok_kurang'): ?>
        <div class="alert" style="background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;">
            ⚠️ Stok tidak cukup! <?= htmlspecialchars($_GET['msg'] ?? '') ?>
        </div>
    <?php endif; ?>
    
    <?php if (count($transaksi_grouped) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Jumlah Produk</th>
                    <th>Total</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($transaksi_grouped as $grp): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= date('d/m/Y', strtotime($grp['tanggal'])) ?></td>
                    <td><?= htmlspecialchars($grp['nm_pelanggan']) ?></td>
                    <td><?= count($grp['items']) ?> produk</td>
                    <td><strong>Rp <?= number_format($grp['total'] ?? 0, 0, ',', '.') ?></strong></td>
                    <td>
                        <button class="btn-edit" onclick="window.location.href='struk.php?id=<?= $grp['id_transaksi'] ?>'">Struk</button>
                        <a href="?hapus=<?= $grp['id_transaksi'] ?>" class="btn-hapus" onclick="return confirm('Yakin hapus seluruh transaksi ini?');">Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-message">
            <p>Tidak ada data transaksi. <a href="#" style="color: #485449;" onclick="openModal(); return false;">Buat transaksi baru</a></p>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah/Edit Transaksi -->
<div id="modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <span class="close-btn" onclick="closeModal()">&times;</span>
            <h2 id="modal-title">Transaksi Baru</h2>
        </div>
        
        <form id="form-transaksi" method="post">
            <input type="hidden" name="tambah_transaksi" value="1">
            
            <div class="form-group">
                <label for="tanggal">Tanggal Transaksi</label>
                <input type="date" id="tanggal" name="tanggal" required value="<?php echo date('Y-m-d'); ?>">
            </div>
            
            <div class="form-group">
                <label>Nama Pelanggan</label>
                <input type="text" name="nm_pelanggan" required placeholder="Nama pelanggan">
            </div>
            
            <div class="form-group">
                <label>No HP</label>
                <input type="text" name="NoHp" placeholder="08xxxxxxxxxx">
            </div>

            <hr style="margin: 20px 0; border: none; border-top: 1px solid #ddd;">
            <h3 style="color: #333; margin-bottom: 15px;">Pilih Produk</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="id_produk">Produk</label>
                    <select id="id_produk" onchange="setProdukPrice()" >
                        <option value="">-- Pilih Produk --</option>
                        <?php foreach ($produk as $prod): ?>
                            <option value="<?= $prod['id_produk'] ?>" data-nama="<?= htmlspecialchars($prod['nm_produk']) ?>" data-harga="<?= $prod['harga'] ?>"><?= htmlspecialchars($prod['nm_produk']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="harga">Harga</label>
                    <input type="number" id="harga" readonly style="background: #f0f0f0;">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="jumlah">Jumlah</label>
                    <input type="number" id="jumlah" min="1" value="1" onchange="hitungSubtotal()" required>
                </div>
                
                <div class="form-group">
                    <label>Subtotal: <strong id="subtotal-display">Rp 0</strong></label>
                </div>
            </div>
            
            <button type="button" class="btn-submit" onclick="tambahKeKeranjang()" style="background: #5f676c; margin-bottom: 20px;">+ Tambah ke Keranjang</button>
            
            <hr style="margin: 20px 0; border: none; border-top: 1px solid #ddd;">
            <h3 style="color: #333; margin-bottom: 15px;">Keranjang</h3>
            
            <table id="keranjang-table" style="width: 100%; margin-bottom: 20px;">
                <thead>
                    <tr style="background: #f0f0f0;">
                        <th style="padding: 10px; text-align: left;">Produk</th>
                        <th style="padding: 10px; text-align: right; width: 80px;">Jumlah</th>
                        <th style="padding: 10px; text-align: right; width: 120px;">Harga</th>
                        <th style="padding: 10px; text-align: right; width: 120px;">Subtotal</th>
                        <th style="padding: 10px; text-align: center; width: 60px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="keranjang-body">
                    <tr id="keranjang-kosong" style="text-align: center; color: #999;">
                        <td colspan="5" style="padding: 20px;">Keranjang masih kosong</td>
                    </tr>
                </tbody>
            </table>
            
            <div style="background: #f9f9f9; padding: 15px; border-radius: 3px; margin-bottom: 20px; text-align: right;">
                <h3 style="color: #333; margin: 0;">TOTAL: <strong id="total-display" style="color: #383e38; font-size: 20px;">Rp 0</strong></h3>
            </div>
            
            <button type="submit" class="btn-submit" id="btn-submit" disabled>Simpan Transaksi</button>
        </form>
    </div>
</div>

<script>
let keranjang = [];

function openModal() {
    document.getElementById('modal').style.display = 'block';
    document.getElementById('modal-title').textContent = 'Transaksi Baru';
    document.getElementById('id-transaksi').value = '';
    document.getElementById('form-transaksi').reset();
    document.getElementById('tanggal').value = new Date().toISOString().split('T')[0];
    keranjang = [];
    updateKeranjang();
}

function closeModal() {
    document.getElementById('modal').style.display = 'none';
}

function setProdukPrice() {
    const select = document.getElementById('id_produk');
    const selectedOption = select.options[select.selectedIndex];
    const harga = selectedOption.getAttribute('data-harga') || 0;
    document.getElementById('harga').value = harga;
    hitungSubtotal();
}

function hitungSubtotal() {
    const jumlah = parseFloat(document.getElementById('jumlah').value) || 0;
    const harga = parseFloat(document.getElementById('harga').value) || 0;
    const subtotal = jumlah * harga;
    document.getElementById('subtotal-display').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
}

function tambahKeKeranjang() {
    const idProduk = document.getElementById('id_produk').value;
    const select = document.getElementById('id_produk');
    const selectedOption = select.options[select.selectedIndex];
    const nmProduk = selectedOption.getAttribute('data-nama');
    const harga = parseFloat(selectedOption.getAttribute('data-harga')) || 0;
    const jumlah = parseInt(document.getElementById('jumlah').value) || 1;
    
    if (!idProduk) {
        alert('Pilih produk terlebih dahulu!');
        return;
    }
    
    // Cek apakah produk sudah ada di keranjang
    const existing = keranjang.find(item => item.id_produk == idProduk);
    
    if (existing) {
        existing.jumlah += jumlah;
        existing.subtotal = existing.jumlah * existing.harga;
    } else {
        keranjang.push({
            id_produk: idProduk,
            nm_produk: nmProduk,
            harga: harga,
            jumlah: jumlah,
            subtotal: jumlah * harga
        });
    }
    
    // Reset form
    document.getElementById('id_produk').value = '';
    document.getElementById('harga').value = '';
    document.getElementById('jumlah').value = '1';
    document.getElementById('subtotal-display').textContent = 'Rp 0';
    
    updateKeranjang();
}

function hapusDariKeranjang(index) {
    keranjang.splice(index, 1);
    updateKeranjang();
}

function updateKeranjang() {
    const body = document.getElementById('keranjang-body');
    const kosong = document.getElementById('keranjang-kosong');
    
    if (keranjang.length === 0) {
        body.innerHTML = '<tr id="keranjang-kosong" style="text-align: center; color: #999;"><td colspan="5" style="padding: 20px;">Keranjang masih kosong</td></tr>';
        document.getElementById('btn-submit').disabled = true;
        return;
    }
    
    if (kosong) kosong.remove();
    let total = 0;
    body.innerHTML = '';
    
    keranjang.forEach((item, index) => {
        total += item.subtotal;
        const row = document.createElement('tr');
        row.innerHTML = `
            <td style="padding: 10px; border-bottom: 1px solid #ddd;">${htmlEscape(item.nm_produk)}</td>
            <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: right;">${item.jumlah}</td>
            <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: right;">Rp ${item.harga.toLocaleString('id-ID')}</td>
            <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: right;">Rp ${item.subtotal.toLocaleString('id-ID')}</td>
            <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: center;">
                <button type="button" class="btn-hapus" onclick="hapusDariKeranjang(${index})" style="padding: 4px 8px; font-size: 12px;">Hapus</button>
            </td>
        `;
        body.appendChild(row);
    });
    
    document.getElementById('total-display').textContent = 'Rp ' + total.toLocaleString('id-ID');
    
    // Buat hidden inputs untuk items
    let itemsHtml = '';
    keranjang.forEach((item, index) => {
        itemsHtml += `<input type="hidden" name="items[${index}][id_produk]" value="${item.id_produk}">`;
        itemsHtml += `<input type="hidden" name="items[${index}][harga]" value="${item.harga}">`;
        itemsHtml += `<input type="hidden" name="items[${index}][jumlah]" value="${item.jumlah}">`;
        itemsHtml += `<input type="hidden" name="items[${index}][subtotal]" value="${item.subtotal}">`;
    });
    
    let oldItemsInputs = document.getElementById('form-transaksi').querySelectorAll('input[name^="items"]');
    oldItemsInputs.forEach(el => el.remove());
    
    document.getElementById('form-transaksi').insertAdjacentHTML('beforeend', itemsHtml);
    document.getElementById('btn-submit').disabled = false;
}

function htmlEscape(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Tutup modal saat klik di luar
window.onclick = function(event) {
    const modal = document.getElementById('modal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>