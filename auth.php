
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['id_pengguna'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

// Periksa apakah akun masih aktif dan role masih sesuai database.
$stmt = $conn->prepare(
    "SELECT nama, username, role, status
     FROM pengguna
     WHERE id_pengguna = ?
     LIMIT 1"
);

$idPengguna = (int) $_SESSION['id_pengguna'];
$stmt->bind_param('i', $idPengguna);
$stmt->execute();
$penggunaAktif = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$penggunaAktif || $penggunaAktif['status'] !== 'aktif') {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    header('Location: login.php');
    exit;
}

// Perbarui informasi akun dari database.
$_SESSION['nama'] = $penggunaAktif['nama'];
$_SESSION['username'] = $penggunaAktif['username'];
$_SESSION['role'] = $penggunaAktif['role'];

function requireRole(array $roles): void
{
    $rolePengguna = $_SESSION['role'] ?? '';

    if (!in_array($rolePengguna, $roles, true)) {
        http_response_code(403);
        exit('Akses ditolak. Anda tidak memiliki izin untuk membuka halaman ini.');
    }
}
