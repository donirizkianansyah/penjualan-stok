```php
<?php
require_once __DIR__ . '/auth.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require_once __DIR__ . '/config/database.php';

// Mengambil data barang
$sql = "SELECT * FROM barang ORDER BY id_barang ASC";
$resultBarang = $conn->query($sql);

// Menghitung jumlah jenis barang
$resultJenis = $conn->query("SELECT COUNT(*) AS total FROM barang");
$totalJenis = (int) $resultJenis->fetch_assoc()['total'];

// Menghitung total stok seluruh barang
$resultStok = $conn->query("SELECT COALESCE(SUM(stok), 0) AS total FROM barang");
$totalStok = (int) $resultStok->fetch_assoc()['total'];

 // Menghitung jumlah barang dengan stok menipis
$resultStokMenipis = $conn->query(
    "SELECT COUNT(*) AS total
     FROM barang
     WHERE stok > 0 AND stok <= 5"
);
$totalStokMenipis = (int) $resultStokMenipis->fetch_assoc()['total'];

// Menghitung jumlah barang yang stoknya habis
$resultStokHabis = $conn->query(
    "SELECT COUNT(*) AS total
     FROM barang
     WHERE stok = 0"
);
$totalStokHabis = (int) $resultStokHabis->fetch_assoc()['total'];
// Mengambil daftar barang dengan stok menipis
$resultPeringatanStok = $conn->query(
    "SELECT kode_barang, nama_barang, stok, satuan
     FROM barang
     WHERE stok <= 5
     ORDER BY stok ASC, nama_barang ASC"
);
// Menghitung transaksi hari ini
$resultTransaksi = $conn->query(
    "SELECT COUNT(*) AS total
     FROM transaksi
     WHERE DATE(tanggal_transaksi) = CURDATE()"
);
$totalTransaksi = (int) $resultTransaksi->fetch_assoc()['total'];

// Menghitung penjualan hari ini
$resultPenjualan = $conn->query(
    "SELECT COALESCE(SUM(total_harga), 0) AS total
     FROM transaksi
     WHERE DATE(tanggal_transaksi) = CURDATE()"
);
$totalPenjualan = (float) $resultPenjualan->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Stok Sembako</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 230px;
            height: 100vh;
            background: #0f172a;
            color: white;
            padding: 24px 16px;
        }

        .sidebar h2 {
            font-size: 21px;
            margin: 0 0 32px;
        }

        .sidebar a {
            display: block;
            padding: 13px;
            margin-bottom: 8px;
            border-radius: 7px;
            color: #cbd5e1;
            text-decoration: none;
        }

        .sidebar a.active,
        .sidebar a:hover {
            background: #2563eb;
            color: white;
        }

        .main {
            margin-left: 230px;
            padding: 28px;
        }

        .header {
            background: white;
            padding: 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            border: 1px solid #e2e8f0;
        }

        .header h1 {
            margin: 0 0 8px;
            font-size: 27px;
        }

        .header p {
            margin: 0;
            color: #64748b;
        }
        
.info-pengguna {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #e2e8f0;
    font-size: 14px;
}

.btn-logout {
    background: #fee2e2;
    color: #b91c1c;
}

        .cards {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        .card p {
            color: #64748b;
            margin: 0 0 12px;
        }

        .card h2 {
            margin: 0;
            font-size: 27px;
            overflow-wrap: anywhere;
        }

        .panel {
            background: white;
            padding: 22px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            overflow-x: auto;
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .panel-header h2 {
            margin: 0;
            font-size: 20px;
        }

        .btn {
            display: inline-block;
            border: none;
            padding: 9px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            cursor: pointer;
        }

        .btn-tambah {
            background: #2563eb;
            color: white;
        }

        .btn-edit {
            background: #fef3c7;
            color: #92400e;
        }

        .btn-hapus {
            background: #fee2e2;
            color: #b91c1c;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 760px;
        }

        th, td {
            text-align: left;
            padding: 13px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        th {
            background: #f8fafc;
            color: #475569;
            font-size: 13px;
        }

        td {
            font-size: 14px;
        }

        .status-tersedia {
            display: inline-block;
            color: #15803d;
            background: #dcfce7;
            padding: 5px 9px;
            border-radius: 5px;
            font-size: 12px;
        }

        .status-habis {
            display: inline-block;
            color: #b91c1c;
            background: #fee2e2;
            padding: 5px 9px;
            border-radius: 5px;
            font-size: 12px;
        }

        .aksi {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .aksi form {
            margin: 0;
        }

        .kosong {
            text-align: center;
            color: #64748b;
            padding: 24px;
        }

        @media (max-width: 800px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .sidebar a {
                display: inline-block;
                padding: 10px;
            }

            .main {
                margin-left: 0;
                padding: 16px;
            }

            .cards {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">
    <h2>📦 Stok Sembako</h2>

    <a href="index.php" class="active">Dashboard</a>
    <a href="index.php">Data Barang</a>
    <a href="transaksi.php">Penjualan</a>
    <a href="riwayat_transaksi.php">Riwayat Penjualan</a>

    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <a href="pengguna.php">Kelola Pengguna</a>
        <a href="laporan_penjualan.php">Laporan Penjualan</a>
    <?php endif; ?>
</aside>

    <main class="main">

<header class="header">
    <h1>Dashboard</h1>
    <p>Sistem Informasi Penjualan dan Stok Barang</p>

    <div class="info-pengguna">
        <span>
            Login sebagai:
            <strong><?= htmlspecialchars($_SESSION['nama'] ?? 'Pengguna', ENT_QUOTES, 'UTF-8') ?></strong>
            (<?= htmlspecialchars(ucfirst($_SESSION['role'] ?? 'pengguna'), ENT_QUOTES, 'UTF-8') ?>)
        </span>

        <a href="logout.php" class="btn btn-logout"
           onclick="return confirm('Yakin ingin logout?');">
            Logout
        </a>
    </div>
</header>

        <section class="cards">

            <div class="card">
                <p>Total Jenis Barang</p>
                <h2><?= number_format($totalJenis, 0, ',', '.') ?></h2>
            </div>

            <div class="card">
                <p>Total Stok Barang</p>
                <h2><?= number_format($totalStok, 0, ',', '.') ?></h2>
            </div>

            <div class="card">
                <p>Transaksi Hari Ini</p>
                <h2><?= number_format($totalTransaksi, 0, ',', '.') ?></h2>
            </div>

            <div class="card">
                <p>Penjualan Hari Ini</p>
                <h2>Rp <?= number_format($totalPenjualan, 0, ',', '.') ?></h2>
            </div>
            <div class="card">
    <p>Barang dengan Stok Menipis</p>
    <h2><?= number_format($totalStokMenipis, 0, ',', '.') ?></h2>
</div>

<div class="card">
    <p>Barang dengan Stok Habis</p>
    <h2><?= number_format($totalStokHabis, 0, ',', '.') ?></h2>
</div>

        </section>
        <section class="panel" style="margin-bottom: 24px;">
    <div class="panel-header">
        <h2>⚠️ Peringatan Stok Barang</h2>
    </div>

    <?php if ($resultPeringatanStok && $resultPeringatanStok->num_rows > 0): ?>
        <table style="min-width: 500px;">
            <thead>
                <tr>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Sisa Stok</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php while ($peringatan = $resultPeringatanStok->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($peringatan['kode_barang'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($peringatan['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= (int) $peringatan['stok'] ?>
                            <?= htmlspecialchars($peringatan['satuan'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?php if ((int) $peringatan['stok'] === 0): ?>
                                <span class="status-habis">Stok Habis</span>
                            <?php else: ?>
                                <span class="status-habis">Stok Menipis</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Semua barang memiliki stok di atas 5 unit.</p>
    <?php endif; ?>
</section>

        <section class="panel">

            <div class="panel-header">
    <h2>Daftar Barang</h2>

    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <a href="tambah_barang.php" class="btn btn-tambah">
            + Tambah Barang
        </a>
    <?php endif; ?>
</div>

            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Harga Jual</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
    <th>Aksi</th>
<?php endif; ?>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($resultBarang && $resultBarang->num_rows > 0): ?>
                        <?php while ($barang = $resultBarang->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($barang['kode_barang']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($barang['nama_barang']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($barang['kategori'] ?? '-') ?>
                                </td>

                                <td>
                                    Rp <?= number_format(
                                        (float) $barang['harga_jual'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>
                                </td>

                                <td>
                                    <?= (int) $barang['stok'] ?>
                                    <?= htmlspecialchars($barang['satuan']) ?>
                                </td>

                                <td>
                                    <?php if ((int) $barang['stok'] > 0): ?>
                                        <span class="status-tersedia">Tersedia</span>
                                    <?php else: ?>
                                        <span class="status-habis">Stok Habis</span>
                                    <?php endif; ?>
                                </td>

<?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
    <td>
        <div class="aksi">
            <a
                class="btn btn-edit"
                href="edit_barang.php?id=<?= (int) $barang['id_barang'] ?>"
            >
                Edit
            </a>

            <form
                action="hapus_barang.php"
                method="POST"
                onsubmit="return confirm('Yakin ingin menghapus barang ini?');"
            >
                <input
                    type="hidden"
                    name="id_barang"
                    value="<?= (int) $barang['id_barang'] ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <button class="btn btn-hapus" type="submit">
                    Hapus
                </button>
            </form>
        </div>
    </td>
<?php endif; ?>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= (($_SESSION['role'] ?? '') === 'admin') ? 7 : 6 ?>" class="kosong">
                                Belum ada data barang.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        </section>

    </main>

</body>
</html>
```