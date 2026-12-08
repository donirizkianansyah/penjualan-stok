
<?php
require_once __DIR__ . '/auth.php';
requireRole(['admin', 'kasir']);
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require_once __DIR__ . '/config/database.php';

$sql = "SELECT id_barang, kode_barang, nama_barang, harga_jual, stok, satuan
        FROM barang ORDER BY nama_barang ASC";
$resultBarang = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Transaksi Penjualan - Stok Sembako</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            padding: 30px;
        }
        .container {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
        }
        label {
            display: block;
            margin-top: 16px;
            font-weight: bold;
        }
        select, input {
            box-sizing: border-box;
            width: 100%;
            padding: 11px;
            margin-top: 6px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        button, .back {
            display: inline-block;
            margin-top: 20px;
            padding: 11px 16px;
            border: 0;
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
        .info {
            margin-top: 18px;
            padding: 12px;
            background: #eff6ff;
            border-radius: 6px;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Transaksi Penjualan</h1>
    <p>Pilih barang dan masukkan jumlah yang dijual.</p>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'sukses'): ?>
        <p style="color:green;">Transaksi berhasil disimpan dan stok diperbarui.</p>
    <?php endif; ?>

    <?php if ($resultBarang && $resultBarang->num_rows > 0): ?>
    <form action="proses_transaksi.php" method="POST">

<input
    type="hidden"
    name="csrf_token"
    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
>

<label>Barang</label>
        <select name="id_barang" id="barang" required>
            <option value="">-- Pilih barang --</option>
            <?php while ($b = $resultBarang->fetch_assoc()): ?>
                <option
                    value="<?= (int)$b['id_barang'] ?>"
                    data-harga="<?= (float)$b['harga_jual'] ?>"
                    data-stok="<?= (int)$b['stok'] ?>"
                    data-satuan="<?= htmlspecialchars($b['satuan'], ENT_QUOTES, 'UTF-8') ?>"
                    <?= (int)$b['stok'] < 1 ? 'disabled' : '' ?>
                >
                    <?= htmlspecialchars($b['kode_barang']) ?> -
                    <?= htmlspecialchars($b['nama_barang']) ?>
                    (stok: <?= (int)$b['stok'] ?>)
                </option>
            <?php endwhile; ?>
        </select>

        <label>Jumlah</label>
        <input type="number" name="jumlah" id="jumlah"
               min="1" step="1" required>
               <label>Metode Pembayaran</label>
<select name="metode_pembayaran" required>
    <option value="">-- Pilih Metode Pembayaran --</option>
    <option value="QRIS">QRIS</option>
    <option value="Tunai">Tunai</option>
    <option value="Transfer">Transfer</option>
</select>
<label>Jenis Pelanggan</label>
<select name="jenis_pelanggan" required>
    <option value="Pelanggan Umum">Pelanggan Umum</option>
    <option value="Pelanggan Tetap">Pelanggan Tetap</option>
    <option value="Warung Mitra">Warung Mitra</option>
</select>

        <div class="info">
            <p>Harga satuan: <strong id="harga">Rp 0</strong></p>
            <p>Stok tersedia: <strong id="stok">-</strong></p>
            <p>Perkiraan total: <strong id="total">Rp 0</strong></p>
        </div>

        <button type="submit">Simpan Penjualan</button>
        <a class="back" href="index.php">Kembali</a>
    </form>
    <?php else: ?>
        <p>Belum ada barang yang tersedia untuk dijual.</p>
        <a class="back" href="index.php">Kembali</a>
    <?php endif; ?>
</div>

<script>
const pilihan = document.getElementById('barang');
const jumlah = document.getElementById('jumlah');

function hitungTotal() {
    const opt = pilihan.options[pilihan.selectedIndex];
    const harga = Number(opt.dataset.harga || 0);
    const stok = Number(opt.dataset.stok || 0);
    const qty = Number(jumlah.value || 0);

    document.getElementById('harga').textContent =
        'Rp ' + harga.toLocaleString('id-ID');

    document.getElementById('stok').textContent =
        pilihan.value ? stok + ' ' + (opt.dataset.satuan || '') : '-';

    document.getElementById('total').textContent =
        'Rp ' + (harga * qty).toLocaleString('id-ID');

    jumlah.max = stok > 0 ? stok : '';
}

pilihan.addEventListener('change', hitungTotal);
jumlah.addEventListener('input', hitungTotal);
</script>
</body>
</html>
