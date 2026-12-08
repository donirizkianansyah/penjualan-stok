
<?php
require_once __DIR__ . '/auth.php';
requireRole(['admin']);
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

$nama = '';
$username = '';
$role = 'kasir';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'kasir';

    if (
        $nama === '' ||
        $username === '' ||
        !is_string($password) ||
        !in_array($role, ['admin', 'kasir'], true)
    ) {
        $error = 'Semua data wajib diisi dengan benar.';
    } elseif (
        strlen($nama) > 100 ||
        strlen($username) > 50 ||
        !preg_match('/\A[a-zA-Z0-9_.-]+\z/', $username)
    ) {
        $error = 'Nama maksimal 100 karakter dan username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } else {
        $stmt = $conn->prepare(
            "SELECT id_pengguna FROM pengguna WHERE username = ?"
        );
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $ada = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($ada) {
            $error = 'Username sudah digunakan. Silakan pilih username lain.';
        } else {
            $hashPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO pengguna (nama, username, password, role, status)
                 VALUES (?, ?, ?, ?, 'aktif')"
            );
            $stmt->bind_param(
                'ssss',
                $nama,
                $username,
                $hashPassword,
                $role
            );

            if ($stmt->execute()) {
                $stmt->close();
                header('Location: pengguna.php');
                exit;
            }

            $stmt->close();
            $error = 'Akun gagal dibuat. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Pengguna - Stok Sembako</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            padding: 20px;
        }
        .container {
            max-width: 500px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
        }
        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }
        input, select {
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
        .error {
            color: #b91c1c;
            background: #fee2e2;
            padding: 10px;
            border-radius: 6px;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Tambah Pengguna</h1>
    <p>Buat akun baru untuk admin atau kasir.</p>

    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="POST">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="nama">Nama lengkap</label>
        <input
            type="text"
            id="nama"
            name="nama"
            maxlength="100"
            value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="username">Username</label>
        <input
            type="text"
            id="username"
            name="username"
            maxlength="50"
            pattern="[a-zA-Z0-9_.-]+"
            value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            minlength="8"
            autocomplete="new-password"
            required
        >

        <label for="role">Hak akses</label>
        <select id="role" name="role" required>
            <option value="kasir" <?= $role === 'kasir' ? 'selected' : '' ?>>
                Kasir
            </option>
            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>
                Admin
            </option>
        </select>

        <button type="submit">Simpan Pengguna</button>
        <a class="back" href="pengguna.php">Kembali</a>
    </form>
</div>
</body>
</html>
