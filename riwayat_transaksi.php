
<?php
require_once __DIR__ . '/auth.php';
requireRole(['admin', 'kasir']);
require_once __DIR__ . '/config/database.php';

$sql = "SELECT
            t.id_transaksi,
            t.tanggal_transaksi,
            t.total_harga,
            t.metode_pembayaran,
            t.jenis_pelanggan,
            b.nama_barang,
            dt.jumlah,
            dt.harga_satuan,
            dt.subtotal
        FROM transaksi t
        JOIN detail_transaksi dt
            ON t.id_transaksi = dt.id_transaksi
        JOIN barang b
            ON dt.id_barang = b.id_barang
        ORDER BY t.id_transaksi DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
            background: #f4f6f9;
        }

        h1 {
            color: #222;
        }

        .tombol {
            display: inline-block;
            padding: 10px 15px;
            margin-bottom: 20px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }

        th {
            background: #2563eb;
            color: white;
        }

        tr:nth-child(even) {
            background: #f2f2f2;
        }
    </style>
</head>
<body>

    <h1>Riwayat Transaksi Penjualan</h1>

    <a class="tombol" href="index.php">Kembali ke Dashboard</a>

    <table>
        <thead>
            <tr>
                <th>ID Transaksi</th>
                <th>Tanggal</th>
                <th>Nama Barang</th>
                <th>Jumlah</th>
                <th>Harga Satuan</th>
                <th>Subtotal</th>
                <th>Metode Pembayaran</th>
                <th>Jenis Pelanggan</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$row['id_transaksi'] ?></td>
                        <td><?= htmlspecialchars($row['tanggal_transaksi']) ?></td>
                        <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                        <td><?= (int)$row['jumlah'] ?></td>
                        <td>Rp<?= number_format((float)$row['harga_satuan'], 0, ',', '.') ?></td>
                        <td>Rp<?= number_format((float)$row['subtotal'], 0, ',', '.') ?></td>
                        <td><?= htmlspecialchars($row['metode_pembayaran']) ?></td>
                        <td><?= htmlspecialchars($row['jenis_pelanggan']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8">Belum ada transaksi penjualan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>
