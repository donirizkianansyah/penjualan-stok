
<?php
require_once __DIR__ . '/auth.php';
requireRole(['admin']);
require_once __DIR__ . '/config/database.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Periksa token CSRF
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
    exit('Permintaan ditolak. Token keamanan tidak valid. Silakan kembali ke dashboard dan coba lagi.');
}


$id = filter_input(INPUT_POST, 'id_barang', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $conn->prepare(
    "DELETE FROM barang WHERE id_barang = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    $stmt->close();
    header('Location: index.php?pesan=hapus_sukses');
    exit;
}

$stmt->close();
header('Location: index.php?pesan=hapus_gagal');
exit;
?>
