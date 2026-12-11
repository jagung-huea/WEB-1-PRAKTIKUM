<?php
require_once __DIR__ . "/../model/database.php";

class Book
{
    protected $db;

    function __construct()
    {
        $this->db = new Database();
    }

    function getAllBooks()
    {
        return $this->db->table('buku')->get();
    }

    function getBookById($id)
    {
        return $this->db->table('buku')->where(['id' => $id])->get();
    }

    function addBook($data)
    {
        return $this->db->table('buku')->insert($data);
    }

    function updateBook($id, $data)
    {
        return $this->db->table('buku')->where(['id' => $id])->update($data);
    }

    function deleteBook($id)
    {
        return $this->db->table('buku')->where(['id' => $id])->delete();
    }
}
