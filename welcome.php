<?php
session_start();

// ถ้ายังไม่ได้ล็อกอิน ให้เด้งกลับไปหน้า login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['full_name']; 
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ยินดีต้อนรับ - ระบบร้านค้าชุมชน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-pink: #ff8ca1;
            --primary-light: #fff3f5;
            --primary-green: #00b894;
            --bg-cream: #fffff0;
            --text-dark: #2d3436;
            --text-gray: #636e72;
            --soft-border: #ffe0e6;
        }

        body {
            font-family: 'Kanit', sans-serif;
            background-color: var(--bg-cream);
            margin: 0;
            padding: 0;
            color: var(--text-dark);
            /* จัดกึ่งกลางหน้าจอ */
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background-image: radial-gradient(circle at top right, #fff9fa 0%, transparent 40%), 
                              radial-gradient(circle at bottom left, #fff3f5 0%, transparent 40%);
        }

        /* กล่องหลักแบบแนวนอน */
        .welcome-wrapper {
            display: flex;
            flex-direction: row;
            background: white;
            border-radius: 40px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.05);
            max-width: 950px;
            width: 90%;
            min-height: 450px;
            overflow: hidden;
            border: 2px solid var(--soft-border);
        }

        /* ฝั่งซ้าย: ทักทาย */
        .welcome-left {
            flex: 1;
            background: linear-gradient(135deg, var(--primary-light) 0%, #ffe0e6 100%);
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            border-right: 2px dashed white;
        }

        .profile-img {
            width: 130px;
            height: 130px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 60px;
            box-shadow: 0 10px 25px rgba(255,140,161,0.3);
            border: 5px solid white;
        }

        h1 {
            color: var(--primary-pink);
            font-size: 32px;
            margin: 0 0 10px;
            font-weight: 700;
        }

        p {
            color: var(--text-dark);
            font-size: 18px;
            margin: 0;
            font-weight: 500;
        }
        .role-text {
            color: var(--text-gray);
            font-size: 15px;
            margin-top: 5px;
            font-weight: 400;
        }

        /* ฝั่งขวา: เมนูลัด */
        .welcome-right {
            flex: 1.3;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: white;
        }

        .right-title {
            margin-top: 0;
            margin-bottom: 25px;
            color: var(--text-dark);
            font-size: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ปุ่มทางลัดแบบ Grid 2x2 */
        .shortcut-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            width: 100%;
        }

        .btn-shortcut {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            padding: 25px 20px;
            background: white;
            border: 2px solid #f1f2f6;
            border-radius: 20px;
            text-decoration: none;
            color: var(--text-dark);
            transition: 0.3s;
            font-weight: 500;
            font-size: 16px;
            position: relative;
            overflow: hidden;
        }

        .btn-shortcut .icon { 
            font-size: 32px; 
            margin-bottom: 12px; 
            transition: 0.3s;
        }

        .btn-shortcut:hover {
            border-color: var(--primary-pink);
            background: var(--primary-light);
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(255,140,161,0.15);
            color: var(--primary-pink);
        }
        
        .btn-shortcut:hover .icon {
            transform: scale(1.1);
        }

        /* ตกแต่งปุ่มขายสินค้าให้เด่นสุดๆ */
        .btn-pos {
            background: var(--primary-pink);
            color: white;
            border-color: var(--primary-pink);
            box-shadow: 0 8px 20px rgba(255,140,161,0.3);
        }
        .btn-pos:hover {
            background: #ff758f;
            color: white;
        }

        /* Responsive เผื่อดูในจอเล็ก */
        @media (max-width: 768px) {
            .welcome-wrapper {
                flex-direction: column;
            }
            .welcome-left {
                border-right: none;
                border-bottom: 2px dashed white;
                padding: 40px 20px;
            }
        }
    </style>
</head>
<body>

    <div class="welcome-wrapper">
        <div class="welcome-left">
            <div class="profile-img">🌸</div>
            <h1>Welcome</h1>
            <p><?= $username ?></p>
            <div class="role-text">ผู้ดูแลระบบร้านค้าชุมชน</div>
        </div>

        <div class="welcome-right">
            <h3 class="right-title">🚀 เมนูลัดเริ่มต้นการทำงาน</h3>
            <div class="shortcut-grid">
                <a href="index.php" class="btn-shortcut btn-pos">
                    <span class="icon">🛒</span>
                    เปิดระบบขายสินค้า (POS)
                </a>
                <a href="admin/sales_report.php" class="btn-shortcut">
                    <span class="icon">📊</span>
                    รายงานการขายและสต็อก
                </a>
                <a href="admin/manage_products.php" class="btn-shortcut">
                    <span class="icon">📦</span>
                    จัดการสต็อกสินค้า
                </a>
                <a href="admin/manage_houses.php" class="btn-shortcut">
                    <span class="icon">🏠</span>
                    จัดการสมาชิก
                </a>
            </div>
        </div>
    </div>

</body>
</html>