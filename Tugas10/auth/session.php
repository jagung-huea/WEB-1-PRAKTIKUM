<?php
require_once __DIR__ . "/../model/database.php";

class Session
{
    public $mysqli;
    public $login_user;

    function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $this->mysqli->set_charset('utf8mb4');

        $this->check_session();
        $this->logout();
    }

    // Pastikan user sudah login dan terdaftar di database
    function check_session()
    {
        if (!isset($_SESSION['username'])) {
            header("Location: auth/loginForm.php");
            exit;
        }

        $user_check = $_SESSION['username'];
        $sql = "SELECT nama FROM user WHERE username = ?";
        $query = $this->mysqli->prepare($sql);
        $query->bind_param("s", $user_check);
        $query->execute();
        $result = $query->get_result();
        $row = $result->fetch_assoc();

        if (!$row) {
            $_SESSION = [];
            session_destroy();
            header("Location: auth/loginForm.php");
            exit;
        }

        $this->login_user = $row['nama'];
    }

    function logout()
    {
        if (isset($_POST['logout'])) {
            $_SESSION = [];
            session_destroy();
            header("Location: auth/loginForm.php");
            exit;
        }
    }
}
