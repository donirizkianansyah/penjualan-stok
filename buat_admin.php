```php
<?php
require_once __DIR__ . '/config/database.php';

$nama = 'Administrator';
$username = 'admin';
$password = 'Admin123!';

// Periksa apakah username sudah digunakan
$stmt = $conn->prepare(
    "SELECT id_pengguna FROM pengguna WHERE username = ?"
);
$stmt->bind_param("s", $username);
$stmt->execute();
$hasil = $stmt->get_result();

if ($hasil->num_rows > 0) {
    exit('Akun admin sudah ada. File ini tidak membuat akun duplikat.');
}

$stmt->close();

// Buat hash password
$hashPassword = password_hash($password, PASSWORD_DEFAULT);
$role = 'admin';
$status = 'aktif';

$stmt = $conn->prepare(
    "INSERT INTO pengguna (nama, username, password, role, status)
     VALUES (?, ?, ?, ?, ?)"
);
$stmt->bind_param(
    "sssss",
    $nama,
    $username,
    $hashPassword,
    $role,
    $status
);

if ($stmt->execute()) {
    echo 'Akun admin berhasil dibuat.<br>';
    echo 'Username: admin<br>';
    echo 'Password awal: Admin123!<br>';
    echo 'Segera hapus file buat_admin.php setelah berhasil.';
} else {
    echo 'Gagal membuat akun admin.';
}

$stmt->close();
?>
```