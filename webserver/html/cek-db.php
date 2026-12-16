<?php
$pass = getenv("DB_PASSWORD") ?: "secret123";
$conn = new mysqli("dbserver", "appuser", $pass, "appdb");
if ($conn->connect_error) {
    http_response_code(500);
    die("GAGAL: " . $conn->connect_error);
}
echo "Koneksi ke database BERHASIL";
?>
