<link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>
    :root {
        --nav-bg: #ffffff;
        --nav-text: #2d3436; /* ปรับตัวหนังสือให้เข้มขึ้นเพื่อผู้สูงอายุอ่านง่าย */
        --accent-green: #2e7d32; /* เปลี่ยนเป็นสีเขียวธรรมชาติ */
        --soft-green-hover: #e8f5e9; /* สีเขียวอ่อนเวลาเอาเมาส์ชี้ */
        --shadow: 0 2px 15px rgba(46, 125, 50, 0.08); /* เงาอมเขียวนิดๆ */
    }

    /* แถบเมนูหลัก */
    .top-navbar {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 70px;
        background: var(--nav-bg);
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0 30px;
        box-sizing: border-box;
        box-shadow: var(--shadow);
        z-index: 2000;
        font-family: 'Kanit', sans-serif;
    }

    .nav-left {
        display: flex;
        align-items: center;
        gap: 40px;
    }

    .nav-logo {
        font-size: 22px;
        font-weight: 600;
        color: var(--accent-green);
        text-decoration: none;
    }

    .nav-links {
        display: flex;
        list-style: none;
        margin: 0;
        padding: 0;
        gap: 10px;
    }

    .nav-item {
        position: relative;
    }

    .nav-link {
        text-decoration: none;
        color: var(--nav-text);
        padding: 8px 15px;
        border-radius: 10px;
        transition: 0.3s;
        font-weight: 500; /* ปรับให้หนาขึ้นนิดนึงให้อ่านง่าย */
        display: flex;
        align-items: center;
        gap: 8px;
        line-height: 1;
    }

    .nav-link:hover {
        background: var(--soft-green-hover);
        color: var(--accent-green);
    }

    /* ระบบ Dropdown */
    .dropdown-menu {
        position: absolute;
        top: 100%;
        left: 0;
        background: transparent;
        min-width: 250px;
        display: none;
        flex-direction: column;
        padding-top: 10px;
        z-index: 2100;
    }

    .dropdown-content {
        background: white;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        padding: 15px 10px;
        border: 1px solid rgba(46, 125, 50, 0.1);
    }

    .nav-item:hover .dropdown-menu {
        display: flex;
    }

    .dropdown-item {
        padding: 12px 20px;
        text-decoration: none;
        color: var(--nav-text);
        border-radius: 12px;
        transition: 0.2s;
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        line-height: 1.5;
    }

    .dropdown-item:hover {
        background: var(--soft-green-hover);
        color: var(--accent-green);
        transform: translateX(5px);
    }

    /* ฝั่งขวา: Time & User */
    .nav-right {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .realtime-clock {
        background: var(--soft-green-hover);
        padding: 6px 18px;
        border-radius: 20px;
        font-size: 14px;
        color: var(--accent-green);
        border: 1px solid #c8e6c9;
        white-space: nowrap;
        font-weight: 500;
    }

    .user-profile {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 500;
        color: var(--nav-text);
        white-space: nowrap;
    }

    /* ปุ่มออกจากระบบ (เก็บสีแดงไว้เพื่อสื่อถึงการหยุด/ออก) */
    .btn-logout {
        color: #d63031;
        text-decoration: none;
        font-size: 14px;
        padding: 6px 15px;
        border: 1px solid #d63031;
        border-radius: 8px;
        transition: 0.3s;
        font-weight: 500;
    }

    .btn-logout:hover {
        background: #ffebee;
    }

    .main-content {
        margin-top: 70px;
        padding: 20px;
        width: 100%;
        box-sizing: border-box;
    }
</style>

<nav class="top-navbar">
    <div class="nav-left">
        <a href="/pos/index.php" class="nav-logo">🌿 POS ชุมชน</a>

        <ul class="nav-links">
            <li><a href="/pos/index.php" class="nav-link">🛒 ขายสินค้า</a></li>

            <li class="nav-item">
                <a href="javascript:void(0)" class="nav-link">⚙️ จัดการระบบ ▾</a>
                <div class="dropdown-menu">
                    <div class="dropdown-content">
                        <a href="/pos/admin/manage_products.php" class="dropdown-item">📦 จัดการสต็อกสินค้า</a>
                        <a href="/pos/admin/manage_categories.php" class="dropdown-item">📁 จัดการหมวดหมู่</a>
                        <a href="/pos/admin/manage_houses.php" class="dropdown-item">🏠 จัดการสมาชิก/ปันผล</a>
                        <a href="/pos/admin/manage_users.php" class="dropdown-item">👩‍💻 จัดการพนักงาน</a>
                    </div>
                </div>
            </li>

            <li class="nav-item">
                <a href="/pos/admin/sales_report.php" class="nav-link">📊 รายงานการขาย</a>
            </li>
        </ul>
    </div>

    <div class="nav-right">
        <div class="realtime-clock" id="liveClock">กำลังโหลดเวลา...</div>
        <div class="user-profile">
            <span>👤 <?= isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'ผู้ใช้งาน' ?></span>
        </div>
        <a href="/pos/logout.php" class="btn-logout">ออกจากระบบ</a>
    </div>
</nav>

<script>
    function updateClock() {
        const now = new Date();
        const options = {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        };
        document.getElementById('liveClock').innerText = now.toLocaleDateString('th-TH', options);
    }
    setInterval(updateClock, 1000);
    updateClock();
</script>