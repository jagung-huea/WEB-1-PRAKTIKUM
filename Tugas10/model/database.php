<?php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'perpustakaan');

class Database
{
    protected $mysqli;
    protected $query;
    protected $params = [];

    function __construct()
    {
        $this->mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $this->mysqli->set_charset('utf8mb4');
    }

    function table($table)
    {
        $this->query = "SELECT * FROM $table";
        $this->params = [];
        return $this;
    }

    function where($arr)
    {
        $conditions = [];

        foreach ($arr as $key => $value) {
            $conditions[] = "$key = ?";
            $this->params[] = $value;
        }

        $this->query .= ' WHERE ' . implode(' AND ', $conditions);
        return $this;
    }

    function get()
    {
        $q = $this->mysqli->prepare($this->query);
        $q->execute($this->params);
        return $q->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    function insert($arr)
    {
        $this->query = str_replace('SELECT * FROM', 'INSERT INTO', $this->query);

        $columns = implode(', ', array_keys($arr));
        $values = implode(', ', array_fill(0, count($arr), '?'));
        $this->query .= " ($columns) VALUES ($values)";

        $q = $this->mysqli->prepare($this->query);
        return $q->execute(array_values($arr));
    }

    function update($arr)
    {
        if (!$this->params) {
            return false;
        }

        $this->query = str_replace('SELECT * FROM', 'UPDATE', $this->query);
        $part = explode(' WHERE ', $this->query, 2);
        $values = [];

        foreach (array_keys($arr) as $key) {
            $values[] = "$key = ?";
        }

        $this->query = $part[0] . ' SET ' . implode(', ', $values) . ' WHERE ' . $part[1];
        $q = $this->mysqli->prepare($this->query);
        return $q->execute(array_merge(array_values($arr), $this->params));
    }

    function delete()
    {
        if (!$this->params) {
            return false;
        }

        $this->query = str_replace('SELECT *', 'DELETE', $this->query);
        $q = $this->mysqli->prepare($this->query);
        $q->execute($this->params);
        return $q->affected_rows > 0;
    }
}
