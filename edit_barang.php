
<?php
require_once __DIR__ . '/auth.php';
requireRole(['admin']);
require_once __DIR__ . '/config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit('ID barang tidak valid. Silakan kembali ke dashboard.');
}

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
        (float)$stok != (int)$stok ||
        (float)$stok < 0
    ) {
        $error = 'Harga harus berupa angka nonnegatif dan stok harus bilangan bulat nonnegatif.';
    } else {
        $hargaBeli = (float)$hargaBeli;
        $hargaJual = (float)$hargaJual;
        $stok = (int)$stok;

        $stmt = $conn->prepare(
            "UPDATE barang
             SET kode_barang = ?, nama_barang = ?, kategori = ?,
                 harga_beli = ?, harga_jual = ?, stok = ?, satuan = ?
             WHERE id_barang = ?"
        );

        $stmt->bind_param(
            "sssddisi",
            $kode,
            $nama,
            $kategori,
            $hargaBeli,
            $hargaJual,
            $stok,
            $satuan,
            $id
        );

        if ($stmt->execute()) {
            $stmt->close();
            header('Location: index.php');
            exit;
        }

        if ($stmt->errno === 1062) {
            $error = 'Kode barang sudah digunakan barang lain.';
        } else {
            $error = 'Barang gagal diperbarui. Silakan coba lagi.';
        }

        $stmt->close();
    }
}

$stmt = $conn->prepare(
    "SELECT * FROM barang WHERE id_barang = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$barang = $result->fetch_assoc();
$stmt->close();

if (!$barang) {
    exit('Barang tidak ditemukan. Silakan kembali ke dashboard.');
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Barang - Stok Sembako</title>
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
    <h1>Edit Barang</h1>
    <p>Ubah informasi barang di bawah ini.</p>

    <?php if ($error !== ''): ?>
        <p class="error"><?= h($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Kode Barang *</label>
        <input name="kode_barang" value="<?= h($barang['kode_barang']) ?>" required>

        <label>Nama Barang *</label>
        <input name="nama_barang" value="<?= h($barang['nama_barang']) ?>" required>

        <label>Kategori</label>
        <input name="kategori" value="<?= h($barang['kategori'] ?? '') ?>">

        <label>Harga Beli (Rp) *</label>
        <input type="number" name="harga_beli" min="0" step="0.01"
               value="<?= h($barang['harga_beli']) ?>" required>

        <label>Harga Jual (Rp) *</label>
        <input type="number" name="harga_jual" min="0" step="0.01"
               value="<?= h($barang['harga_jual']) ?>" required>

        <label>Stok *</label>
        <input type="number" name="stok" min="0" step="1"
               value="<?= h($barang['stok']) ?>" required>

        <label>Satuan *</label>
        <input name="satuan" value="<?= h($barang['satuan']) ?>" required>

        <button type="submit">Simpan Perubahan</button>
        <a class="back" href="index.php">Kembali</a>
    </form>
</div>
</body>
</html>
