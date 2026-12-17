<?php
require_once __DIR__ . "/../model/database.php";

class Login
{
    public $mysqli;

    function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $this->mysqli->set_charset('utf8mb4');

        $this->check_login();
    }

    function check_login()
    {
        if (isset($_POST['login'])) {
            $user = trim($_POST['username'] ?? '');
            $pass = $_POST['password'] ?? '';

            if (empty($user) || empty($pass)) {
                echo "<script>alert('Username atau password tidak boleh kosong');</script>";
                return;
            }

            $sql = "SELECT username, password FROM user WHERE username = ?";
            $query = $this->mysqli->prepare($sql);
            $query->bind_param("s", $user);
            $query->execute();
            $result = $query->get_result();

            if ($result->num_rows == 1) {
                $row = $result->fetch_assoc();

                if (password_verify($pass, $row['password'])) {
                    // Regenerate session ID setelah login berhasil
                    session_regenerate_id(true);
                    $_SESSION['username'] = $user;

                    echo "<script>
                        alert('Login Berhasil');
                        window.location.href = '../index.php';
                        </script>";
                    exit;
                } else {
                    echo "<script>alert('Username atau password salah');</script>";
                }
            } else {
                echo "<script>alert('Username tidak terdaftar');</script>";
            }
        }
    }
}
