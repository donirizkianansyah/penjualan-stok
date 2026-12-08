
<?php
require_once __DIR__ . '/auth.php';
requireRole(['admin']);
require_once __DIR__ . '/config/database.php';

$tanggalAwal = $_GET['tanggal_awal'] ?? date('Y-m-01');
$tanggalAkhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');

$validTanggal = function ($tanggal) {
    if (!is_string($tanggal)) {
        return false;
    }

    $hasil = DateTime::createFromFormat('!Y-m-d', $tanggal);

    return $hasil && $hasil->format('Y-m-d') === $tanggal;
};

$error = '';
$transaksi = [];
$jumlahTransaksi = 0;
$totalPendapatan = 0;

if (!$validTanggal($tanggalAwal) || !$validTanggal($tanggalAkhir)) {
    $error = 'Format tanggal tidak valid.';
} elseif ($tanggalAwal > $tanggalAkhir) {
    $error = 'Tanggal awal tidak boleh melebihi tanggal akhir.';
} else {
    $stmt = $conn->prepare(
        
"SELECT
    t.id_transaksi,
    t.tanggal_transaksi,
    t.total_harga,
    t.metode_pembayaran,
    t.jenis_pelanggan,
    p.nama AS nama_kasir,

    dt.id_detail,
    dt.id_barang,
    dt.jumlah,
    dt.harga_satuan,
    dt.subtotal,
    dt.estimasi_harga_pokok,
    dt.estimasi_laba,
    dt.stok_awal_referensi,
    dt.stok_tersisa_referensi,

    b.kode_barang,
    b.nama_barang,
    b.kategori,
    b.satuan

 FROM transaksi AS t

 LEFT JOIN detail_transaksi AS dt
    ON t.id_transaksi = dt.id_transaksi

 LEFT JOIN barang AS b
    ON dt.id_barang = b.id_barang

 LEFT JOIN pengguna AS p
    ON t.id_pengguna = p.id_pengguna

 WHERE t.tanggal_transaksi >= ?
   AND t.tanggal_transaksi < DATE_ADD(?, INTERVAL 1 DAY)

 ORDER BY t.tanggal_transaksi DESC, dt.id_detail ASC"

    );

    $stmt->bind_param('ss', $tanggalAwal, $tanggalAkhir);
    $stmt->execute();

    $hasil = $stmt->get_result();

    $idTransaksiDihitung = [];

while ($baris = $hasil->fetch_assoc()) {
    $transaksi[] = $baris;

    $id = (int) $baris['id_transaksi'];

    if (!isset($idTransaksiDihitung[$id])) {
        $idTransaksiDihitung[$id] = true;
        $jumlahTransaksi++;
        $totalPendapatan += (float) $baris['total_harga'];
    }
}

    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Penjualan - Stok Sembako</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 24px;
            border-radius: 12px;
        }
        .filter {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: end;
        }
        .filter div {
            flex: 1;
            min-width: 180px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
        }
        input {
            box-sizing: border-box;
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        button, .back {
            display: inline-block;
            padding: 11px 15px;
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
        .ringkasan {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin: 24px 0;
        }
        .kartu {
            flex: 1;
            min-width: 180px;
            background: #eff6ff;
            padding: 18px;
            border-radius: 8px;
        }
        .angka {
            font-size: 22px;
            font-weight: bold;
            margin-top: 8px;
        }
        .table-wrapper {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }
        th, td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f3f4f6;
        }
        .error {
            color: #b91c1c;
            background: #fee2e2;
            padding: 12px;
            border-radius: 6px;
        }
        .kosong {
            text-align: center;
            color: #666;
        }
        
.subjudul {
    color: #64748b;
    margin-top: -12px;
}

.periode {
    margin: 18px 0;
    padding: 12px;
    background: #eff6ff;
    border-left: 4px solid #2563eb;
    border-radius: 4px;
}

/* Tombol PDF, Excel, dan CSV */
.aksi-laporan {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin: 12px 0;
    align-items: center;
}

.aksi-laporan button,
.aksi-laporan a {
    display: inline-block;
    box-sizing: border-box;
    padding: 11px 19px;
    border: none;
    border-radius: 6px;
    color: white;
    text-decoration: none;
    font-family: Arial, sans-serif;
    font-size: 16px;
    cursor: pointer;
}

.tombol-pdf {
    background: #2563eb;
}

.tombol-excel {
    background: #15803d;
}

.tombol-csv {
    background: #0369a1;
}

.aksi-laporan button:hover,
.aksi-laporan a:hover {
    opacity: 0.85;
}

@media print {

    @page {
        size: A4 landscape;
        margin: 12mm;
    }

    body {
        background: white !important;
        color: black !important;
        margin: 0;
        padding: 0;
    }

    .aksi-laporan,
.filter,
.btn,
nav,
.sidebar,
.back {
    display: none !important;
}

    .container {
        width: 100% !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        box-shadow: none !important;
        border: none !important;
    }

    table {
        width: 100% !important;
        border-collapse: collapse;
    }

    thead {
        display: table-header-group;
    }

    tr {
        page-break-inside: avoid;
    }

    th,
    td {
        border: 1px solid #999 !important;
        color: black !important;
        padding: 8px !important;
    }

    .ringkasan {
        display: flex;
        gap: 12px;
        margin: 12px 0;
    }

    .kartu {
        background: white !important;
        border: 1px solid #999;
        padding: 10px;
    }

    .angka {
        font-size: 18px;
    }

    h1, h2 {
        margin-bottom: 8px;
    }

    .table-wrapper {
        overflow: visible !important;
    }

    table {
        font-size: 10px;
        table-layout: auto;
    }

    th, td {
        padding: 6px !important;
        overflow-wrap: anywhere;
    }

    h1,
    h2,
    p {
        color: black !important;
    }
}

    </style>
</head>
<body>
<div class="container">
    
<h1>Stok Sembako</h1>
<p class="subjudul">Sistem Informasi Penjualan dan Stok Barang</p>

<h2>Laporan Penjualan</h2>

<p class="periode">
    Periode:
    <strong>
        <?= htmlspecialchars(
            date('d-m-Y', strtotime($tanggalAwal)),
            ENT_QUOTES,
            'UTF-8'
        ) ?>
        s.d.
        <?= htmlspecialchars(
            date('d-m-Y', strtotime($tanggalAkhir)),
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </strong>
</p>


<?php
$parameterEkspor = http_build_query([
    'tanggal_awal' => $tanggalAwal,
    'tanggal_akhir' => $tanggalAkhir
]);
?>

<div class="aksi-laporan">

    <button type="button"
            onclick="window.print()"
            class="tombol-pdf">
        Cetak / Simpan PDF
    </button>

    <a class="tombol-excel"
       href="export_laporan.php?<?= $parameterEkspor ?>&format=xlsx">
        Unduh Excel
    </a>

    <a class="tombol-csv"
       href="export_laporan.php?<?= $parameterEkspor ?>&format=csv">
        Unduh CSV
    </a>

</div>

<p>Laporan jumlah transaksi dan pendapatan berdasarkan periode tanggal.</p>

    <form method="GET" class="filter">
        <div>
            <label for="tanggal_awal">Tanggal awal</label>
            <input type="date" id="tanggal_awal" name="tanggal_awal"
                   value="<?= htmlspecialchars($tanggalAwal, ENT_QUOTES, 'UTF-8') ?>"
                   required>
        </div>

        <div>
            <label for="tanggal_akhir">Tanggal akhir</label>
            <input type="date" id="tanggal_akhir" name="tanggal_akhir"
                   value="<?= htmlspecialchars($tanggalAkhir, ENT_QUOTES, 'UTF-8') ?>"
                   required>
        </div>

        <button type="submit">Tampilkan Laporan</button>
    </form>

    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php else: ?>
        <div class="ringkasan">
            <div class="kartu">
                Jumlah transaksi
                <div class="angka"><?= $jumlahTransaksi ?></div>
            </div>

            <div class="kartu">
                Total pendapatan
                <div class="angka">
                    Rp <?= number_format($totalPendapatan, 0, ',', '.') ?>
                </div>
            </div>
        </div>
        
<h2>Rincian Barang Terjual</h2>

<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>ID Transaksi</th>
                <th>Tanggal</th>
                <th>Kode Barang</th>
                <th>Nama Barang</th>
                <th>Jumlah</th>
                <th>Harga Satuan</th>
                <th>Subtotal</th>
                <th>Metode Pembayaran</th>
                <th>Jenis Pelanggan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($transaksi) > 0): ?>
                <?php foreach ($transaksi as $i => $t): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= (int) $t['id_transaksi'] ?></td>
                        <td>
                            <?= htmlspecialchars(
                                date('d-m-Y H:i', strtotime($t['tanggal_transaksi'])),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($t['kode_barang'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($t['nama_barang'] ?? 'Barang tidak tersedia', ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td><?= (int) ($t['jumlah'] ?? 0) ?></td>
                        <td>
                            Rp <?= number_format((float) ($t['harga_satuan'] ?? 0), 0, ',', '.') ?>
                        </td>
                        <td>
    Rp <?= number_format((float) ($t['subtotal'] ?? 0), 0, ',', '.') ?>
</td>

<td>
    <?= htmlspecialchars(
        $t['metode_pembayaran'] ?? '-',
        ENT_QUOTES,
        'UTF-8'
    ) ?>
</td>

<td>
    <?= htmlspecialchars(
        $t['jenis_pelanggan'] ?? '-',
        ENT_QUOTES,
        'UTF-8'
    ) ?>
</td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="10" class="kosong">
                        Tidak ada transaksi pada periode ini.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

    <?php endif; ?>

    <p style="margin-top: 24px;">
        <a class="back" href="index.php">Kembali ke Dashboard</a>
    </p>
</div>
</body>
</html>
