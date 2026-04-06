<?php
$host = "localhost";
$username = "root";
$password = ""; // ปกติ XAMPP จะไม่มีรหัสผ่าน
$dbname = "pos_community_store"; // ชื่อฐานข้อมูลที่เราสร้างในเฟส 1

// สร้างการเชื่อมต่อ
$conn = mysqli_connect($host, $username, $password, $dbname);

// เช็คการเชื่อมต่อ
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// ตั้งค่าให้รองรับภาษาไทย
mysqli_set_charset($conn, "utf8mb4");
?>

