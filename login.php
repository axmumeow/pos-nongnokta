<?php
session_start();
include 'config.php';

// ถ้าล็อกอินอยู่แล้ว ให้เด้งไปหน้า index เลย
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$status = '';

// เช็คว่าเพิ่งกดออกจากระบบมาหรือไม่
if (isset($_GET['msg']) && $_GET['msg'] == 'logout') {
    $status = 'logout';
}

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']); // เข้ารหัสผ่านด้วย MD5 

    $sql = "SELECT * FROM tb_users WHERE username='$username' AND password='$password'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        
        // เก็บข้อมูลลง Session
        $_SESSION['user_id'] = $row['user_id'];
        $_SESSION['full_name'] = $row['full_name'];
        $_SESSION['role'] = $row['role'];
        
        $status = 'success'; // กำหนดสถานะว่าสำเร็จ เพื่อให้ JS โชว์แจ้งเตือน
    } else {
        $status = 'error'; // รหัสผิด
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - ระบบร้านค้าชุมชน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            /* 🌿 โทนสีใหม่: เขียวธรรมชาติ สบายตา ผู้สูงอายุมองเห็นชัดเจน */
            --primary-color: #2e7d32; /* สีเขียวเข้ม ชัดเจน */
            --primary-light: #e8f5e9; /* สีเขียวอ่อนมาก สบายตา */
            --bg-cream: #fffdf7; /* สีพื้นหลังครีมอุ่นๆ ลดแสงสะท้อน */
            --text-dark: #2d3436; /* สีตัวหนังสือเทาเข้ม อ่านง่ายกว่าสีดำสนิท */
            --text-gray: #636e72;
            --soft-border: #c8e6c9; /* สีขอบเขียวอ่อน */
        }

        body {
            font-family: 'Kanit', sans-serif;
            background-color: var(--bg-cream);
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background-image: radial-gradient(circle at top right, #f1f8e9 0%, transparent 40%), 
                              radial-gradient(circle at bottom left, #e8f5e9 0%, transparent 40%);
        }

        .login-card {
            background: white;
            padding: 40px 40px 30px;
            border-radius: 30px;
            box-shadow: 0 15px 40px rgba(46, 125, 50, 0.1);
            width: 100%;
            max-width: 380px;
            text-align: center;
            border: 2px solid var(--soft-border);
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 8px;
            background: var(--primary-color);
        }

        h2 {
            margin: 0 0 5px;
            color: var(--primary-color);
            font-size: 26px;
        }

        p.subtitle {
            color: var(--text-gray);
            font-size: 15px;
            margin-bottom: 30px;
        }

        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .input-group label {
            display: block;
            font-size: 15px;
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 8px;
        }

        .input-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #f1f2f6;
            border-radius: 12px;
            font-family: 'Kanit';
            font-size: 16px;
            box-sizing: border-box;
            transition: 0.3s;
            outline: none;
            color: var(--text-dark);
        }

        .input-group input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.1);
        }

        .btn-login {
            background: var(--primary-color);
            color: white;
            border: none;
            width: 100%;
            padding: 14px;
            border-radius: 12px;
            font-family: 'Kanit';
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 10px;
            box-shadow: 0 8px 20px rgba(46, 125, 50, 0.2);
        }

        .btn-login:hover {
            background: #1b5e20; /* สีเขียวเข้มขึ้นตอนเอาเมาส์ชี้ */
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(46, 125, 50, 0.3);
        }

        /* เครดิตผู้พัฒนา */
        .developer-credit {
            margin-top: 25px;
            padding-top: 15px;
            border-top: 1px dashed #eee;
            font-size: 14px;
            color: #b2bec3;
            font-weight: 400;
        }

        .developer-credit span {
            color: var(--primary-color);
            font-weight: 500;
        }

        .swal2-container {
            font-family: 'Kanit', sans-serif;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <h2>🌿 POS ชุมชน</h2>
        <p style="margin:0 0 5px; color:var(--text-dark); font-weight:600; font-size:18px;">บ้านหนองนกทา</p>
        <p class="subtitle">กรุณาเข้าสู่ระบบเพื่อใช้งาน</p>

        <form method="POST">
            <div class="input-group">
                <label>ชื่อผู้ใช้งาน (Username)</label>
                <input type="text" name="username" placeholder="กรอกชื่อผู้ใช้งาน" required autofocus>
            </div>
            <div class="input-group">
                <label>รหัสผ่าน (Password)</label>
                <input type="password" name="password" placeholder="กรอกรหัสผ่าน" required>
            </div>
            <button type="submit" name="login" class="btn-login">เข้าสู่ระบบ</button>
        </form>

        <div class="developer-credit">
            พัฒนาระบบ โดย <span>อนันตญา ศรีโคตา</span>
        </div>
    </div>

    <?php if($status == 'error'): ?>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'เข้าสู่ระบบไม่สำเร็จ',
                text: 'ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้องค่ะ!',
                confirmButtonColor: '#2e7d32'
            });
        </script>
    <?php elseif($status == 'logout'): ?>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'ออกจากระบบแล้ว',
                text: 'ไว้พบกันใหม่นะคะ 🌿',
                showConfirmButton: false,
                timer: 1500
            }).then(() => {
                window.history.replaceState(null, null, window.location.pathname);
            });
        </script>
    <?php elseif($status == 'success'): ?>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'เข้าสู่ระบบสำเร็จ!',
                text: 'กำลังพาท่านไปหน้าหลัก...',
                showConfirmButton: false,
                timer: 1500
            }).then(() => {
                window.location.href = 'index.php';
            });
        </script>
    <?php endif; ?>

</body>
</html>