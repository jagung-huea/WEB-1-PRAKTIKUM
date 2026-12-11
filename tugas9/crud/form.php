<?php
require_once __DIR__ . "/../controller/book.php";

session_start();
$token = $_SESSION['tugas9_token'] ??= bin2hex(random_bytes(32));
session_write_close();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$isEdit = isset($_GET['id']);
$buku = null;
$cover = null;
$uploadedPath = null;
$pesan = '';
$tampilkanForm = true;

try {
    $book = new Book();

    if ($isEdit) {
        $buku = $id ? ($book->getBookById($id)[0] ?? null) : null;
        $cover = $buku['sampul'] ?? null;

        if (!$buku) {
            http_response_code(404);
            $pesan = 'Buku tidak ditemukan.';
            $tampilkanForm = false;
        }
    }

    if ($tampilkanForm && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($token, filter_input(INPUT_POST, 'token') ?? '')) {
            http_response_code(403);
            $pesan = 'Sesi form sudah berakhir. Muat ulang halaman lalu coba lagi.';
        } else {
            $buku = [
                'judul' => trim(filter_input(INPUT_POST, 'title') ?? ''),
                'author' => trim(filter_input(INPUT_POST, 'author') ?? ''),
                'edisi' => trim(filter_input(INPUT_POST, 'edition') ?? ''),
                'stok' => filter_input(INPUT_POST, 'stock') ?? ''
            ];
            $stock = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0, 'max_range' => 2147483647]
            ]);

            if ($buku['judul'] === '' || mb_strlen($buku['judul']) > 255 ||
                $buku['author'] === '' || mb_strlen($buku['author']) > 150 ||
                $buku['edisi'] === '' || mb_strlen($buku['edisi']) > 50 ||
                $stock === false || $stock === null) {
                http_response_code(422);
                $pesan = 'Isi judul, penulis, edisi, dan stok dengan benar.';
            } else {
                $buku['stok'] = $stock;
                $file = $_FILES['cover'] ?? null;
                $uploadError = $file['error'] ?? UPLOAD_ERR_NO_FILE;

                if ($uploadError !== UPLOAD_ERR_NO_FILE) {
                    $image = $uploadError === UPLOAD_ERR_OK && $file['size'] <= 5 * 1024 * 1024
                        ? @getimagesize($file['tmp_name'])
                        : false;
                    $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
                    $extension = $extensions[$image[2] ?? 0] ?? null;

                    if ($extension === null) {
                        http_response_code(422);
                        $pesan = 'Pilih gambar JPG, PNG, atau WebP berukuran maksimal 5 MB.';
                    } else {
                        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
                        $path = __DIR__ . '/../images/' . $filename;

                        if (move_uploaded_file($file['tmp_name'], $path)) {
                            $uploadedPath = $path;
                            $buku['sampul'] = $filename;
                        } else {
                            http_response_code(500);
                            $pesan = 'Sampul gagal diunggah.';
                        }
                    }
                }

                if ($pesan === '') {
                    $simpan = $isEdit ? $book->updateBook($id, $buku) : $book->addBook($buku);

                    if ($simpan) {
                        $status = $isEdit ? 'diubah' : 'ditambah';
                        header("Location: ../index.php?status=$status", true, 303);
                        exit;
                    }

                    $pesan = 'Data buku gagal disimpan.';
                }
            }
        }
    }
} catch (mysqli_sql_exception $error) {
    error_log($error->getMessage());
    http_response_code(503);
    $pesan = 'Database perpustakaan belum bisa diakses.';
    $tampilkanForm = $buku !== null;
}

if ($uploadedPath !== null) {
    unlink($uploadedPath);
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? 'Edit Buku' : 'Tambah Buku' ?> - Perpustakaan</title>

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
            max-width: 650px;
            margin: auto;
            background-color: white;
            padding: 30px;
            border: 1px solid #e5e5e5;
            border-radius: 8px;
        }

        h1 {
            margin-top: 0;
            font-size: 26px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 11px;
            border: 1px solid #999;
            border-radius: 5px;
            font: 16px Arial, sans-serif;
        }

        :focus-visible {
            outline: 2px solid #333;
            outline-offset: 2px;
        }

        .button-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 25px;
        }

        button,
        .kembali {
            display: inline-flex;
            align-items: center;
            padding: 10px 16px;
            border: none;
            border-radius: 5px;
            font: 14px Arial, sans-serif;
            cursor: pointer;
            text-decoration: none;
        }

        .simpan {
            background-color: #333;
            color: white;
        }

        .simpan:hover {
            background-color: #555;
        }

        .kembali {
            background-color: #eee;
            color: #333;
        }

        .kembali:hover {
            background-color: #ddd;
        }

        .pesan {
            color: #982e24;
        }

        .cover-preview {
            display: block;
            margin-bottom: 10px;
            border-radius: 4px;
            object-fit: contain;
        }

        .cover-format {
            margin: 8px 0 0;
            font-size: 14px;
        }

        @media (max-width: 600px) {
            body,
            .container {
                padding: 20px 16px;
            }

            input,
            button,
            .kembali {
                min-height: 44px;
            }
        }
    </style>
</head>

<body>

    <main class="container">

        <h1><?= $isEdit ? 'Edit Buku' : 'Tambah Buku' ?></h1>

        <?php if ($pesan !== ''): ?>
            <p class="pesan" role="alert"><?= $pesan ?></p>
        <?php endif; ?>

        <?php if ($tampilkanForm): ?>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="token" value="<?= $token ?>">

                <div class="form-group">
                    <label for="title">Judul Buku</label>
                    <input type="text" id="title" name="title" maxlength="255"
                        value="<?= htmlspecialchars($buku['judul'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="author">Penulis</label>
                    <input type="text" id="author" name="author" maxlength="150"
                        value="<?= htmlspecialchars($buku['author'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="edition">Edisi</label>
                    <input type="text" id="edition" name="edition" maxlength="50"
                        value="<?= htmlspecialchars($buku['edisi'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="stock">Jumlah Stok</label>
                    <input type="number" id="stock" name="stock" min="0" max="2147483647"
                        value="<?= htmlspecialchars($buku['stok'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="cover">Sampul Buku (opsional)</label>
                    <?php if ($cover): ?>
                        <img src="../images/<?= rawurlencode($cover) ?>"
                            alt="Sampul saat ini" class="cover-preview" width="120" height="180">
                    <?php endif; ?>
                    <input type="file" id="cover" name="cover"
                        accept="image/jpeg,image/png,image/webp" aria-describedby="cover-format">
                    <p id="cover-format" class="cover-format">JPG, PNG, atau WebP, maksimal 5 MB.</p>
                </div>

                <div class="button-group">
                    <button type="submit" name="<?= $isEdit ? 'update' : 'submit' ?>" class="simpan">
                        <?= $isEdit ? 'Update Buku' : 'Simpan Buku' ?>
                    </button>

                    <a href="../index.php" class="kembali">Kembali</a>
                </div>
            </form>
        <?php else: ?>
            <a href="../index.php" class="kembali">Kembali</a>
        <?php endif; ?>

    </main>

</body>

</html>
