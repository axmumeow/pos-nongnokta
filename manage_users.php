<?php
session_start();
include '../config.php';

// ป้องกัน! เฉพาะ Admin เท่านั้นที่เข้าหน้านี้ได้
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('เฉพาะผู้ดูแลระบบเท่านั้นค่ะ!'); window.location.href='../index.php';</script>";
    exit;
}

// --- 1. เพิ่มพนักงานใหม่ ---
if (isset($_POST['add_user'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);

    // เช็คชื่อผู้ใช้ซ้ำ
    $check = mysqli_query($conn, "SELECT * FROM tb_users WHERE username = '$username'");
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['msg'] = 'error_duplicate';
    } else {
        $sql = "INSERT INTO tb_users (username, password, full_name, role, status) VALUES ('$username', '$password', '$full_name', '$role', 'active')";
        if (mysqli_query($conn, $sql)) $_SESSION['msg'] = 'success_add';
        else $_SESSION['msg'] = 'error';
    }
    header('Location: manage_users.php');
    exit();
}

// --- 2. แก้ไขข้อมูลพนักงาน ---
if (isset($_POST['edit_user'])) {
    $user_id = mysqli_real_escape_string($conn, $_POST['user_id']);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);

    $sql = "UPDATE tb_users SET full_name='$full_name', role='$role' WHERE user_id='$user_id'";
    if (mysqli_query($conn, $sql)) $_SESSION['msg'] = 'success_edit';
    else $_SESSION['msg'] = 'error';
    
    header('Location: manage_users.php');
    exit();
}

// --- 3. ระงับ/เปิดใช้งาน บัญชีพนักงาน (Toggle Status) ---
if (isset($_GET['toggle_status'])) {
    $user_id = mysqli_real_escape_string($conn, $_GET['toggle_status']);
    $current_status = mysqli_real_escape_string($conn, $_GET['current']);
    $new_status = ($current_status == 'active') ? 'inactive' : 'active';

    // ป้องกันไม่ให้ Admin ระงับบัญชีตัวเอง
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['msg'] = 'error_self_action';
    } else {
        mysqli_query($conn, "UPDATE tb_users SET status='$new_status' WHERE user_id='$user_id'");
        $_SESSION['msg'] = 'success_status';
    }
    header('Location: manage_users.php');
    exit();
}

// --- 4. รีเซ็ตรหัสผ่านเป็น 123456 ---
if (isset($_GET['reset_pass'])) {
    $user_id = mysqli_real_escape_string($conn, $_GET['reset_pass']);
    $default_pass = md5('123456');

    mysqli_query($conn, "UPDATE tb_users SET password='$default_pass' WHERE user_id='$user_id'");
    $_SESSION['msg'] = 'success_reset';
    header('Location: manage_users.php');
    exit();
}

// --- ดึงข้อมูลพนักงาน พร้อมยอดขายรวม ---
$sql_users = "SELECT u.*, COALESCE(SUM(o.total_amount), 0) as total_sales 
              FROM tb_users u 
              LEFT JOIN tb_orders o ON u.user_id = o.user_id 
              GROUP BY u.user_id 
              ORDER BY u.role ASC, u.user_id ASC";
$query_users = mysqli_query($conn, $sql_users);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการพนักงาน - ระบบร้านค้าชุมชน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            /* 🌿 โทนสีใหม่: เขียวธรรมชาติ */
            --bg-color: #fffdf7; 
            --primary-color: #2e7d32; 
            --primary-light: #e8f5e9;
            --success-color: #4caf50; 
            --text-dark: #2d3436; 
            --text-gray: #636e72;
            --soft-border: #c8e6c9;
        }
        body { font-family: 'Kanit', sans-serif; background-color: var(--bg-color); margin: 0; padding: 0; color: var(--text-dark); }
        .main-content { margin-top: 70px; padding: 30px; box-sizing: border-box; width: 100%; max-width: 1200px; margin: auto;}
        
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .page-title { font-size: 26px; font-weight: 600; color: var(--primary-color); margin: 0; display: flex; align-items: center; gap: 10px; }
        .btn-add { background: var(--primary-color); color: white; border: none; padding: 10px 20px; border-radius: 12px; font-family: 'Kanit'; font-size: 15px; font-weight: 500; cursor: pointer; transition: 0.2s; box-shadow: 0 4px 10px rgba(46, 125, 50, 0.2); }
        .btn-add:hover { background: #1b5e20; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(46, 125, 50, 0.3); }

        .table-card { background: white; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid var(--soft-border); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th { background: var(--primary-light); color: var(--primary-color); padding: 15px; text-align: left; font-weight: 500; border-bottom: 2px solid var(--soft-border); }
        td { padding: 15px; border-bottom: 1px solid #f9f9f9; vertical-align: middle; }
        tr:hover td { background: #f9fdf9; }

        .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; }
        .bg-blue { background: #e3f2fd; color: #1976d2; }
        .bg-green { background: #e8f5e9; color: #2e7d32; }
        .bg-gray { background: #f1f2f6; color: #636e72; }
        .bg-red { background: #ffebee; color: #d32f2f; }

        .action-btn { background: white; border: 1px solid #dfe6e9; padding: 6px 10px; border-radius: 8px; cursor: pointer; font-family: 'Kanit'; font-size: 12px; transition: 0.2s; color: var(--text-dark); margin-right: 5px;}
        .action-btn:hover { background: #f1f2f6; }
        .btn-edit { color: #1976d2; border-color: #1976d2; } .btn-edit:hover { background: #e3f2fd; }
        .btn-key { color: #f57c00; border-color: #f57c00; } .btn-key:hover { background: #fff3e0; }
        .btn-suspend { color: #d32f2f; border-color: #d32f2f; } .btn-suspend:hover { background: #ffebee; }
        .btn-active { color: #2e7d32; border-color: #2e7d32; } .btn-active:hover { background: #e8f5e9; }

        /* Modal */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 3000; }
        .modal-content { background: white; padding: 30px; border-radius: 20px; width: 400px; max-width: 90%; position: relative; font-family: 'Kanit'; border: 2px solid var(--soft-border);}
        .btn-close { position: absolute; top: 15px; right: 20px; background: none; border: none; font-size: 20px; cursor: pointer; color: #b2bec3; }
        .btn-close:hover { color: var(--primary-color); }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 13px; color: var(--text-gray); margin-bottom: 5px; font-weight: 500;}
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1.5px solid #dfe6e9; border-radius: 10px; font-family: 'Kanit'; font-size: 14px; box-sizing: border-box; outline: none; }
        .form-group input:focus, .form-group select:focus { border-color: var(--primary-color); }
        .btn-submit { width: 100%; background: var(--primary-color); color: white; border: none; padding: 12px; border-radius: 10px; font-family: 'Kanit'; font-size: 16px; font-weight: 600; cursor: pointer; margin-top: 10px; transition: 0.2s;}
        .btn-submit:hover { background: #1b5e20; }
    </style>
</head>
<body>

    <?php include '../includes/navbar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <h2 class="page-title">👩‍💻 จัดการพนักงาน</h2>
            <button class="btn-add" onclick="openAddModal()">+ เพิ่มพนักงานใหม่</button>
        </div>

        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th style="width:60px; text-align:center;">ID</th>
                        <th>ชื่อ - นามสกุล</th>
                        <th>ชื่อผู้ใช้งาน (Login)</th>
                        <th style="text-align:center;">ตำแหน่ง</th>
                        <th style="text-align:right;">ยอดขายที่ทำได้</th>
                        <th style="text-align:center;">สถานะ</th>
                        <th style="text-align:center;">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($query_users) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($query_users)): 
                            $role_badge = ($row['role'] == 'admin') ? '<span class="badge bg-blue">ผู้ดูแลระบบ</span>' : '<span class="badge bg-green">พนักงานขาย</span>';
                            $status_badge = ($row['status'] == 'active') ? '<span class="badge bg-green">✅ ใช้งานปกติ</span>' : '<span class="badge bg-gray">❌ ระงับบัญชี</span>';
                        ?>
                            <tr style="opacity: <?= ($row['status'] == 'inactive') ? '0.6' : '1' ?>;">
                                <td style="text-align:center; color:#999;"><?= $row['user_id'] ?></td>
                                <td><strong><?= $row['full_name'] ?></strong></td>
                                <td style="color:var(--text-gray);">@<?= $row['username'] ?></td>
                                <td style="text-align:center;"><?= $role_badge ?></td>
                                <td style="text-align:right; font-weight:600; color:var(--primary-color);">
                                    ฿<?= number_format($row['total_sales'], 2) ?>
                                </td>
                                <td style="text-align:center;"><?= $status_badge ?></td>
                                <td style="text-align:center;">
                                    <button class="action-btn btn-edit" onclick="openEditModal(<?= $row['user_id'] ?>, '<?= $row['full_name'] ?>', '<?= $row['role'] ?>')">✏️ แก้ไข</button>
                                    <button class="action-btn btn-key" onclick="confirmResetPass(<?= $row['user_id'] ?>, '<?= $row['full_name'] ?>')" title="รีเซ็ตรหัสผ่านเป็น 123456">🔑 รีเซ็ต</button>
                                    
                                    <?php if($row['status'] == 'active'): ?>
                                        <button class="action-btn btn-suspend" onclick="confirmToggleStatus(<?= $row['user_id'] ?>, '<?= $row['status'] ?>', '<?= $row['full_name'] ?>')">🚫 ระงับ</button>
                                    <?php else: ?>
                                        <button class="action-btn btn-active" onclick="confirmToggleStatus(<?= $row['user_id'] ?>, '<?= $row['status'] ?>', '<?= $row['full_name'] ?>')">✅ ปลดแบน</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align:center; padding:40px; color:#999;">ยังไม่มีข้อมูลพนักงาน</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal-overlay" id="addModal">
        <div class="modal-content">
            <button class="btn-close" onclick="closeModal('addModal')">✕</button>
            <h3 style="margin-top:0; color:var(--primary-color);">+ เพิ่มพนักงานใหม่</h3>
            <form method="POST">
                <div class="form-group">
                    <label>ชื่อ - นามสกุล (สำหรับแสดงในบิล)</label>
                    <input type="text" name="full_name" required placeholder="เช่น สมหญิง รักดี">
                </div>
                <div class="form-group">
                    <label>ชื่อผู้ใช้งาน (Username สำหรับล็อกอิน)</label>
                    <input type="text" name="username" required placeholder="เช่น somying (ภาษาอังกฤษ)">
                </div>
                <div class="form-group">
                    <label>ตั้งรหัสผ่าน (Password)</label>
                    <input type="password" name="password" required placeholder="ระบุรหัสผ่าน">
                </div>
                <div class="form-group">
                    <label>สิทธิ์การใช้งาน (ตำแหน่ง)</label>
                    <select name="role" required>
                        <option value="cashier">พนักงานขาย (เข้าได้แค่หน้าขายของ)</option>
                        <option value="admin">ผู้ดูแลระบบ (เข้าได้ทุกหน้า)</option>
                    </select>
                </div>
                <button type="submit" name="add_user" class="btn-submit">บันทึกพนักงาน</button>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="editModal">
        <div class="modal-content">
            <button class="btn-close" onclick="closeModal('editModal')">✕</button>
            <h3 style="margin-top:0; color:var(--primary-color);">✏️ แก้ไขข้อมูลพนักงาน</h3>
            <form method="POST">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="form-group">
                    <label>ชื่อ - นามสกุล</label>
                    <input type="text" name="full_name" id="edit_full_name" required>
                </div>
                <div class="form-group">
                    <label>สิทธิ์การใช้งาน (ตำแหน่ง)</label>
                    <select name="role" id="edit_role" required>
                        <option value="cashier">พนักงานขาย</option>
                        <option value="admin">ผู้ดูแลระบบ</option>
                    </select>
                </div>
                <button type="submit" name="edit_user" class="btn-submit">อัปเดตข้อมูล</button>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() { document.getElementById('addModal').style.display = 'flex'; }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }

        function openEditModal(id, name, role) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_full_name').value = name;
            document.getElementById('edit_role').value = role;
            document.getElementById('editModal').style.display = 'flex';
        }

        // ยืนยันการรีเซ็ตรหัสผ่าน
        function confirmResetPass(id, name) {
            Swal.fire({
                title: 'รีเซ็ตรหัสผ่าน?',
                html: `รหัสผ่านของ <b>${name}</b> จะถูกเปลี่ยนกลับเป็น <b>123456</b>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f57c00',
                cancelButtonColor: '#b2bec3',
                confirmButtonText: 'ใช่, รีเซ็ตเลย',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) window.location.href = `?reset_pass=${id}`;
            })
        }

        // ยืนยันการระงับ/เปิดบัญชี
        function confirmToggleStatus(id, currentStatus, name) {
            let actionText = currentStatus === 'active' ? 'ระงับบัญชี' : 'ปลดแบน';
            let alertColor = currentStatus === 'active' ? '#d32f2f' : '#2e7d32';
            let detailText = currentStatus === 'active' ? 'พนักงานจะไม่สามารถล็อกอินได้อีก' : 'พนักงานจะกลับมาล็อกอินได้ตามปกติ';

            Swal.fire({
                title: `${actionText}?`,
                html: `คุณต้องการ${actionText}ของ <b>${name}</b> ใช่หรือไม่?<br><small>${detailText}</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: alertColor,
                cancelButtonColor: '#b2bec3',
                confirmButtonText: `ใช่, ${actionText}`,
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) window.location.href = `?toggle_status=${id}&current=${currentStatus}`;
            })
        }

        // แจ้งเตือนสถานะต่างๆ
        <?php if(isset($_SESSION['msg'])): ?>
            let msg = '<?= $_SESSION['msg'] ?>';
            if(msg === 'success_add') {
                Swal.fire({ icon: 'success', title: 'สำเร็จ!', text: 'เพิ่มพนักงานเรียบร้อยแล้ว', showConfirmButton: false, timer: 1500 });
            } else if(msg === 'success_edit') {
                Swal.fire({ icon: 'success', title: 'อัปเดตแล้ว!', text: 'แก้ไขข้อมูลพนักงานเรียบร้อย', showConfirmButton: false, timer: 1500 });
            } else if(msg === 'success_status') {
                Swal.fire({ icon: 'success', title: 'เปลี่ยนสถานะแล้ว!', text: 'อัปเดตสถานะบัญชีเรียบร้อย', showConfirmButton: false, timer: 1500 });
            } else if(msg === 'success_reset') {
                Swal.fire({ icon: 'success', title: 'รีเซ็ตสำเร็จ!', html: 'รหัสผ่านใหม่คือ: <b>123456</b>', confirmButtonColor: '#2e7d32' });
            } else if(msg === 'error_duplicate') {
                Swal.fire({ icon: 'error', title: 'ชื่อผู้ใช้ซ้ำ!', text: 'Username นี้มีคนใช้แล้ว กรุณาตั้งใหม่ค่ะ', confirmButtonColor: '#2e7d32' });
            } else if(msg === 'error_self_action') {
                Swal.fire({ icon: 'warning', title: 'ปฏิเสธ!', text: 'คุณไม่สามารถระงับบัญชีตัวเองได้ค่ะ', confirmButtonColor: '#2e7d32' });
            } else if(msg === 'error') {
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด!', text: 'ไม่สามารถดำเนินการได้', confirmButtonColor: '#2e7d32' });
            }
            <?php unset($_SESSION['msg']); ?>
        <?php endif; ?>
    </script>
</body>
</html>