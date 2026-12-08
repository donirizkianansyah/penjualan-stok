
<?php
require_once __DIR__ . '/auth.php';
requireRole(['admin']);
require_once __DIR__ . '/config/database.php';

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = trim($_POST['kode_barang'] ?? '');
    $nama = trim($_POST['nama_barang'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $hargaBeli = $_POST['harga_beli'] ?? '';
    $hargaJual = $_POST['harga_jual'] ?? '';
    $stok = $_POST['stok'] ?? '';
    $satuan = trim($_POST['satuan'] ?? '');

    if (
        $kode === '' || $nama === '' ||
        $hargaBeli === '' || $hargaJual === '' ||
        $stok === '' || $satuan === ''
    ) {
        $error = 'Mohon lengkapi semua kolom wajib.';
    } elseif (
        !is_numeric($hargaBeli) ||
        !is_numeric($hargaJual) ||
        !is_numeric($stok) ||
        (float)$hargaBeli < 0 ||
        (float)$hargaJual < 0 ||
        (float)$stok < 0 ||
        (float)$stok != (int)$stok
    ) {
        $error = 'Harga harus berupa angka positif dan stok harus bilangan bulat nonnegatif.';
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO barang
            (kode_barang, nama_barang, kategori, harga_beli,
             harga_jual, stok, satuan)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $hargaBeli = (float)$hargaBeli;
        $hargaJual = (float)$hargaJual;
        $stok = (int)$stok;

        $stmt->bind_param(
            "sssddis",
            $kode,
            $nama,
            $kategori,
            $hargaBeli,
            $hargaJual,
            $stok,
            $satuan
        );

        if ($stmt->execute()) {
            $stmt->close();
            header('Location: index.php');
            exit;
        } else {
            if ($stmt->errno === 1062) {
                $error = 'Kode barang sudah digunakan. Gunakan kode lain.';
            } else {
                $error = 'Barang gagal disimpan. Periksa kembali data.';
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Barang - Stok Sembako</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            margin: 0;
            padding: 30px;
        }
        .container {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
        }
        h1 { margin-top: 0; }
        label {
            display: block;
            margin-top: 14px;
            font-weight: bold;
        }
        input {
            box-sizing: border-box;
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        button, .back {
            display: inline-block;
            margin-top: 20px;
            padding: 11px 16px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
        }
        button {
            background: #2563eb;
            color: white;
        }
        .back {
            background: #e5e7eb;
            color: #111827;
        }
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 10px;
            border-radius: 6px;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Tambah Barang</h1>
    <p>Masukkan informasi barang yang akan disimpan.</p>

    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Kode Barang *</label>
        <input type="text" name="kode_barang" required>

        <label>Nama Barang *</label>
        <input type="text" name="nama_barang" required>

        <label>Kategori</label>
        <input type="text" name="kategori">

        <label>Harga Beli (Rp) *</label>
        <input type="number" name="harga_beli" min="0" step="0.01" required>

        <label>Harga Jual (Rp) *</label>
        <input type="number" name="harga_jual" min="0" step="0.01" required>

        <label>Stok Awal *</label>
        <input type="number" name="stok" min="0" step="1" required>

        <label>Satuan *</label>
        <input type="text" name="satuan" placeholder="Contoh: kg, liter, pcs" required>

        <button type="submit">Simpan Barang</button>
        <a class="back" href="index.php">Kembali</a>
    </form>
</div>
</body>
</html>
