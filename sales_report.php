<?php
session_start();
include '../config.php';

// ==========================================
// 🚀 1. ส่วนรับ AJAX สำหรับดึงรายละเอียดบิล
// ==========================================
if (isset($_GET['action']) && $_GET['action'] == 'get_order_details') {
    header('Content-Type: application/json');
    $order_id = mysqli_real_escape_string($conn, $_GET['order_id']);
    
    $sql_head = "SELECT * FROM tb_orders WHERE order_id = '$order_id'";
    $res_head = mysqli_query($conn, $sql_head);
    $order = mysqli_fetch_assoc($res_head);
    
    $sql_det = "SELECT * FROM tb_order_details WHERE order_id = '$order_id'";
    $res_det = mysqli_query($conn, $sql_det);
    $items = [];
    while($row = mysqli_fetch_assoc($res_det)) {
        $items[] = $row;
    }
    echo json_encode(['status' => 'success', 'order' => $order, 'items' => $items]);
    exit;
}

// ==========================================
// 📊 2. ระบบจัดการตัวกรองวันที่
// ==========================================
$range = isset($_GET['range']) ? $_GET['range'] : 'today';
$today = date('Y-m-d');

if ($range == 'today') {
    $start_date = $today;
    $end_date = $today;
} elseif ($range == 'yesterday') {
    $start_date = date('Y-m-d', strtotime('-1 day'));
    $end_date = date('Y-m-d', strtotime('-1 day'));
} elseif ($range == '7days') {
    $start_date = date('Y-m-d', strtotime('-6 days'));
    $end_date = $today;
} else { 
    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : $today;
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : $today;
}

// ==========================================
// 📈 3. ดึงข้อมูลรายงานการขาย
// ==========================================
$sql_summary = "SELECT 
                    COUNT(DISTINCT o.order_id) as total_bills,
                    SUM(d.subtotal) as total_sales,
                    SUM(d.cost_price * d.qty) as total_cost,
                    SUM(CASE WHEN o.payment_method = 'credit' THEN o.total_amount ELSE 0 END) as total_debt
                FROM tb_orders o
                JOIN tb_order_details d ON o.order_id = d.order_id
                WHERE DATE(o.order_date) BETWEEN '$start_date' AND '$end_date'";
$res_summary = mysqli_query($conn, $sql_summary);
$summary = mysqli_fetch_assoc($res_summary);

$total_bills = $summary['total_bills'] ?? 0;
$total_sales = $summary['total_sales'] ?? 0;
$total_cost = $summary['total_cost'] ?? 0;
$total_profit = $total_sales - $total_cost;
$total_debt_period = $summary['total_debt'] ?? 0;

$sql_history = "SELECT * FROM tb_orders 
                WHERE DATE(order_date) BETWEEN '$start_date' AND '$end_date' 
                ORDER BY order_date DESC";
$res_history = mysqli_query($conn, $sql_history);
$table_total_amount = 0;

$sql_bestseller = "SELECT product_name, SUM(qty) as total_sold, SUM(subtotal) as total_revenue 
                   FROM tb_order_details d
                   JOIN tb_orders o ON d.order_id = o.order_id
                   WHERE DATE(o.order_date) BETWEEN '$start_date' AND '$end_date'
                   GROUP BY product_name 
                   ORDER BY total_sold DESC LIMIT 15";
$res_bestseller = mysqli_query($conn, $sql_bestseller);

$sql_chart = "SELECT DATE(order_date) as s_date, SUM(total_amount) as daily_total 
              FROM tb_orders 
              GROUP BY DATE(order_date) 
              ORDER BY DATE(order_date) DESC LIMIT 10";
$res_chart = mysqli_query($conn, $sql_chart);
$dates = []; $sales = [];
if($res_chart) {
    while($r = mysqli_fetch_assoc($res_chart)) {
        array_unshift($dates, date('d/m', strtotime($r['s_date'])));
        array_unshift($sales, (float)$r['daily_total']);
    }
}
$json_dates = json_encode($dates);
$json_sales = json_encode($sales);

// ==========================================
// 📦 4. ดึงข้อมูลรายงานสต็อกสินค้า
// ==========================================
$sql_stock_sum = "SELECT 
                    COUNT(product_id) as total_products,
                    SUM(current_stock * cost_price) as total_stock_value,
                    SUM(CASE WHEN current_stock <= min_stock THEN 1 ELSE 0 END) as low_stock_count
                  FROM tb_products";
$res_stock_sum = mysqli_query($conn, $sql_stock_sum);
$stock_sum = mysqli_fetch_assoc($res_stock_sum);

$sql_cat_count = "SELECT COUNT(*) as c FROM tb_categories";
$cat_count = mysqli_fetch_assoc(mysqli_query($conn, $sql_cat_count))['c'];

$sql_cats = "SELECT * FROM tb_categories";
$res_cats = mysqli_query($conn, $sql_cats);

$sql_stock_list = "SELECT p.*, c.category_name 
                   FROM tb_products p 
                   LEFT JOIN tb_categories c ON p.category_id = c.category_id 
                   ORDER BY (p.current_stock <= p.min_stock) DESC, p.product_id DESC";
$res_stock_list = mysqli_query($conn, $sql_stock_list);

function getPaymentLabel($method) {
    // ปรับสีป้ายให้เข้ากับธีมเขียว
    if($method == 'cash') return '<span class="badge" style="background:#e8f5e9; color:#2e7d32;">เงินสด</span>';
    if($method == 'transfer') return '<span class="badge" style="background:#e3f2fd; color:#1976d2;">โอนเงิน</span>';
    if($method == 'welfare') return '<span class="badge" style="background:#f3e5f5; color:#8e44ad;">สวัสดิการ</span>';
    if($method == 'credit') return '<span class="badge" style="background:#ffebee; color:#d32f2f;">ค้างชำระ</span>';
    return $method;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายงานระบบ - ระบบร้านค้าชุมชน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            /* 🌿 โทนสีเขียวธรรมชาติ */
            --bg-color: #fffdf7; 
            --primary-color: #2e7d32; 
            --primary-light: #e8f5e9;
            --success-color: #4caf50; 
            --text-dark: #2d3436; 
            --text-gray: #636e72;
            --highlight-yellow: #ffb74d; /* ส้มเหลืองนวลๆ */
            --soft-border: #c8e6c9;
        }

        body { font-family: 'Kanit', sans-serif; background-color: var(--bg-color); margin: 0; padding: 0; color: var(--text-dark); }
        .main-content { margin-top: 70px; padding: 30px; box-sizing: border-box; width: 100%; max-width: 1200px; margin-left: auto; margin-right: auto;}
        
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .page-title { font-size: 26px; font-weight: 600; color: var(--primary-color); margin: 0; display: flex; align-items: center; gap: 10px; }

        .filter-wrapper { display: flex; align-items: center; gap: 10px; margin-bottom: 25px; flex-wrap: wrap; }
        .date-pills { display: flex; gap: 8px; background: white; padding: 5px; border-radius: 30px; border: 1.5px solid var(--soft-border); }
        .date-pill { text-decoration: none; color: var(--text-gray); padding: 8px 20px; border-radius: 25px; font-size: 15px; font-weight: 500; transition: 0.2s; cursor: pointer; border: none; background: none; font-family: 'Kanit'; }
        .date-pill:hover { background: var(--primary-light); color: var(--primary-color); }
        .date-pill.active { background: var(--primary-color); color: white; box-shadow: 0 4px 10px rgba(46, 125, 50, 0.2); }
        
        .custom-date-form { display: none; align-items: center; gap: 10px; background: white; padding: 8px 15px; border-radius: 30px; border: 1.5px solid var(--soft-border); animation: fadeIn 0.3s; }
        .filter-input { border: none; font-family: 'Kanit'; font-size: 14px; outline: none; background: #f9fbf9; padding: 5px 10px; border-radius: 8px; border: 1px solid #eee; }
        .btn-filter { background: var(--highlight-yellow); color: white; border: none; padding: 6px 15px; border-radius: 20px; cursor: pointer; font-family: 'Kanit'; font-size: 14px; font-weight: 500; transition: 0.2s; }
        .btn-filter:hover { background: #f57c00; }

        .tabs { display: flex; gap: 10px; border-bottom: 2px solid var(--soft-border); margin-bottom: 25px; padding-bottom: 10px; }
        .tab-btn { background: none; border: none; font-family: 'Kanit'; font-size: 16px; font-weight: 500; color: var(--text-gray); padding: 10px 20px; cursor: pointer; border-radius: 12px; transition: 0.3s; }
        .tab-btn:hover { background: var(--primary-light); color: var(--primary-color); }
        .tab-btn.active { background: var(--primary-color); color: white; box-shadow: 0 4px 10px rgba(46, 125, 50, 0.2); }

        .tab-content { display: none; animation: fadeIn 0.3s; }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        /* ปรับสีการ์ด Dashboard ให้คุมโทนชัดเจน */
        .summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .summary-card { background: white; padding: 25px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid var(--soft-border); text-align: center; border-bottom: 4px solid transparent; transition: 0.3s; }
        .summary-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(46, 125, 50, 0.08); }
        .summary-title { font-size: 14px; color: var(--text-gray); font-weight: 500; margin-bottom: 5px; }
        .summary-value { font-size: 26px; font-weight: 700; margin: 0; }
        
        .report-table-container { background: white; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid var(--soft-border); overflow: hidden; margin-bottom: 30px;}
        table { width: 100%; border-collapse: collapse; }
        th { background: var(--primary-light); color: var(--primary-color); padding: 15px; text-align: left; font-weight: 500; font-size: 15px; border-bottom: 2px solid var(--soft-border); }
        td { padding: 15px; border-bottom: 1px solid #f9f9f9; font-size: 14px; }
        .t-footer { background: #fdfdfd; font-weight: 700; border-top: 2px solid var(--soft-border); }
        tr:hover td { background: #f9fdf9; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: 500; }
        .bg-gray { background: #f1f2f6; color: #2d3436; }
        .bg-warning { background: #fff3cd; color: #856404; }
        .bg-red { background: #ffebee; color: #d32f2f; }
        .bg-green { background: #e8f5e9; color: #2e7d32; }

        /* ปุ่มสีเขียวอ่อน */
        .btn-view { background: var(--primary-light); color: var(--primary-color); border: 1px solid var(--primary-color); padding: 6px 15px; border-radius: 8px; cursor: pointer; font-family: 'Kanit'; font-size: 13px; font-weight: 500; transition: 0.2s; }
        .btn-view:hover { background: var(--primary-color); color: white; }

        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); justify-content: center; align-items: center; z-index: 3000; }
        .modal-content { background: white; padding: 30px; border-radius: 20px; width: 450px; max-width: 90%; max-height: 85vh; overflow-y: auto; position: relative; font-family: 'Kanit'; border: 2px solid var(--soft-border); }
        .btn-close-modal { position: absolute; top: 15px; right: 20px; background: none; border: none; font-size: 20px; cursor: pointer; color: #b2bec3; transition: 0.2s; }
        .btn-close-modal:hover { color: var(--primary-color); }
        
        .receipt-header { text-align: center; margin-bottom: 20px; border-bottom: 2px dashed var(--soft-border); padding-bottom: 15px; }
        .receipt-table { width: 100%; margin-bottom: 20px; border-collapse: collapse; }
        .receipt-table th { background: transparent; color: #666; padding: 5px 0; border-bottom: 1px solid #eee; text-align: left; }
        .receipt-table td { padding: 10px 0; border-bottom: 1px dashed #eee; }
        .receipt-total { border-top: 2px solid #333; padding-top: 15px; text-align: right; }

        /* สไตล์กล่องเลือกหมวดหมู่ */
        .cat-select { padding: 8px 15px; border-radius: 10px; border: 1.5px solid var(--soft-border); font-family: 'Kanit'; font-size: 14px; outline: none; color: var(--text-dark); cursor: pointer; transition: 0.3s; background: white; }
        .cat-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1); }
    </style>
</head>
<body>

    <?php include '../includes/navbar.php'; ?>

    <div class="main-content">
        
        <div class="page-header">
            <h2 class="page-title">📊 สรุปรายงานร้านค้า</h2>
            <button class="tab-btn" style="background:var(--highlight-yellow); color:white; font-size: 14px;" onclick="window.print()">🖨️ พิมพ์รายงาน</button>
        </div>

        <div class="filter-wrapper">
            <div class="date-pills">
                <a href="?range=today" class="date-pill <?= $range == 'today' ? 'active' : '' ?>">วันนี้</a>
                <a href="?range=yesterday" class="date-pill <?= $range == 'yesterday' ? 'active' : '' ?>">เมื่อวาน</a>
                <a href="?range=7days" class="date-pill <?= $range == '7days' ? 'active' : '' ?>">7 วัน</a>
                <button type="button" class="date-pill <?= $range == 'custom' ? 'active' : '' ?>" onclick="toggleCustomDate()">กำหนดเอง ▾</button>
            </div>

            <form method="GET" id="customDateForm" class="custom-date-form" style="display: <?= $range == 'custom' ? 'flex' : 'none' ?>;">
                <input type="hidden" name="range" value="custom">
                <input type="date" name="start_date" class="filter-input" value="<?= $start_date ?>" required>
                <span style="color:#999;">-</span>
                <input type="date" name="end_date" class="filter-input" value="<?= $end_date ?>" required>
                <button type="submit" class="btn-filter">ค้นหา</button>
            </form>
        </div>

        <div class="tabs">
            <button class="tab-btn active" onclick="openTab('overview', this)">ภาพรวมการขาย</button>
            <button class="tab-btn" onclick="openTab('history', this)">ประวัติการขาย (บิล)</button>
            <button class="tab-btn" onclick="openTab('bestseller', this)">สินค้าขายดี</button>
            <button class="tab-btn" onclick="openTab('stock', this)">รายงานสต็อกสินค้า</button>
        </div>

        <div id="tab-overview" class="tab-content active">
            <h3 style="color:var(--text-gray); font-size:15px; margin-bottom:15px;">ยอดขายวันที่: <?= date('d/m/Y', strtotime($start_date)) ?> ถึง <?= date('d/m/Y', strtotime($end_date)) ?></h3>
            <div class="summary-grid">
                <div class="summary-card" style="border-bottom-color: var(--primary-color);"><div class="summary-title">ยอดขายรวม</div><div class="summary-value" style="color:var(--primary-color);">฿<?= number_format($total_sales, 2) ?></div></div>
                <div class="summary-card" style="border-bottom-color: #1976d2;"><div class="summary-title">กำไรสุทธิ</div><div class="summary-value" style="color:#1976d2;">฿<?= number_format($total_profit, 2) ?></div></div>
                <div class="summary-card" style="border-bottom-color: #8e44ad;"><div class="summary-title">จำนวนบิล</div><div class="summary-value" style="color:#8e44ad;"><?= number_format($total_bills) ?></div></div>
                <div class="summary-card" style="border-bottom-color: #e57373;"><div class="summary-title">ยอดเซ็น (บิลใหม่)</div><div class="summary-value" style="color:#e57373;">฿<?= number_format($total_debt_period, 2) ?></div></div>
            </div>
            <div style="background:white; padding:20px; border-radius:20px; border:1px solid var(--soft-border); height:350px;">
                <canvas id="salesChart"></canvas>
            </div>
        </div>

        <div id="tab-history" class="tab-content">
            <div class="report-table-container">
                <table>
                    <thead>
                        <tr>
                            <th>บิล</th><th>เวลา</th><th>ลูกค้า</th><th>พนักงาน</th>
                            <th class="text-right">ยอดรวม</th><th class="text-center">ชำระด้วย</th><th class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($res_history) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($res_history)): 
                                $table_total_amount += $row['total_amount'];
                            ?>
                                <tr>
                                    <td><strong>#<?= str_pad($row['order_id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
                                    <td><?= date('d/m/Y H:i', strtotime($row['order_date'])) ?></td>
                                    <td><?= $row['house_no'] ? "บ้าน $row[house_no] ม.$row[village_no]" : '<span style="color:#ccc;">บุคคลทั่วไป</span>' ?></td>
                                    <td><span class="badge bg-gray">👤 ID: <?= $row['user_id'] ?></span></td>
                                    <td class="text-right" style="color:var(--text-dark); font-weight:600;">฿<?= number_format($row['total_amount'], 2) ?></td>
                                    <td class="text-center"><?= getPaymentLabel($row['payment_method']) ?></td>
                                    <td class="text-center"><button class="btn-view" onclick="viewBill(<?= $row['order_id'] ?>)">🔍 ดูบิล</button></td>
                                </tr>
                            <?php endwhile; ?>
                            <tr class="t-footer">
                                <td colspan="4" class="text-right" style="padding:20px;">ยอดขายรวมตามช่วงวันที่เลือก:</td>
                                <td class="text-right" style="color:var(--primary-color); font-size:18px;">฿<?= number_format($table_total_amount, 2) ?></td>
                                <td colspan="2"></td>
                            </tr>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center" style="padding:40px; color:#999;">ไม่พบข้อมูลค่ะ</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="tab-bestseller" class="tab-content">
            <div class="report-table-container">
                <table>
                    <thead>
                        <tr><th class="text-center">อันดับ</th><th>ชื่อสินค้า</th><th class="text-center">ขายได้ (ชิ้น)</th><th class="text-right">ยอดรวม (บาท)</th></tr>
                    </thead>
                    <tbody>
                        <?php 
                        $rank = 1;
                        if(mysqli_num_rows($res_bestseller) > 0): 
                            while($row_bs = mysqli_fetch_assoc($res_bestseller)): ?>
                            <tr>
                                <td class="text-center"><?php if($rank==1) echo'🥇'; elseif($rank==2) echo'🥈'; elseif($rank==3) echo'🥉'; else echo "<b>#$rank</b>"; ?></td>
                                <td><?= $row_bs['product_name'] ?></td>
                                <td class="text-center" style="color:var(--text-dark); font-weight:600;"><?= number_format($row_bs['total_sold']) ?></td>
                                <td class="text-right" style="color:var(--primary-color); font-weight:500;">฿<?= number_format($row_bs['total_revenue'], 2) ?></td>
                            </tr>
                        <?php $rank++; endwhile; else: ?>
                            <tr><td colspan="4" class="text-center" style="padding:40px; color:#999;">ยังไม่มีข้อมูลสินค้าขายดี</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="tab-stock" class="tab-content">
            <div class="summary-grid">
                <div class="summary-card" style="border-bottom-color: var(--primary-color);">
                    <div class="summary-title">สินค้าทั้งหมด</div>
                    <div class="summary-value" style="color:var(--primary-color);"><?= number_format($stock_sum['total_products']) ?> <span style="font-size:14px; color:#666;">รายการ</span></div>
                </div>
                <div class="summary-card" style="border-bottom-color: #8e44ad;">
                    <div class="summary-title">หมวดหมู่สินค้า</div>
                    <div class="summary-value" style="color:#8e44ad;"><?= number_format($cat_count) ?> <span style="font-size:14px; color:#666;">หมวด</span></div>
                </div>
                <div class="summary-card" style="border-bottom-color: #1976d2;">
                    <div class="summary-title">มูลค่าทุนในคลัง (ประมาณ)</div>
                    <div class="summary-value" style="color:#1976d2;">฿<?= number_format($stock_sum['total_stock_value'], 2) ?></div>
                </div>
                <div class="summary-card" style="border-bottom-color: #e57373;">
                    <div class="summary-title">สินค้าที่ต้องสั่งเพิ่ม (ต่ำกว่าเกณฑ์)</div>
                    <div class="summary-value" style="color:#e57373;"><?= number_format($stock_sum['low_stock_count']) ?> <span style="font-size:14px; color:#666;">รายการ</span></div>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; padding:0 10px;">
                <h3 style="margin:0; font-size:18px; color:var(--text-dark);">รายการสินค้าคงคลัง</h3>
                <select id="stockCategoryFilter" class="cat-select" onchange="filterStockByCategory()">
                    <option value="all">📁 ดูทุกหมวดหมู่</option>
                    <?php while($c = mysqli_fetch_assoc($res_cats)): ?>
                        <option value="<?= $c['category_name'] ?>"><?= $c['category_name'] ?></option>
                    <?php endwhile; ?>
                    <option value="ไม่มีหมวดหมู่">ไม่มีหมวดหมู่</option>
                </select>
            </div>

            <div class="report-table-container">
                <table id="stockTable">
                    <thead>
                        <tr>
                            <th>ชื่อสินค้า</th>
                            <th>หมวดหมู่</th>
                            <th class="text-right">ทุน/ชิ้น</th>
                            <th class="text-right">ราคาขาย</th>
                            <th class="text-center">สต็อกคงเหลือ</th>
                            <th class="text-center">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($res_stock_list) > 0): ?>
                            <?php while($s = mysqli_fetch_assoc($res_stock_list)): 
                                if ($s['current_stock'] <= 0) {
                                    $st_badge = '<span class="badge bg-red">หมดเกลี้ยง!</span>';
                                } elseif ($s['current_stock'] <= $s['min_stock']) {
                                    $st_badge = '<span class="badge bg-warning">ใกล้หมด</span>';
                                } else {
                                    $st_badge = '<span class="badge bg-green">ปกติ</span>';
                                }
                                $cat_name = $s['category_name'] ?: 'ไม่มีหมวดหมู่';
                            ?>
                                <tr>
                                    <td><strong><?= $s['name'] ?></strong> <?= $s['barcode'] ? "<br><small style='color:#999;'>($s[barcode])</small>" : '' ?></td>
                                    <td><?= $cat_name ?></td>
                                    <td class="text-right">฿<?= number_format($s['cost_price'], 2) ?></td>
                                    <td class="text-right" style="font-weight:600;">฿<?= number_format($s['sell_price'], 2) ?></td>
                                    <td class="text-center" style="font-size:16px; font-weight:700; color:<?= $s['current_stock']<=$s['min_stock'] ? '#d32f2f' : '#2d3436' ?>;">
                                        <?= number_format($s['current_stock']) ?>
                                    </td>
                                    <td class="text-center"><?= $st_badge ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center">ไม่มีข้อมูลสต็อก</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <div class="modal-overlay" id="billModal">
        <div class="modal-content">
            <button class="btn-close-modal" onclick="closeBillModal()">✕</button>
            <div class="receipt-header">
                <h2 style="margin:0; color:var(--primary-color);">ใบเสร็จรับเงิน</h2>
                <p id="m_bill_no" style="margin:5px 0 0 0; font-weight:600;"></p>
                <p id="m_bill_date" style="margin:0; color:#666; font-size:13px;"></p>
            </div>
            <table class="receipt-table">
                <thead><tr><th>รายการ</th><th class="text-center">Qty</th><th class="text-right">รวม</th></tr></thead>
                <tbody id="m_bill_items"></tbody>
            </table>
            <div class="receipt-total">
                <div style="display:flex; justify-content:space-between; font-size:14px; margin-bottom:5px;">
                    <span>วิธีชำระเงิน:</span> <span id="m_bill_pay"></span>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:22px; font-weight:700; color:var(--primary-color);">
                    <span>ยอดสุทธิ:</span> <span id="m_bill_total"></span>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openTab(tabId, btn) {
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById('tab-' + tabId).classList.add('active');
            btn.classList.add('active');
        }

        function toggleCustomDate() {
            let form = document.getElementById('customDateForm');
            let pills = document.querySelectorAll('.date-pill');
            pills.forEach(p => p.classList.remove('active'));
            event.target.classList.add('active');
            form.style.display = form.style.display === 'none' || form.style.display === '' ? 'flex' : 'none';
        }

        function filterStockByCategory() {
            let filterValue = document.getElementById("stockCategoryFilter").value;
            let tableRows = document.querySelectorAll("#stockTable tbody tr");

            tableRows.forEach(row => {
                let catCell = row.querySelector("td:nth-child(2)"); 
                if (catCell) {
                    let catName = catCell.innerText.trim();
                    if (filterValue === "all" || catName === filterValue) {
                        row.style.display = ""; 
                    } else {
                        row.style.display = "none"; 
                    }
                }
            });
        }

        function viewBill(orderId) {
            Swal.fire({ title: 'กำลังโหลด...', didOpen: () => { Swal.showLoading(); } });
            fetch(`sales_report.php?action=get_order_details&order_id=${orderId}`)
            .then(res => res.json())
            .then(data => {
                Swal.close();
                if(data.status === 'success') {
                    document.getElementById('m_bill_no').innerText = 'เลขที่บิล: #' + String(data.order.order_id).padStart(5, '0');
                    document.getElementById('m_bill_date').innerText = 'วันที่: ' + data.order.order_date;
                    document.getElementById('m_bill_total').innerText = '฿' + parseFloat(data.order.total_amount).toFixed(2);
                    let payText = data.order.payment_method === 'cash' ? 'เงินสด' : (data.order.payment_method === 'transfer' ? 'โอนเงิน' : (data.order.payment_method === 'welfare' ? 'สวัสดิการ' : 'ค้างชำระ (เซ็น)'));
                    document.getElementById('m_bill_pay').innerText = payText;

                    let tbody = document.getElementById('m_bill_items');
                    tbody.innerHTML = '';
                    data.items.forEach(item => {
                        tbody.innerHTML += `<tr><td>${item.product_name}<br><small style="color:#999;">@฿${parseFloat(item.price).toFixed(2)}</small></td><td class="text-center">${item.qty}</td><td class="text-right">${parseFloat(item.subtotal).toFixed(2)}</td></tr>`;
                    });
                    document.getElementById('billModal').style.display = 'flex';
                }
            });
        }
        function closeBillModal() { document.getElementById('billModal').style.display = 'none'; }

        // ปรับสีกราฟให้เป็นโทนเขียวธรรมชาติ
        const ctx = document.getElementById('salesChart').getContext('2d');
        let gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(46, 125, 50, 0.4)');
        gradient.addColorStop(1, 'rgba(46, 125, 50, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= $json_dates ?>,
                datasets: [{ 
                    label: 'ยอดขาย', 
                    data: <?= $json_sales ?>, 
                    borderColor: '#2e7d32', 
                    backgroundColor: gradient,
                    borderWidth: 3, 
                    fill: true, 
                    tension: 0.3,
                    pointBackgroundColor: '#2e7d32',
                    pointBorderColor: '#fff',
                    pointRadius: 5
                }]
            },
            options: { 
                responsive: true, 
                maintainAspectRatio: false, 
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#c8e6c9' }, ticks: { font: { family: 'Kanit' } } },
                    x: { grid: { display: false }, ticks: { font: { family: 'Kanit' } } }
                }
            }
        });
    </script>
</body>
</html>