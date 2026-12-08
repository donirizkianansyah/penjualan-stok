
<?php
require_once __DIR__ . '/auth.php';
requireRole(['admin', 'kasir']);
require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: transaksi.php');
    exit;
}

// Validasi token keamanan CSRF
$token = $_POST['csrf_token'] ?? '';
$tokenSesi = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !is_string($tokenSesi) ||
    $token === '' ||
    $tokenSesi === '' ||
    !hash_equals($tokenSesi, $token)
) {
    http_response_code(403);
    exit('Token keamanan tidak valid. Silakan kembali dan coba lagi.');
}

// Validasi input
$idBarang = filter_input(INPUT_POST, 'id_barang', FILTER_VALIDATE_INT);
$jumlah = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_INT);
$metodePembayaran = $_POST['metode_pembayaran'] ?? '';

$metodeValid = ['QRIS', 'Tunai', 'Transfer'];

if (!in_array($metodePembayaran, $metodeValid, true)) {
    exit('Metode pembayaran tidak valid. <a href="transaksi.php">Kembali</a>');
}
$jenisPelanggan = $_POST['jenis_pelanggan'] ?? '';

$jenisPelangganValid = [
    'Pelanggan Umum',
    'Pelanggan Tetap',
    'Warung Mitra'
];

if (!in_array($jenisPelanggan, $jenisPelangganValid, true)) {
    exit('Jenis pelanggan tidak valid. <a href="transaksi.php">Kembali</a>');
}

if (!$idBarang || $idBarang < 1 || !$jumlah || $jumlah < 1) {
    exit('Barang atau jumlah tidak valid. <a href="transaksi.php">Kembali</a>');
}

// Ambil ID pengguna yang sedang login
$idPengguna = filter_var(
    $_SESSION['id_pengguna'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$idPengguna || $idPengguna < 1) {
    exit('ID pengguna tidak valid. Silakan login kembali.');
}

try {
    $conn->begin_transaction();

    // Ambil harga, harga pokok, dan stok barang.
    // FOR UPDATE mencegah stok berubah bersamaan saat transaksi.
    $stmt = $conn->prepare(
        "SELECT harga_jual, harga_beli, stok
         FROM barang
         WHERE id_barang = ?
         FOR UPDATE"
    );
    $stmt->bind_param("i", $idBarang);
    $stmt->execute();
    $barang = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$barang) {
        throw new Exception('Barang tidak ditemukan.');
    }

    $stokAwal = (int) $barang['stok'];

    if ($jumlah > $stokAwal) {
        throw new Exception(
            'Stok tidak mencukupi. Stok tersedia: ' . $stokAwal
        );
    }

    $harga = (float) $barang['harga_jual'];
    $hargaPokok = (float) $barang['harga_beli'];

    $total = $harga * $jumlah;
    $estimasiHargaPokok = $hargaPokok * $jumlah;
    $estimasiLaba = $total - $estimasiHargaPokok;
    $stokTersisa = $stokAwal - $jumlah;

    // Simpan transaksi utama.
$stmt = $conn->prepare(
    "INSERT INTO transaksi
     (total_harga, id_pengguna, metode_pembayaran, jenis_pelanggan)
     VALUES (?, ?, ?, ?)"
);

$stmt->bind_param(
    "diss",
    $total,
    $idPengguna,
    $metodePembayaran,
    $jenisPelanggan
);

$stmt->execute();

$idTransaksi = $conn->insert_id;
$stmt->close();

    // Simpan detail dan referensi kondisi barang saat transaksi.
    $stmt = $conn->prepare(
        "INSERT INTO detail_transaksi
         (
             id_transaksi,
             id_barang,
             jumlah,
             harga_satuan,
             subtotal,
             harga_pokok_satuan,
             estimasi_harga_pokok,
             estimasi_laba,
             stok_awal_referensi,
             stok_tersisa_referensi
         )
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "iiidddddii",
        $idTransaksi,
        $idBarang,
        $jumlah,
        $harga,
        $total,
        $hargaPokok,
        $estimasiHargaPokok,
        $estimasiLaba,
        $stokAwal,
        $stokTersisa
    );

    $stmt->execute();
    $stmt->close();

    // Kurangi stok barang.
    $stmt = $conn->prepare(
        "UPDATE barang
         SET stok = stok - ?
         WHERE id_barang = ? AND stok >= ?"
    );
    $stmt->bind_param("iii", $jumlah, $idBarang, $jumlah);
    $stmt->execute();

    if ($stmt->affected_rows !== 1) {
        $stmt->close();
        throw new Exception('Stok gagal diperbarui.');
    }

    $stmt->close();

    // Simpan semua perubahan sekaligus.
    $conn->commit();

    header('Location: transaksi.php?status=sukses');
    exit;

} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(400);

    echo '<h2>Transaksi tidak berhasil</h2>';
    echo '<p>' . htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    ) . '</p>';
    echo '<a href="transaksi.php">Kembali ke transaksi</a>';
}
?>
