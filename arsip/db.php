<?php
$conn = new mysqli("localhost", "root", "", "xhzhjhcq_arsip");
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

