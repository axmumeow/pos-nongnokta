<?php
session_start();
include '../config.php';

// ป้องกัน! เฉพาะ Admin เท่านั้นที่เข้าหน้านี้ได้ (เพิ่มความปลอดภัยให้เหมือนหน้าจัดการพนักงาน)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('เฉพาะผู้ดูแลระบบเท่านั้นค่ะ!'); window.location.href='../index.php';</script>";
    exit;
}

// --- 1. บันทึกข้อมูลบ้านใหม่ ---
if (isset($_POST['add_house'])) {
    $house_no = mysqli_real_escape_string($conn, $_POST['house_no']);
    $village_no = mysqli_real_escape_string($conn, $_POST['village_no']);
    $owner_name = mysqli_real_escape_string($conn, $_POST['owner_name']);

    $check = mysqli_query($conn, "SELECT * FROM tb_houses WHERE house_no='$house_no' AND village_no='$village_no'");
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['msg'] = 'error_duplicate';
    } else {
        $sql = "INSERT INTO tb_houses (house_no, village_no, owner_name, total_purchase) 
                VALUES ('$house_no', '$village_no', '$owner_name', 0)";
        if (mysqli_query($conn, $sql)) {
            $_SESSION['msg'] = 'success_add';
        } else {
            die("เกิดข้อผิดพลาดของฐานข้อมูล: " . mysqli_error($conn));
        }
    }
    header('Location: manage_houses.php');
    exit();
}

// --- 2. อัปเดตข้อมูลบ้าน ---
if (isset($_POST['update_house'])) {
    $old_h = mysqli_real_escape_string($conn, $_POST['old_house_no']);
    $old_v = mysqli_real_escape_string($conn, $_POST['old_village_no']);
    
    $house_no = mysqli_real_escape_string($conn, $_POST['house_no']);
    $village_no = mysqli_real_escape_string($conn, $_POST['village_no']);
    $owner_name = mysqli_real_escape_string($conn, $_POST['owner_name']);

    $sql = "UPDATE tb_houses SET house_no='$house_no', village_no='$village_no', owner_name='$owner_name' 
            WHERE house_no='$old_h' AND village_no='$old_v'";
    if (mysqli_query($conn, $sql)) {
        $_SESSION['msg'] = 'success_edit';
    }
    header('Location: manage_houses.php');
    exit();
}

// --- 3. ลบข้อมูลบ้าน ---
if (isset($_GET['del_h']) && isset($_GET['del_v'])) {
    $del_h = mysqli_real_escape_string($conn, $_GET['del_h']);
    $del_v = mysqli_real_escape_string($conn, $_GET['del_v']);
    if(mysqli_query($conn, "DELETE FROM tb_houses WHERE house_no='$del_h' AND village_no='$del_v'")){
        $_SESSION['msg'] = 'success_delete';
    }
    header('Location: manage_houses.php');
    exit();
}

// --- เตรียมข้อมูลสำหรับโหมดแก้ไข ---
$edit_data = null;
if (isset($_GET['edit_h']) && isset($_GET['edit_v'])) {
    $eh = mysqli_real_escape_string($conn, $_GET['edit_h']);
    $ev = mysqli_real_escape_string($conn, $_GET['edit_v']);
    $res = mysqli_query($conn, "SELECT * FROM tb_houses WHERE house_no='$eh' AND village_no='$ev'");
    $edit_data = mysqli_fetch_assoc($res);
}

// --- ระบบกรองข้อมูลตาม "หมู่" ---
$filter_moo = isset($_GET['moo']) ? $_GET['moo'] : 'all';

// 1. ดึงหมายเลขหมู่ทั้งหมดที่มีในระบบมาทำเป็นปุ่ม Tab (เรียงตามตัวเลข)
$moo_query = mysqli_query($conn, "SELECT DISTINCT village_no FROM tb_houses ORDER BY CAST(village_no AS UNSIGNED) ASC");

// 2. ดึงข้อมูลบ้านตามการกรอง
$where_clause = "";
if ($filter_moo !== 'all') {
    $clean_moo = mysqli_real_escape_string($conn, $filter_moo);
    $where_clause = "WHERE village_no = '$clean_moo'";
}
$query = mysqli_query($conn, "SELECT * FROM tb_houses $where_clause ORDER BY CAST(village_no AS UNSIGNED) ASC, CAST(house_no AS UNSIGNED) ASC");
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>จัดการสมาชิกบ้านเลขที่ - ระบบร้านค้าชุมชน</title>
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
        .main-content { margin-top: 70px; padding: 30px; box-sizing: border-box; width: 100%; }
        
        .container { background: white; padding: 30px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03); max-width: 1000px; margin: auto; border: 2px solid var(--soft-border); }
        h2 { color: var(--primary-color); font-weight: 600; display: flex; align-items: center; gap: 10px; margin-top: 0; margin-bottom: 25px; font-size: 26px; }

        /* ส่วนฟอร์ม */
        .form-section { background: var(--bg-color); padding: 20px; border-radius: 15px; margin-bottom: 25px; border: 1px solid var(--soft-border); }
        .form-group { display: grid; grid-template-columns: 1fr 1fr 2fr; gap: 15px; margin-bottom: 15px; }
        input { padding: 12px; border: 1.5px solid #dfe6e9; border-radius: 10px; font-family: 'Kanit', sans-serif; font-size: 15px; outline: none; transition: 0.3s; color: var(--text-dark); }
        input:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1); }

        .btn-add { background: var(--primary-color); color: white; border: none; padding: 12px 25px; border-radius: 10px; cursor: pointer; font-family: 'Kanit', sans-serif; font-weight: 600; font-size: 16px; transition: 0.3s; box-shadow: 0 4px 10px rgba(46, 125, 50, 0.2); }
        .btn-add:hover { background: #1b5e20; transform: translateY(-2px); }
        
        .btn-update { background: #1976d2; color: white; border: none; padding: 12px 25px; border-radius: 10px; cursor: pointer; font-family: 'Kanit', sans-serif; font-weight: 600; font-size: 16px; transition: 0.3s; box-shadow: 0 4px 10px rgba(25, 118, 210, 0.2); }
        .btn-update:hover { background: #1565c0; transform: translateY(-2px); }
        
        .btn-cancel { background: white; color: var(--text-gray); text-decoration: none; padding: 12px 20px; border-radius: 10px; font-size: 15px; font-weight: 500; border: 1.5px solid #dfe6e9; text-align: center; transition: 0.2s; }
        .btn-cancel:hover { background: #f1f2f6; }

        /* แถบ Tabs สำหรับกรองหมู่ */
        .filter-tabs { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .tab-btn { padding: 8px 20px; border: 1.5px solid var(--soft-border); background: white; color: var(--text-gray); border-radius: 25px; cursor: pointer; font-family: 'Kanit', sans-serif; font-size: 15px; font-weight: 500; text-decoration: none; transition: 0.3s; }
        .tab-btn:hover { background: var(--primary-light); color: var(--primary-color); border-color: var(--primary-color); }
        .tab-btn.active { background: var(--primary-color); color: white; font-weight: 500; border-color: var(--primary-color); box-shadow: 0 4px 10px rgba(46, 125, 50, 0.2); }

        /* ส่วนตาราง */
        table { width: 100%; border-collapse: collapse; border-radius: 15px; overflow: hidden; border: 1px solid var(--soft-border); }
        th { background: var(--primary-light); color: var(--primary-color); padding: 15px; text-align: left; font-weight: 500; font-size: 15px; border-bottom: 2px solid var(--soft-border); }
        td { padding: 15px; border-bottom: 1px solid #f9f9f9; background: #fff; font-size: 15px; color: var(--text-dark); }
        tr:hover td { background-color: #f9fdf9; }

        .total-amt { color: var(--primary-color); font-weight: 600; }

        .btn-edit { color: #1976d2; text-decoration: none; font-size: 14px; font-weight: 500; margin-right: 15px; transition: 0.2s; }
        .btn-edit:hover { color: #1565c0; text-decoration: underline; }
        
        .btn-del { color: var(--danger-color); cursor: pointer; font-size: 14px; font-weight: 500; transition: 0.2s; }
        .btn-del:hover { color: #d32f2f; text-decoration: underline; }
        
        .swal2-container { font-family: 'Kanit', sans-serif; z-index: 9999 !important; }
    </style>
</head>

<body>

    <?php include '../includes/navbar.php'; ?>

    <div class="main-content">
        <div class="container">
            <h2>🏠 จัดการสมาชิกและยอดปันผล</h2>

            <div class="form-section">
                <form method="POST">
                    <?php if($edit_data): ?>
                        <div style="margin-bottom: 15px; font-weight: 600; color: #1976d2;">✏️ โหมดแก้ไขข้อมูลบ้านเลขที่</div>
                        <input type="hidden" name="old_house_no" value="<?= $edit_data['house_no'] ?>">
                        <input type="hidden" name="old_village_no" value="<?= $edit_data['village_no'] ?>">
                        
                        <div class="form-group">
                            <input type="text" name="house_no" value="<?= $edit_data['house_no'] ?>" placeholder="บ้านเลขที่ (เช่น 12/3)" required>
                            <input type="text" name="village_no" value="<?= $edit_data['village_no'] ?>" placeholder="หมู่ที่" required>
                            <input type="text" name="owner_name" value="<?= $edit_data['owner_name'] ?>" placeholder="ชื่อเจ้าของบ้าน / หัวหน้าครอบครัว" required>
                        </div>
                        <div style="display: flex; gap: 10px; width: 100%; max-width: 300px;">
                            <button type="submit" name="update_house" class="btn-update" style="flex: 1;">บันทึกแก้ไข</button>
                            <a href="manage_houses.php" class="btn-cancel" style="flex: 1;">ยกเลิก</a>
                        </div>
                    <?php else: ?>
                        <div style="margin-bottom: 15px; font-weight: 600; color: var(--primary-color);">+ เพิ่มข้อมูลบ้านเลขที่ใหม่</div>
                        <div class="form-group">
                            <input type="text" name="house_no" placeholder="บ้านเลขที่ (เช่น 12/3)" required>
                            <input type="number" name="village_no" placeholder="หมู่ที่ (ตัวเลขเท่านั้น)" required>
                            <input type="text" name="owner_name" placeholder="ชื่อเจ้าของบ้าน / หัวหน้าครอบครัว" required>
                        </div>
                        <button type="submit" name="add_house" class="btn-add">บันทึกข้อมูลสมาชิก</button>
                    <?php endif; ?>
                </form>
            </div>

            <div class="filter-tabs">
                <a href="manage_houses.php?moo=all" class="tab-btn <?= ($filter_moo === 'all') ? 'active' : '' ?>">ทั้งหมด</a>
                <?php while ($m = mysqli_fetch_assoc($moo_query)): ?>
                    <a href="manage_houses.php?moo=<?= $m['village_no'] ?>" class="tab-btn <?= ($filter_moo === $m['village_no']) ? 'active' : '' ?>">
                        หมู่ที่ <?= $m['village_no'] ?>
                    </a>
                <?php endwhile; ?>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>หมู่ที่</th>
                        <th>บ้านเลขที่</th>
                        <th>ชื่อเจ้าของบ้าน</th>
                        <th style="text-align: right;">ยอดซื้อสะสม</th>
                        <th style="text-align: center;">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($query) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($query)): ?>
                            <tr>
                                <td>หมู่ที่ <?= $row['village_no'] ?></td>
                                <td><strong><?= $row['house_no'] ?></strong></td>
                                <td><?= $row['owner_name'] ?></td>
                                <td style="text-align: right;" class="total-amt"><?= number_format($row['total_purchase'], 2) ?> ฿</td>
                                <td style="text-align: center;">
                                    <a href="?edit_h=<?= urlencode($row['house_no']) ?>&edit_v=<?= urlencode($row['village_no']) ?>" class="btn-edit">✏️ แก้ไข</a>
                                    <span class="btn-del" onclick="confirmDelete('<?= $row['house_no'] ?>', '<?= $row['village_no'] ?>')">🗑️ ลบ</span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align:center; color:#999; padding:40px;">ไม่พบข้อมูลบ้านเลขที่ในหมู่นี้</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function confirmDelete(houseNo, villageNo) {
            Swal.fire({
                title: 'ยืนยันการลบ?',
                text: "ลบข้อมูลบ้านเลขที่ " + houseNo + " หมู่ " + villageNo + " ใช่หรือไม่? (ยอดปันผลสะสมจะหายไปด้วย)",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e57373',
                cancelButtonColor: '#b2bec3',
                confirmButtonText: 'ใช่, ลบข้อมูล!',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?del_h=' + encodeURIComponent(houseNo) + '&del_v=' + encodeURIComponent(villageNo);
                }
            })
        }

        <?php if(isset($_SESSION['msg'])): ?>
            let msg = '<?= $_SESSION['msg'] ?>';
            if(msg === 'success_add') {
                Swal.fire({ icon: 'success', title: 'สำเร็จ!', text: 'เพิ่มข้อมูลบ้านเลขที่เรียบร้อย', confirmButtonColor: '#2e7d32' });
            } else if(msg === 'error_duplicate') {
                Swal.fire({ icon: 'error', title: 'ข้อมูลซ้ำ!', text: 'มีบ้านเลขที่นี้ในหมู่ที่ระบุแล้วค่ะ', confirmButtonColor: '#e57373' });
            } else if(msg === 'success_edit') {
                Swal.fire({ icon: 'success', title: 'อัปเดตแล้ว!', text: 'แก้ไขข้อมูลสำเร็จ', confirmButtonColor: '#1976d2' });
            } else if(msg === 'success_delete') {
                Swal.fire({ icon: 'success', title: 'ลบแล้ว!', text: 'ลบข้อมูลออกจากระบบเรียบร้อย', confirmButtonColor: '#2e7d32' });
            }
            <?php unset($_SESSION['msg']); ?>
        <?php endif; ?>
    </script>

</body>
</html>