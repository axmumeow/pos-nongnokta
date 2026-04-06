<?php
session_start();
include '../config.php';

// ป้องกัน! เฉพาะ Admin เท่านั้นที่เข้าหน้านี้ได้
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('เฉพาะผู้ดูแลระบบเท่านั้นค่ะ!'); window.location.href='../index.php';</script>";
    exit;
}

// --- 1. บันทึกหมวดหมู่ใหม่ ---
if (isset($_POST['add_category'])) {
    $cat_name = mysqli_real_escape_string($conn, $_POST['category_name']);
    if (!empty($cat_name)) {
        $sql = "INSERT INTO tb_categories (category_name) VALUES ('$cat_name')";
        if (mysqli_query($conn, $sql)) {
            $_SESSION['msg'] = 'success_add'; // ตั้งค่าสำเร็จ
            header('Location: manage_categories.php');
            exit();
        }
    }
}

// --- 2. อัปเดตหมวดหมู่ (แก้ไข) ---
if (isset($_POST['update_category'])) {
    $cat_id = $_POST['category_id'];
    $cat_name = mysqli_real_escape_string($conn, $_POST['category_name']);
    if (!empty($cat_name)) {
        $sql = "UPDATE tb_categories SET category_name = '$cat_name' WHERE category_id = '$cat_id'";
        if (mysqli_query($conn, $sql)) {
            $_SESSION['msg'] = 'success_edit'; // ตั้งค่าสำเร็จ
            header('Location: manage_categories.php');
            exit();
        }
    }
}

// --- 3. ลบหมวดหมู่ ---
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    $check = mysqli_query($conn, "SELECT * FROM tb_products WHERE category_id = '$id'");
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['msg'] = 'error_delete'; // มีสินค้าอยู่ ลบไม่ได้
    } else {
        mysqli_query($conn, "DELETE FROM tb_categories WHERE category_id = '$id'");
        $_SESSION['msg'] = 'success_delete'; // ลบสำเร็จ
    }
    header('Location: manage_categories.php');
    exit();
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $res = mysqli_query($conn, "SELECT * FROM tb_categories WHERE category_id = '$edit_id'");
    $edit_data = mysqli_fetch_assoc($res);
}

$query = mysqli_query($conn, "SELECT * FROM tb_categories ORDER BY category_id DESC");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการหมวดหมู่ - ระบบร้านค้าชุมชน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            /* 🌿 โทนสีใหม่: เขียวธรรมชาติ */
            --bg-color: #fffdf7; 
            --primary-color: #2e7d32; 
            --primary-light: #e8f5e9;
            --success-color: #4caf50; 
            --danger-color: #e57373;
            --text-dark: #2d3436; 
            --text-gray: #636e72;
            --soft-border: #c8e6c9;
        }

        body { font-family: 'Kanit', sans-serif; background-color: var(--bg-color); margin: 0; padding: 0; color: var(--text-dark); }
        .main-content { margin-top: 70px; padding: 30px; width: 100%; box-sizing: border-box; }
        
        .container { background: white; padding: 30px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); max-width: 800px; margin: auto; border: 2px solid var(--soft-border); }
        h2 { color: var(--primary-color); font-weight: 600; display: flex; align-items: center; gap: 10px; margin-top: 0; margin-bottom: 25px; font-size: 26px; }
        
        .form-box { display: flex; gap: 10px; margin-bottom: 30px; background: var(--bg-color); padding: 20px; border-radius: 15px; border: 1px solid var(--soft-border); align-items: center;}
        input { flex: 1; padding: 12px 20px; border: 1.5px solid #dfe6e9; border-radius: 12px; font-family: 'Kanit'; font-size: 15px; outline: none; transition: 0.3s; color: var(--text-dark); }
        input:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1); }
        
        .btn-add { background: var(--primary-color); color: white; border: none; padding: 12px 25px; border-radius: 12px; cursor: pointer; font-family: 'Kanit'; font-size: 15px; font-weight: 600; transition: 0.3s; box-shadow: 0 4px 10px rgba(46, 125, 50, 0.2); white-space: nowrap; }
        .btn-add:hover { background: #1b5e20; transform: translateY(-2px); }
        
        .btn-update { background: #1976d2; color: white; border: none; padding: 12px 25px; border-radius: 12px; cursor: pointer; font-family: 'Kanit'; font-size: 15px; font-weight: 600; transition: 0.3s; box-shadow: 0 4px 10px rgba(25, 118, 210, 0.2); white-space: nowrap; }
        .btn-update:hover { background: #1565c0; transform: translateY(-2px); }
        
        .btn-cancel { background: white; color: var(--text-gray); border: 1.5px solid #dfe6e9; text-decoration: none; padding: 12px 20px; border-radius: 12px; font-size: 15px; font-weight: 500; transition: 0.2s; display: flex; align-items: center; white-space: nowrap; }
        .btn-cancel:hover { background: #f1f2f6; }
        
        table { width: 100%; border-collapse: collapse; border-radius: 15px; overflow: hidden; border: 1px solid var(--soft-border); }
        th { background: var(--primary-light); color: var(--primary-color); padding: 15px; text-align: left; font-weight: 500; font-size: 15px; border-bottom: 2px solid var(--soft-border); }
        td { padding: 15px; border-bottom: 1px solid #f9f9f9; font-size: 15px; color: var(--text-dark); }
        tr:hover td { background: #f9fdf9; }
        
        .btn-edit { color: #1976d2; text-decoration: none; font-size: 14px; font-weight: 500; margin-right: 15px; transition: 0.2s; }
        .btn-edit:hover { color: #1565c0; text-decoration: underline; }
        
        .btn-delete { color: var(--danger-color); font-weight: 500; font-size: 14px; cursor: pointer; transition: 0.2s; }
        .btn-delete:hover { color: #d32f2f; text-decoration: underline; }
        
        .cat-icon { width: 35px; height: 35px; background: var(--primary-light); color: var(--primary-color); border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; margin-right: 10px; font-size: 16px; border: 1px solid var(--soft-border); }
        
        .swal2-container { font-family: 'Kanit', sans-serif; z-index: 9999 !important; }
    </style>
</head>
<body>

    <?php include '../includes/navbar.php'; ?>

    <div class="main-content">
        <div class="container">
            <h2>📁 จัดการหมวดหมู่สินค้า</h2>

            <?php if ($edit_data): ?>
                <div style="margin-bottom: 10px; font-weight: 600; color: #1976d2;">✏️ โหมดแก้ไขชื่อหมวดหมู่</div>
                <form method="POST" class="form-box" style="border-color: #1976d2; background: #e3f2fd;">
                    <input type="hidden" name="category_id" value="<?= $edit_data['category_id'] ?>">
                    <input type="text" name="category_name" value="<?= $edit_data['category_name'] ?>" required autofocus>
                    <button type="submit" name="update_category" class="btn-update">บันทึกแก้ไข</button>
                    <a href="manage_categories.php" class="btn-cancel">ยกเลิก</a>
                </form>
            <?php else: ?>
                <form method="POST" class="form-box">
                    <input type="text" name="category_name" placeholder="ตั้งชื่อหมวดหมู่ใหม่..." required>
                    <button type="submit" name="add_category" class="btn-add">+ เพิ่มหมวดหมู่</button>
                </form>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th width="15%">ID</th>
                        <th>ชื่อหมวดหมู่</th>
                        <th width="20%" style="text-align: center;">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($query) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($query)): ?>
                        <tr>
                            <td style="color:#999;">#<?= $row['category_id'] ?></td>
                            <td><div class="cat-icon">📂</div><strong><?= $row['category_name'] ?></strong></td>
                            <td style="text-align: center;">
                                <a href="?edit=<?= $row['category_id'] ?>" class="btn-edit">✏️ แก้ไข</a>
                                <span class="btn-delete" onclick="confirmDelete(<?= $row['category_id'] ?>)">🗑️ ลบ</span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align:center; padding:30px; color:#999;">ยังไม่มีหมวดหมู่สินค้า</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    // --- ฟังก์ชันยืนยันการลบด้วย SweetAlert2 ---
    function confirmDelete(id) {
        Swal.fire({
            title: 'ยืนยันการลบ?',
            text: "คุณต้องการลบหมวดหมู่สินค้านี้ใช่หรือไม่?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e57373',
            cancelButtonColor: '#b2bec3',
            confirmButtonText: 'ใช่, ลบเลย!',
            cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '?delete_id=' + id;
            }
        })
    }

    // --- ส่วนแสดงแจ้งเตือน Success ตามสถานะ Session ---
    <?php if(isset($_SESSION['msg'])): ?>
        let msg = '<?= $_SESSION['msg'] ?>';
        if(msg === 'success_add') {
            Swal.fire({ icon: 'success', title: 'บันทึกแล้ว!', text: 'เพิ่มหมวดหมู่สินค้าเรียบร้อย', confirmButtonColor: '#2e7d32' });
        } else if(msg === 'success_edit') {
            Swal.fire({ icon: 'success', title: 'แก้ไขแล้ว!', text: 'ปรับปรุงข้อมูลเรียบร้อย', confirmButtonColor: '#1976d2' });
        } else if(msg === 'success_delete') {
            Swal.fire({ icon: 'success', title: 'ลบแล้ว!', text: 'ลบข้อมูลออกจากระบบแล้ว', confirmButtonColor: '#2e7d32' });
        } else if(msg === 'error_delete') {
            Swal.fire({ icon: 'error', title: 'ลบไม่ได้!', text: 'ไม่สามารถลบได้เนื่องจากมีสินค้าอยู่ในหมวดหมู่นี้ค่ะ', confirmButtonColor: '#e57373' });
        }
        <?php unset($_SESSION['msg']); ?>
    <?php endif; ?>
    </script>

</body>
</html>