<?php
include '../config.php';

// --- รับค่าตัวกรองพนักงาน ---
$selected_staff = isset($_GET['staff_id']) ? $_GET['staff_id'] : '';
$staff_filter = "";
if ($selected_staff != '') {
    // เพิ่มเงื่อนไขกรองเฉพาะพนักงานที่เลือก (สมมติว่าใน tb_orders มีคอลัมน์ user_id)
    $staff_filter = " AND user_id = '$selected_staff'";
}

// 1. คำนวณยอดขายวันนี้ และ บิลขาย
$today = date('Y-m-d');
$sql_today = "SELECT SUM(total_amount) as daily_total, COUNT(order_id) as bill_count 
              FROM tb_orders WHERE DATE(order_date) = '$today' $staff_filter";
$res_today = mysqli_fetch_assoc(mysqli_query($conn, $sql_today));

$daily_total = $res_today['daily_total'] ?? 0;
$bill_count = $res_today['bill_count'] ?? 0;
$avg_bill = ($bill_count > 0) ? ($daily_total / $bill_count) : 0;

// 2. คำนวณการเติบโต (เทียบกับเมื่อวาน)
$yesterday = date('Y-m-d', strtotime('-1 day'));
$sql_yest = "SELECT SUM(total_amount) as y_total 
             FROM tb_orders WHERE DATE(order_date) = '$yesterday' $staff_filter";
$res_yest = mysqli_fetch_assoc(mysqli_query($conn, $sql_yest));
$y_total = $res_yest['y_total'] ?? 0;

$growth = 0;
$growth_sign = '';
$growth_color = '#a4b0be';
if ($y_total > 0) {
    $growth = (($daily_total - $y_total) / $y_total) * 100;
    $growth_sign = ($growth > 0) ? '+' : '';
    $growth_color = ($growth >= 0) ? '#3498db' : '#ff6b81';
} elseif ($daily_total > 0) {
    $growth = 100;
    $growth_sign = '+';
    $growth_color = '#3498db';
}

// 3. ดึงข้อมูลรายชั่วโมงของวันนี้ (สำหรับทำกราฟ)
$hourly_sales = array_fill(0, 24, 0);
$sql_hourly = "SELECT HOUR(order_date) as h, SUM(total_amount) as total 
               FROM tb_orders 
               WHERE DATE(order_date) = '$today' $staff_filter
               GROUP BY HOUR(order_date)";
$res_hourly = mysqli_query($conn, $sql_hourly);
if ($res_hourly) {
    while ($r = mysqli_fetch_assoc($res_hourly)) {
        $hourly_sales[(int)$r['h']] = (float)$r['total'];
    }
}
$js_hourly_data = implode(',', $hourly_sales);

$js_labels = [];
for ($i = 0; $i < 24; $i++) { $js_labels[] = sprintf("'%02d:00'", $i); }
$js_labels_str = implode(',', $js_labels);

// 4. สินค้าขายดี 5 อันดับ
$sql_best_seller = "SELECT p.name, SUM(d.qty) as total_qty 
                    FROM tb_order_details d 
                    JOIN tb_products p ON d.product_id = p.product_id 
                    JOIN tb_orders o ON d.order_id = o.order_id
                    WHERE DATE(o.order_date) = '$today' $staff_filter
                    GROUP BY d.product_id 
                    ORDER BY total_qty DESC LIMIT 5";
$query_best = mysqli_query($conn, $sql_best_seller);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>แดชบอร์ดสรุปยอด - ระบบร้านค้าชุมชน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --primary-blue: #3498db;
            --primary-pink: #ff8ca1;
            --bg-color: #f4f6f9;
            --card-bg: #ffffff;
            --text-dark: #2f3640;
            --text-gray: #7f8fa6;
        }

        body { font-family: 'Kanit', sans-serif; background-color: var(--bg-color); margin: 0; padding: 0; color: var(--text-dark); }
        .main-content { margin-top: 70px; padding: 30px; box-sizing: border-box; width: 100%; }
        .dashboard-container { max-width: 1200px; margin: auto; }

        /* ส่วน Header ของ Dashboard */
        .dash-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .dash-title {
            font-size: 22px;
            color: #1e3799; /* สีน้ำเงินเข้มตามเรฟ */
            font-weight: 600;
            margin: 0;
        }

        /* Custom Select สำหรับตัวกรอง */
        .filter-group { display: flex; gap: 15px; }
        .custom-select-wrapper { position: relative; width: 220px; }
        .custom-select-trigger {
            padding: 10px 20px; background: white; border-radius: 12px;
            border: 1px solid #d1d8e0; cursor: pointer; display: flex;
            justify-content: space-between; align-items: center;
            font-size: 14px; color: var(--text-dark); font-weight: 500;
            box-shadow: 0 2px 5px rgba(0,0,0,0.02); transition: 0.3s;
        }
        .custom-select-wrapper.active .custom-select-trigger { border-color: var(--primary-blue); box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2); }
        .custom-options {
            position: absolute; top: calc(100% + 5px); left: 0; right: 0; background: white;
            border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            display: none; z-index: 100; padding: 10px; border: 1px solid #f1f2f6;
            max-height: 250px; overflow-y: auto;
        }
        .custom-options.show { display: block; animation: fadeIn 0.2s; }
        .custom-option { padding: 10px 15px; cursor: pointer; border-radius: 8px; transition: 0.2s; font-size: 14px; }
        .custom-option:hover, .custom-option.selected { background: #f0f8ff; color: var(--primary-blue); }

        /* Card ดีไซน์ */
        .summary-card { background: var(--card-bg); border-radius: 20px; box-shadow: 0 8px 25px rgba(0,0,0,0.03); padding: 30px; margin-bottom: 25px; border: 1px solid #ecf0f1; }
        .top-badge { display: inline-block; background: #0097e6; color: white; padding: 5px 15px; border-radius: 8px; font-size: 14px; margin-bottom: 20px; }
        .summary-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; }
        .summary-box h3 { margin: 0; font-size: 18px; color: var(--text-dark); font-weight: 600; }
        .summary-box .amount { font-size: 45px; font-weight: 700; color: var(--primary-blue); margin: 5px 0 0; }
        .divider { border-top: 1px solid #f1f2f6; margin: 0; }
        .sub-stats { display: grid; grid-template-columns: 1fr 1fr 1fr; text-align: center; padding-top: 25px; }
        .sub-stat-box h4 { margin: 0; font-size: 15px; color: var(--text-dark); font-weight: 600; }
        .sub-stat-box .val { font-size: 24px; color: var(--primary-blue); font-weight: 600; margin-top: 5px; }
        .sub-stat-box .val.zero { color: var(--text-dark); text-decoration: underline; }

        .chart-header { display: flex; align-items: center; gap: 10px; font-size: 18px; color: #20bf6b; font-weight: 600; margin-bottom: 20px; }
        .chart-container { position: relative; height: 300px; width: 100%; }

        .best-seller-card { background: white; padding: 25px; border-radius: 20px; box-shadow: 0 8px 25px rgba(0,0,0,0.03); border: 1px solid #ecf0f1; }
        .best-seller-card h3 { margin: 0 0 20px; color: var(--text-dark); display: flex; align-items: center; gap: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; border-bottom: 2px solid #f1f2f6; color: var(--text-gray); }
        td { padding: 12px; border-bottom: 1px solid #f9f9f9; }
    </style>
</head>

<body>

    <?php include '../includes/navbar.php'; ?>

    <div class="main-content">
        <div class="dashboard-container">
            
            <div class="dash-header">
                <h1 class="dash-title">ยอดขายวันนี้ <?= date('d/m/Y H:i') ?></h1>
                
                <div class="filter-group">
                    <form method="GET" id="filterForm">
                        <div class="custom-select-wrapper" id="staffSelect">
                            <div class="custom-select-trigger">
                                <?php
                                    // หาชื่อพนักงานที่ถูกเลือกมาแสดง (ถ้ามี)
                                    $staff_label = "👥 พนักงานทั้งหมด";
                                    if ($selected_staff != '') {
                                        // ปรับชื่อ tb_users ตามฐานข้อมูลจริงของคุณ
                                        $q_staff = mysqli_query($conn, "SELECT username FROM tb_users WHERE user_id = '$selected_staff'");
                                        if ($q_staff && mysqli_num_rows($q_staff) > 0) {
                                            $r_staff = mysqli_fetch_assoc($q_staff);
                                            $staff_label = "👤 " . $r_staff['username'];
                                        }
                                    }
                                ?>
                                <span id="staffLabel"><?= $staff_label ?></span>
                                <span>▾</span>
                            </div>
                            <div class="custom-options">
                                <div class="custom-option <?= ($selected_staff == '') ? 'selected' : '' ?>" data-id="">👥 พนักงานทั้งหมด</div>
                                <?php
                                // ดึงรายชื่อพนักงานทั้งหมด (ปรับ query ตามตารางจริงของคุณ)
                                $users = mysqli_query($conn, "SELECT * FROM tb_users");
                                if ($users) {
                                    while ($u = mysqli_fetch_assoc($users)) {
                                        $sel = ($selected_staff == $u['user_id']) ? 'selected' : '';
                                        echo "<div class='custom-option $sel' data-id='".$u['user_id']."'>👤 ".$u['username']."</div>";
                                    }
                                }
                                ?>
                            </div>
                        </div>
                        <input type="hidden" name="staff_id" id="staff_id" value="<?= $selected_staff ?>">
                    </form>
                </div>
            </div>

            <div class="summary-card">
                <div class="top-badge">📅 ข้อมูล ณ วันนี้</div>
                
                <div class="summary-grid">
                    <div class="summary-box">
                        <h3>ยอดรวม</h3>
                        <div class="amount">฿<?= number_format($daily_total, 2) ?></div>
                    </div>
                    <div class="summary-box">
                        <h3>การเติบโต (เทียบเมื่อวาน)</h3>
                        <div class="amount" style="color: <?= $growth_color ?>;">
                            <?= $growth_sign ?><?= number_format($growth, 0) ?>%
                        </div>
                    </div>
                </div>

                <div class="divider"></div>

                <div class="sub-stats">
                    <div class="sub-stat-box" style="border-right: 1px solid #f1f2f6;">
                        <h4>บิลยกเลิก</h4>
                        <div class="val zero">0</div>
                    </div>
                    <div class="sub-stat-box" style="border-right: 1px solid #f1f2f6;">
                        <h4>บิลขาย</h4>
                        <div class="val"><?= $bill_count ?></div>
                    </div>
                    <div class="sub-stat-box">
                        <h4>เฉลี่ย/บิล</h4>
                        <div class="val" style="color: #74b9ff; text-decoration: underline;">
                            ฿<?= number_format($avg_bill, 2) ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="summary-card">
                <div class="chart-header">
                    <span style="background:#20bf6b; color:white; border-radius:50%; width:25px; height:25px; display:inline-flex; align-items:center; justify-content:center; font-size:14px;">🕒</span>
                    ช่วงเวลา (24 ชั่วโมง)
                </div>
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>

            <div class="best-seller-card">
                <h3>🏆 5 อันดับสินค้าขายดี (วันนี้)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>ชื่อสินค้า</th>
                            <th style="text-align: right;">จำนวนที่ขายได้</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($query_best && mysqli_num_rows($query_best) > 0) {
                            while ($row = mysqli_fetch_assoc($query_best)):
                            ?>
                                <tr>
                                    <td><strong><?= $row['name'] ?></strong></td>
                                    <td style="text-align: right; color: var(--primary-blue); font-weight:600;">
                                        <?= number_format($row['total_qty']) ?> ชิ้น
                                    </td>
                                </tr>
                            <?php 
                            endwhile;
                        } else {
                            echo "<tr><td colspan='2' style='text-align:center; padding:30px; color:#999;'>ยังไม่มีข้อมูลการขายในวันนี้</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <script>
        // --- ระบบ Dropdown เลือกพนักงาน ---
        const staffWrapper = document.getElementById('staffSelect');
        const staffTrigger = staffWrapper.querySelector('.custom-select-trigger');
        const staffOptions = staffWrapper.querySelector('.custom-options');
        const staffInput = document.getElementById('staff_id');
        const filterForm = document.getElementById('filterForm');

        staffTrigger.onclick = () => {
            staffOptions.classList.toggle('show');
            staffWrapper.classList.toggle('active');
        };

        staffWrapper.querySelectorAll('.custom-option').forEach(opt => {
            opt.onclick = function() {
                staffInput.value = this.dataset.id;
                optionsCont.classList.remove('show');
                // เมื่อเลือกแล้ว ให้ Submit ฟอร์มทันทีเพื่อโหลดข้อมูลใหม่
                filterForm.submit();
            }
        });

        window.onclick = (e) => { 
            if (!staffWrapper.contains(e.target)) {
                staffOptions.classList.remove('show'); 
                staffWrapper.classList.remove('active');
            }
        };

        // --- ระบบกราฟ Chart.js ---
        const ctx = document.getElementById('salesChart').getContext('2d');
        let gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(52, 152, 219, 0.4)');
        gradient.addColorStop(1, 'rgba(52, 152, 219, 0.0)');

        const salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [<?= $js_labels_str ?>],
                datasets: [{
                    label: 'ยอดขาย (บาท)',
                    data: [<?= $js_hourly_data ?>],
                    borderColor: '#3498db',
                    backgroundColor: gradient,
                    borderWidth: 3,
                    pointBackgroundColor: '#3498db',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#2f3640',
                        titleFont: { family: 'Kanit', size: 14 },
                        bodyFont: { family: 'Kanit', size: 14 },
                        padding: 10,
                        callbacks: { label: function(context) { return ' ยอดขาย: ฿' + context.parsed.y.toLocaleString(); } }
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { family: 'Kanit' }, color: '#a4b0be' } },
                    y: {
                        grid: { color: '#f1f2f6' },
                        ticks: { font: { family: 'Kanit' }, color: '#a4b0be', callback: function(value) { return '฿' + value; } },
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>