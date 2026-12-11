<?php
require_once __DIR__ . "/../controller/book.php";

session_start();
$token = $_SESSION['tugas9_token'] ?? null;
session_write_close();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$status = 'gagal';

if ($id && $token && hash_equals($token, filter_input(INPUT_POST, 'token') ?? '')) {
    try {
        $book = new Book();
        $status = $book->deleteBook($id) ? 'dihapus' : 'tidak-ditemukan';
    } catch (mysqli_sql_exception $error) {
        error_log($error->getMessage());
    }
}

header("Location: ../index.php?status=$status", true, 303);
exit;
