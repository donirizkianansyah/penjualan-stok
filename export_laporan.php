
<?php
require_once __DIR__ . '/auth.php';
requireRole(['admin']);
require_once __DIR__ . '/config/database.php';

$format = $_GET['format'] ?? '';
$tanggalAwal = $_GET['tanggal_awal'] ?? date('Y-m-01');
$tanggalAkhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');

// Validasi format tanggal
$validTanggal = function ($tanggal) {
    if (!is_string($tanggal)) {
        return false;
    }

    $hasil = DateTime::createFromFormat('!Y-m-d', $tanggal);

    return $hasil && $hasil->format('Y-m-d') === $tanggal;
};

if (!in_array($format, ['csv', 'xlsx'], true)) {
    http_response_code(400);
    exit('Format ekspor tidak valid.');
}

if (!$validTanggal($tanggalAwal) || !$validTanggal($tanggalAkhir)) {
    http_response_code(400);
    exit('Format tanggal tidak valid.');
}

if ($tanggalAwal > $tanggalAkhir) {
    http_response_code(400);
    exit('Tanggal awal tidak boleh melebihi tanggal akhir.');
}

// Ambil data laporan
$sql = "SELECT
    t.id_transaksi,
    t.tanggal_transaksi,
    t.total_harga,
    t.metode_pembayaran,
    t.jenis_pelanggan,
    p.nama AS nama_kasir,

    dt.id_barang,
    dt.jumlah,
    dt.harga_satuan,
    dt.subtotal,
    dt.estimasi_harga_pokok,
    dt.estimasi_laba,
    dt.stok_awal_referensi,
    dt.stok_tersisa_referensi,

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

ORDER BY t.tanggal_transaksi DESC, dt.id_detail ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ss', $tanggalAwal, $tanggalAkhir);
$stmt->execute();

$hasil = $stmt->get_result();

// Judul kolom dataset
$header = [
    'ID_Transaksi',
    'Tanggal',
    'Bulan',
    'Tahun',
    'ID_Produk',
    'Nama_Produk',
    'Kategori',
    'Jumlah',
    'Satuan',
    'Harga_Satuan_Rp',
    'Subtotal_Rp',
    'Total_Penjualan_Rp',
    'Estimasi_Harga_Pokok_Rp',
    'Estimasi_Laba_Rp',
    'Metode_Pembayaran',
    'Jenis_Pelanggan',
    'Kasir',
    'Stok_Awal_Referensi',
    'Stok_Tersisa_Simulasi'
];

// Susun data
$data = [];

while ($baris = $hasil->fetch_assoc()) {
    $waktu = strtotime($baris['tanggal_transaksi']);

    $data[] = [
        (int) $baris['id_transaksi'],
        date('Y-m-d', $waktu),
        date('m', $waktu),
        date('Y', $waktu),
        $baris['id_barang'] !== null ? (int) $baris['id_barang'] : '',
        $baris['nama_barang'] ?? '',
        $baris['kategori'] ?? '',
        $baris['jumlah'] !== null ? (int) $baris['jumlah'] : '',
        $baris['satuan'] ?? '',
        $baris['harga_satuan'] ?? '',
        $baris['subtotal'] ?? '',
        $baris['total_harga'] ?? '',
        $baris['estimasi_harga_pokok'] ?? '',
        $baris['estimasi_laba'] ?? '',
        $baris['metode_pembayaran'] ?? '',
        $baris['jenis_pelanggan'] ?? '',
        $baris['nama_kasir'] ?? '',
        $baris['stok_awal_referensi'] ?? '',
        $baris['stok_tersisa_referensi'] ?? ''
    ];
}

$stmt->close();

// Nama file berdasarkan periode
$namaFile = 'laporan_penjualan_' . $tanggalAwal . '_sampai_' . $tanggalAkhir;

// Ekspor CSV
if ($format === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $namaFile . '.csv"');

    // BOM agar karakter Indonesia terbaca baik di Excel
    echo "\xEF\xBB\xBF";

    $output = fopen('php://output', 'w');

    fputcsv($output, $header, ',', '"', '');

    foreach ($data as $baris) {
        // Cegah teks dianggap sebagai rumus spreadsheet
        foreach ($baris as $i => $nilai) {
            if (
                is_string($nilai) &&
                preg_match('/^[\s]*[=+\-@]/u', $nilai)
            ) {
                $baris[$i] = "'" . $nilai;
            }
        }

        fputcsv($output, $baris, ',', '"', '');
    }

    fclose($output);
    exit;
}

// Ekspor Excel XLSX
require_once __DIR__ . '/vendor/autoload.php';

$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$sheet->setTitle('Laporan Penjualan');

// Tulis judul kolom
$sheet->fromArray($header, null, 'A1');

// Tulis isi data
if (count($data) > 0) {
    $sheet->fromArray($data, null, 'A2');
}

// Tebalkan judul kolom
$sheet->getStyle('A1:S1')->getFont()->setBold(true);

// Aktifkan filter dan kunci baris judul
$sheet->setAutoFilter('A1:S1');
$sheet->freezePane('A2');

// Sesuaikan lebar kolom
foreach (range('A', 'S') as $kolom) {
    $sheet->getColumnDimension($kolom)->setAutoSize(true);
}

// Format angka pada kolom harga dan jumlah
foreach (['H', 'J', 'K', 'L', 'M', 'N', 'R', 'S'] as $kolom) {
    $sheet->getStyle($kolom . ':' . $kolom)
        ->getNumberFormat()
        ->setFormatCode('#,##0.00');
}

// Kirim file Excel
if (ob_get_length()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $namaFile . '.xlsx"');
header('Cache-Control: max-age=0');

$writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
$writer->save('php://output');

exit;
