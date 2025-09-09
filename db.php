<?php
$host = 'localhost';
$user = 'root';
$password = ''; // Change this if you have a MySQL password
$dbname = 'todolist_db';

// Create connection
$conn = new mysqli($host, $user, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}
?>