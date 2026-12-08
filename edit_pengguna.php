
<?php
require_once __DIR__ . '/auth.php';
requireRole(['admin']);
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit('ID pengguna tidak valid. <a href="pengguna.php">Kembali</a>');
}

$stmt = $conn->prepare(
    "SELECT id_pengguna, nama, username, role, status
     FROM pengguna WHERE id_pengguna = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$pengguna = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pengguna) {
    exit('Pengguna tidak ditemukan. <a href="pengguna.php">Kembali</a>');
}

$nama = $pengguna['nama'];
$username = $pengguna['username'];
$role = $pengguna['role'];
$status = $pengguna['status'];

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
        exit('Token keamanan tidak valid.');
    }

    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? '';
    $status = $_POST['status'] ?? '';
    $passwordBaru = $_POST['password_baru'] ?? '';

    if (
        $nama === '' ||
        $username === '' ||
        !in_array($role, ['admin', 'kasir'], true) ||
        !in_array($status, ['aktif', 'nonaktif'], true)
    ) {
        $error = 'Data pengguna tidak valid.';
    } elseif (
        strlen($nama) > 100 ||
        strlen($username) > 50 ||
        !preg_match('/\A[a-zA-Z0-9_.-]+\z/', $username)
    ) {
        $error = 'Nama atau username tidak sesuai ketentuan.';
    } elseif (!is_string($passwordBaru)) {
        $error = 'Password baru tidak valid.';
    } elseif ($passwordBaru !== '' && strlen($passwordBaru) < 8) {
        $error = 'Password baru minimal 8 karakter.';
    } elseif ((int)$id === (int)$_SESSION['id_pengguna'] &&
              ($status !== 'aktif' || $role !== 'admin')) {
        $error = 'Anda tidak dapat menonaktifkan diri sendiri atau mengubah role sendiri dari admin.';
    } else {
        $stmt = $conn->prepare(
            "SELECT id_pengguna FROM pengguna
             WHERE username = ? AND id_pengguna != ?"
        );
        $stmt->bind_param('si', $username, $id);
        $stmt->execute();
        $usernameDipakai = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($usernameDipakai) {
            $error = 'Username sudah digunakan oleh pengguna lain.';
        } else {
            if ($passwordBaru !== '') {
                $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "UPDATE pengguna
                     SET nama = ?, username = ?, role = ?, status = ?, password = ?
                     WHERE id_pengguna = ?"
                );
                $stmt->bind_param(
                    'sssssi',
                    $nama,
                    $username,
                    $role,
                    $status,
                    $hash,
                    $id
                );
            } else {
                $stmt = $conn->prepare(
                    "UPDATE pengguna
                     SET nama = ?, username = ?, role = ?, status = ?
                     WHERE id_pengguna = ?"
                );
                $stmt->bind_param(
                    'ssssi',
                    $nama,
                    $username,
                    $role,
                    $status,
                    $id
                );
            }

            if ($stmt->execute()) {
                $stmt->close();
                header('Location: pengguna.php');
                exit;
            }

            $stmt->close();
            $error = 'Data gagal diperbarui. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Pengguna - Stok Sembako</title>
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
    <h1>Edit Pengguna</h1>

    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <label for="nama">Nama lengkap</label>
        <input type="text" id="nama" name="nama" maxlength="100"
               value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>" required>

        <label for="username">Username</label>
        <input type="text" id="username" name="username" maxlength="50"
               pattern="[a-zA-Z0-9_.-]+"
               value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" required>

        <label for="role">Hak akses</label>
        <select id="role" name="role" required>
            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
            <option value="kasir" <?= $role === 'kasir' ? 'selected' : '' ?>>Kasir</option>
        </select>

        <label for="status">Status akun</label>
        <select id="status" name="status" required>
            <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>

        <label for="password_baru">Password baru (opsional)</label>
        <input type="password" id="password_baru" name="password_baru"
               minlength="8" autocomplete="new-password">
        <small>Kosongkan jika password tidak ingin diubah.</small>

        <br>
        <button type="submit">Simpan Perubahan</button>
        <a class="back" href="pengguna.php">Kembali</a>
    </form>
</div>
</body>
</html>
