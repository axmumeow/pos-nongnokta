<?php
session_start();
session_destroy(); // ล้างข้อมูล Session ทั้งหมด
// เด้งกลับไปหน้า login พร้อมแนบข้อความบอกว่าเพิ่งออกจากระบบ
header("Location: login.php?msg=logout"); 
exit;
?>