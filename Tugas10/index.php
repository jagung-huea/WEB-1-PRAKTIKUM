<?php
require_once __DIR__ . "/auth/session.php";
require_once __DIR__ . "/controller/book.php";

$session = new Session();

$token = $_SESSION['tugas9_token'] ??= bin2hex(random_bytes(32));
session_write_close();

$pesan = match (filter_input(INPUT_GET, 'status')) {
    'ditambah' => 'Buku berhasil ditambahkan.',
    'diubah' => 'Data buku berhasil diperbarui.',
    'dihapus' => 'Buku berhasil dihapus.',
    'tidak-ditemukan' => 'Buku tidak ditemukan.',
    'gagal' => 'Buku gagal dihapus.',
    default => ''
};
$datas = [];
$databaseGagal = false;

try {
    $book = new Book();
    $datas = $book->getAllBooks();
} catch (mysqli_sql_exception $error) {
    error_log($error->getMessage());
    http_response_code(503);
    $databaseGagal = true;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Data Buku - Perpustakaan</title>

  <style>
    * {
      box-sizing: border-box;
    }

    body {
      font-family: Arial, sans-serif;
      background-color: #f5f5f5;
      color: #333;
      margin: 0;
      padding: 40px 20px;
    }

    .container {
      max-width: 1100px;
      margin: auto;
    }

    .header {
      margin-bottom: 25px;
    }

    .welcome {
      color: #333;
      font-size: 16px;
      font-weight: 600;
      margin-bottom: 10px;
    }

    .judul-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 20px;
    }

    h1 {
      margin-top: 0;
      margin-bottom: 10px;
      font-size: 28px;
    }

    .form-logout {
      margin: 0;
      display: block;
    }

    .logout {
      background-color: #fce8e8;
      color: #982e24;
      padding: 10px 15px;
      border: none;
      border-radius: 5px;
      font-size: 14px;
      cursor: pointer;
    }

    .logout:hover {
      background-color: #f5d5d5;
    }

    a,
    button {
      cursor: pointer;
    }

    :focus-visible {
      outline: 2px solid #333;
      outline-offset: 2px;
    }

    .tambah {
      display: inline-flex;
      align-items: center;
      background-color: #333;
      color: white;
      text-decoration: none;
      padding: 10px 15px;
      border-radius: 5px;
      font-size: 14px;
      margin-top: 10px;
    }

    .tambah:hover {
      background-color: #555;
    }

    .table-container {
      background-color: white;
      border: 1px solid #e5e5e5;
      border-radius: 8px;
      overflow-x: auto;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      min-width: 680px;
    }

    th {
      background-color: #f0f0f0;
      font-size: 14px;
      font-weight: 600;
      color: #444;
    }

    th,
    td {
      padding: 14px;
      border-bottom: 1px solid #eee;
      text-align: center;
    }

    td {
      font-size: 14px;
      overflow-wrap: anywhere;
    }

    tr:last-child td {
      border-bottom: none;
    }

    .judul {
      text-align: left;
    }

    .cover-link {
      display: inline-flex;
    }

    .cover {
      border-radius: 4px;
      object-fit: contain;
    }

    .aksi {
      white-space: nowrap;
    }

    button,
    .edit {
      display: inline-flex;
      align-items: center;
      padding: 7px 11px;
      border: none;
      border-radius: 4px;
      font: 13px Arial, sans-serif;
      text-decoration: none;
    }

    .edit {
      background-color: #eee;
      color: #333;
    }

    .edit:hover {
      background-color: #ddd;
    }

    .hapus {
      background-color: #fce8e8;
      color: #982e24;
    }

    .hapus:hover {
      background-color: #f5d5d5;
    }

    form {
      display: inline;
    }

    @media (max-width: 600px) {
      body {
        padding: 20px 16px;
      }

      .judul-header {
        align-items: flex-start;
      }

      .logout {
        white-space: nowrap;
      }

      .tambah,
      .edit,
      .hapus,
      .logout {
        min-height: 44px;
      }
    }
  </style>
</head>

<body>

  <main class="container">

    <header class="header">
      <div class="welcome">
        Selamat Datang, <?= htmlspecialchars($session->login_user) ?>!
      </div>
      <div class="judul-header">
        <h1>Data Buku Perpustakaan</h1>
        <form method="post" class="form-logout" onsubmit="return confirm('Yakin ingin keluar?')">
          <button type="submit" name="logout" class="logout">Logout</button>
        </form>
      </div>
      <a href="crud/form.php" class="tambah">+ Tambah Buku</a>
    </header>

    <?php if ($pesan !== ''): ?>
      <p role="status"><?= $pesan ?></p>
    <?php endif; ?>

    <?php if ($databaseGagal): ?>
      <p role="alert">Database perpustakaan belum bisa diakses.</p>
    <?php elseif (!$datas): ?>
      <p>Belum ada buku. Klik Tambah Buku untuk mengisi koleksi.</p>
    <?php else: ?>
      <div class="table-container" role="region" aria-label="Daftar buku" tabindex="0">
        <table>
          <thead>
            <tr>
              <th scope="col">No</th>
              <th scope="col">Sampul</th>
              <th scope="col" class="judul">Judul</th>
              <th scope="col">Penulis</th>
              <th scope="col">Edisi</th>
              <th scope="col">Stok</th>
              <th scope="col">Aksi</th>
            </tr>
          </thead>

          <tbody>
            <?php
            $i = 1;
            foreach ($datas as $data) {
            ?>
              <tr>
                <td><?= $i++ ?></td>
                <td>
                  <?php if (!empty($data['sampul'])): ?>
                    <?php $coverUrl = 'images/' . rawurlencode($data['sampul']); ?>
                    <a href="<?= $coverUrl ?>" class="cover-link">
                      <img src="<?= $coverUrl ?>" class="cover" width="65" height="98"
                        alt="Sampul <?= htmlspecialchars($data['judul']) ?>">
                    </a>
                  <?php else: ?>
                    Tanpa sampul
                  <?php endif; ?>
                </td>
                <td class="judul"><?= htmlspecialchars($data['judul']) ?></td>
                <td><?= htmlspecialchars($data['author']) ?></td>
                <td><?= htmlspecialchars($data['edisi']) ?></td>
                <td><?= (int) $data['stok'] ?></td>
                <td class="aksi">
                  <a href="crud/form.php?id=<?= (int) $data['id'] ?>" class="edit">Edit</a>

                  <form action="crud/delete.php" method="post" onsubmit="return confirm('Yakin ingin menghapus buku ini?')">
                    <input type="hidden" name="id" value="<?= (int) $data['id'] ?>">
                    <input type="hidden" name="token" value="<?= $token ?>">
                    <button type="submit" class="hapus">Hapus</button>
                  </form>
                </td>
              </tr>
            <?php
            }
            ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

  </main>

</body>

</html>
