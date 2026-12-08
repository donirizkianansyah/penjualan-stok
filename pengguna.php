
<?php
require_once __DIR__ . '/auth.php';
requireRole(['admin']);
require_once __DIR__ . '/config/database.php';

$sql = "SELECT id_pengguna, nama, username, role, status, created_at
        FROM pengguna
        ORDER BY id_pengguna DESC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manajemen Pengguna - Stok Sembako</title>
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
        .table-wrapper {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        th {
            background: #f3f4f6;
        }
        .back {
            display: inline-block;
            padding: 10px 14px;
            background: #e5e7eb;
            color: #111827;
            text-decoration: none;
            border-radius: 6px;
        }
        .kosong {
            text-align: center;
            color: #666;
        }
    </style>
</head>
<body>
<div class="container">
<h1>Manajemen Pengguna</h1>
<p>Daftar akun admin dan kasir yang terdaftar dalam sistem.</p>

<p>
    <a href="tambah_pengguna.php"
       style="display:inline-block; padding:10px 15px; background:#2563eb; color:white; text-decoration:none; border-radius:6px;">
        + Tambah Pengguna
    </a>
</p>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Tanggal Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php $no = 1; ?>
                    <?php while ($p = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($p['username'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($p['role'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($p['status'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($p['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
    <a href="edit_pengguna.php?id=<?= (int)$p['id_pengguna'] ?>">
        Edit
    </a>
</td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="kosong">
                            Belum ada pengguna terdaftar.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p>
        <a class="back" href="index.php">Kembali ke Dashboard</a>
    </p>
</div>
</body>
</html>
