<?php
session_start();
include '../config.php';

// --- 1. จัดการเพิ่มสินค้าใหม่ ---
if (isset($_POST['add_product'])) {
    $barcode = mysqli_real_escape_string($conn, $_POST['barcode']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $category_id = mysqli_real_escape_string($conn, $_POST['category_id']);
    $cost_price = mysqli_real_escape_string($conn, $_POST['cost_price']);
    $sell_price = mysqli_real_escape_string($conn, $_POST['sell_price']);
    $current_stock = mysqli_real_escape_string($conn, $_POST['current_stock']);
    $min_stock = mysqli_real_escape_string($conn, $_POST['min_stock']);

    $sql = "INSERT INTO tb_products (barcode, name, category_id, cost_price, sell_price, current_stock, min_stock) 
            VALUES ('$barcode', '$name', '$category_id', '$cost_price', '$sell_price', '$current_stock', '$min_stock')";
    
    if (mysqli_query($conn, $sql)) {
        $_SESSION['msg'] = 'success_add';
    } else {
        $_SESSION['msg'] = 'error';
    }
    header('Location: manage_products.php');
    exit();
}

// --- 2. จัดการบันทึกการแก้ไขสินค้า (Update) ---
if (isset($_POST['update_product'])) {
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
    $barcode = mysqli_real_escape_string($conn, $_POST['barcode']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $category_id = mysqli_real_escape_string($conn, $_POST['category_id']);
    $cost_price = mysqli_real_escape_string($conn, $_POST['cost_price']);
    $sell_price = mysqli_real_escape_string($conn, $_POST['sell_price']);
    $current_stock = mysqli_real_escape_string($conn, $_POST['current_stock']);
    $min_stock = mysqli_real_escape_string($conn, $_POST['min_stock']);

    $sql = "UPDATE tb_products SET 
                barcode='$barcode', 
                name='$name', 
                category_id='$category_id', 
                cost_price='$cost_price', 
                sell_price='$sell_price', 
                current_stock='$current_stock', 
                min_stock='$min_stock' 
            WHERE product_id='$product_id'";
    
    if (mysqli_query($conn, $sql)) {
        $_SESSION['msg'] = 'success_edit';
    } else {
        $_SESSION['msg'] = 'error';
    }
    header('Location: manage_products.php');
    exit();
}

// --- 3. จัดการ "เติมสต็อก" (รับสินค้าเข้า) ---
if (isset($_POST['add_stock_btn'])) {
    $product_id = mysqli_real_escape_string($conn, $_POST['stock_product_id']);
    $add_qty = (int)$_POST['add_qty']; // จำนวนที่รับเข้า

    // เอาจำนวนใหม่ไปบวกกับ current_stock เดิม
    $sql = "UPDATE tb_products SET current_stock = current_stock + $add_qty WHERE product_id = '$product_id'";
    
    if (mysqli_query($conn, $sql)) {
        $_SESSION['msg'] = 'success_restock';
    } else {
        $_SESSION['msg'] = 'error';
    }
    header('Location: manage_products.php');
    exit();
}

// --- 4. จัดการลบสินค้า ---
if (isset($_GET['delete'])) {
    $del_id = mysqli_real_escape_string($conn, $_GET['delete']);
    mysqli_query($conn, "DELETE FROM tb_products WHERE product_id = '$del_id'");
    $_SESSION['msg'] = 'success_delete';
    header('Location: manage_products.php');
    exit();
}

// --- 5. ดึงข้อมูลมาแสดงในโหมด "แก้ไข" ---
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = mysqli_real_escape_string($conn, $_GET['edit']);
    $res_edit = mysqli_query($conn, "SELECT * FROM tb_products WHERE product_id = '$edit_id'");
    $edit_data = mysqli_fetch_assoc($res_edit);
}

// --- ดึงข้อมูลหมวดหมู่มาใส่ Dropdown ---
$sql_cat = "SELECT * FROM tb_categories";
$query_cat = mysqli_query($conn, $sql_cat);

// --- ดึงข้อมูลสินค้าทั้งหมดมาแสดงในตาราง ---
$sql_prod = "SELECT p.*, c.category_name 
             FROM tb_products p 
             LEFT JOIN tb_categories c ON p.category_id = c.category_id 
             ORDER BY p.product_id DESC";
$query_prod = mysqli_query($conn, $sql_prod);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการสต็อกสินค้า - ระบบร้านค้าชุมชน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            /* 🌿 โทนสีใหม่: เขียวธรรมชาติ */
            --bg-color: #fffdf7;
            --primary-color: #2e7d32;
            --primary-light: #e8f5e9;
            --success-color: #4caf50;
            --warning-color: #ffb74d;
            --danger-color: #e57373;
            --text-dark: #2d3436;
            --text-gray: #636e72;
            --border-color: #c8e6c9;
        }

        body { font-family: 'Kanit', sans-serif; background-color: var(--bg-color); margin: 0; padding: 0; color: var(--text-dark); }
        .main-content { margin-top: 70px; padding: 30px; box-sizing: border-box; width: 100%; max-width: 1200px; margin-left: auto; margin-right: auto;}
        
        .page-header { margin-bottom: 25px; }
        .page-title { font-size: 26px; font-weight: 600; color: var(--primary-color); margin: 0; display: flex; align-items: center; gap: 10px; }

        .form-card { background: white; padding: 25px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); border: 2px solid var(--border-color); margin-bottom: 30px; }
        .form-card.edit-mode { border-color: #388e3c; background: #f1f8e9; } /* โหมดแก้ไขเป็นสีเขียวอ่อนๆ */
        
        .section-title { font-size: 15px; font-weight: 600; color: var(--text-gray); margin-bottom: 10px; padding-bottom: 5px; border-bottom: 1px dashed #ccc; }
        
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group label { font-size: 13px; font-weight: 500; color: var(--text-gray); }
        .form-control { padding: 10px 12px; border: 1.5px solid #dfe6e9; border-radius: 10px; font-family: 'Kanit'; font-size: 14px; outline: none; transition: 0.3s; }
        .form-control:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.2); }
        .form-control.readonly { background-color: #f1f2f6; border-color: #dfe6e9; color: var(--text-dark); font-weight: 600; }

        .btn-submit { background: var(--primary-color); color: white; border: none; padding: 12px; border-radius: 10px; font-family: 'Kanit'; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.3s; width: 100%; margin-top: auto; }
        .btn-submit:hover { background: #1b5e20; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(46, 125, 50, 0.3); }
        
        .btn-update { background: #388e3c; color: white; border: none; padding: 12px; border-radius: 10px; font-family: 'Kanit'; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.3s; width: 100%; margin-top: auto; }
        .btn-update:hover { background: #2e7d32; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(46, 125, 50, 0.3); }

        .btn-cancel { background: white; color: var(--text-gray); border: 2px solid #dfe6e9; padding: 10px 15px; border-radius: 10px; text-decoration: none; text-align: center; font-size: 15px; font-weight: 500; transition: 0.2s; display: block; margin-top: auto;}
        .btn-cancel:hover { background: #f1f2f6; }

        .search-bar { display: flex; gap: 10px; margin-bottom: 15px; }
        .search-input { flex-grow: 1; padding: 10px 20px; border-radius: 30px; border: 1.5px solid #dfe6e9; font-family: 'Kanit'; font-size: 14px; outline: none; }
        .search-input:focus { border-color: var(--primary-color); }

        .table-card { background: white; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid var(--border-color); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th { background: var(--primary-light); color: var(--primary-color); padding: 15px; text-align: left; font-weight: 500; font-size: 15px; border-bottom: 2px solid var(--border-color); }
        td { padding: 15px; border-bottom: 1px solid #f9f9f9; font-size: 14px; vertical-align: middle; }
        tr:hover td { background: #f9fdf9; }

        .text-center { text-align: center; } .text-right { text-align: right; }
        .profit-positive { color: var(--success-color); font-weight: 600; }
        .profit-negative { color: var(--danger-color); font-weight: 600; }
        
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-normal { background: #f1f2f6; color: var(--text-gray); }
        .badge-warning { background: var(--warning-color); color: white; box-shadow: 0 2px 5px rgba(255, 183, 77, 0.3); }
        .badge-danger { background: var(--danger-color); color: white; box-shadow: 0 2px 5px rgba(229, 115, 115, 0.3); }

        .action-links a, .action-links button { text-decoration: none; font-size: 13px; font-weight: 500; padding: 5px 10px; border-radius: 6px; transition: 0.2s; border: none; cursor: pointer; font-family: 'Kanit'; }
        .btn-add-stock { background: var(--success-color); color: white; margin-right: 5px; } 
        .btn-add-stock:hover { background: #388e3c; box-shadow: 0 2px 8px rgba(76,175,80,0.4); }
        
        /* ปุ่มแก้ไขใช้สีฟ้าเพื่อแยกความแตกต่างจากการเพิ่มสต็อก */
        .btn-edit { color: #1976d2; background: #e3f2fd; margin-right: 5px; }
        .btn-edit:hover { background: #1976d2; color: white; }
        
        .btn-delete { color: #d32f2f; background: #ffebee; }
        .btn-delete:hover { background: #d32f2f; color: white; }
        .cat-name { font-size: 12px; color: #b2bec3; display: block; margin-top: 3px; }
    </style>
</head>
<body>

    <?php include '../includes/navbar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <h2 class="page-title">🌿 จัดการสต็อกสินค้า</h2>
        </div>

        <div class="form-card <?= $edit_data ? 'edit-mode' : '' ?>">
            <form method="POST" id="productForm">
                <?php if($edit_data): ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                        <h3 style="margin:0; color:var(--primary-color);">✏️ โหมดแก้ไขข้อมูลสินค้า (<?= $edit_data['name'] ?>)</h3>
                    </div>
                    <input type="hidden" name="product_id" value="<?= $edit_data['product_id'] ?>">
                <?php endif; ?>

                <div class="section-title">1. ข้อมูลสินค้าทั่วไป</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>บาร์โค้ด</label>
                        <input type="text" name="barcode" class="form-control focusable-item" value="<?= $edit_data ? $edit_data['barcode'] : '' ?>" placeholder="ยิงบาร์โค้ดที่นี่" autofocus>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>ชื่อสินค้า *</label>
                        <input type="text" name="name" class="form-control focusable-item" value="<?= $edit_data ? $edit_data['name'] : '' ?>" placeholder="เช่น น้ำหอมปรับอากาศ" required>
                    </div>
                    <div class="form-group">
                        <label>หมวดหมู่ *</label>
                        <select name="category_id" class="form-control focusable-item" required>
                            <option value="">-- เลือกหมวดหมู่ --</option>
                            <?php 
                            mysqli_data_seek($query_cat, 0);
                            while ($cat = mysqli_fetch_assoc($query_cat)): 
                                $selected = ($edit_data && $edit_data['category_id'] == $cat['category_id']) ? 'selected' : '';
                            ?>
                                <option value="<?= $cat['category_id'] ?>" <?= $selected ?>><?= $cat['category_name'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div class="section-title">2. ข้อมูลต้นทุน และ สต็อก</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>ต้นทุนรวม (บาท/แพ็ค)</label>
                        <input type="number" step="0.01" id="pack_price" class="form-control focusable-item" placeholder="เช่น 45" onkeyup="calcCost()">
                    </div>
                    <div class="form-group">
                        <label>จำนวนชิ้นในแพ็ค</label>
                        <input type="number" id="pack_qty" class="form-control focusable-item" placeholder="เช่น 12" onkeyup="calcCost()">
                    </div>
                    <div class="form-group">
                        <label>ต้นทุนต่อชิ้น (ระบบคำนวณให้)</label>
                        <input type="number" step="0.01" name="cost_price" id="cost_price" class="form-control readonly" value="<?= $edit_data ? $edit_data['cost_price'] : '' ?>" readonly placeholder="0.00" required>
                    </div>
                    <div class="form-group">
                        <label>ราคาขายต่อชิ้น *</label>
                        <input type="number" step="0.01" name="sell_price" class="form-control focusable-item" value="<?= $edit_data ? $edit_data['sell_price'] : '' ?>" placeholder="เช่น 5.00" required>
                    </div>
                </div>

                <div class="form-grid" style="grid-template-columns: 1fr 1fr 1fr 1fr;">
                    <div class="form-group">
                        <label>จำนวนสต็อกปัจจุบัน *</label>
                        <input type="number" name="current_stock" class="form-control <?= $edit_data ? 'readonly' : 'focusable-item' ?>" value="<?= $edit_data ? $edit_data['current_stock'] : '' ?>" placeholder="จำนวนชิ้น" required <?= $edit_data ? 'readonly title="กรุณากดปุ่ม ➕ เติมสต็อก ด้านล่างเพื่อเพิ่มของ"' : '' ?>>
                    </div>
                    <div class="form-group">
                        <label>แจ้งเตือนเมื่อเหลือน้อยกว่า</label>
                        <input type="number" name="min_stock" class="form-control focusable-item" value="<?= $edit_data ? $edit_data['min_stock'] : '5' ?>">
                    </div>
                    
                    <?php if($edit_data): ?>
                        <div class="form-group">
                            <button type="submit" name="update_product" class="btn-update focusable-item">💾 บันทึกการแก้ไข</button>
                        </div>
                        <div class="form-group">
                            <a href="manage_products.php" class="btn-cancel focusable-item">ยกเลิก</a>
                        </div>
                    <?php else: ?>
                        <div class="form-group" style="grid-column: span 2; justify-content: flex-end;">
                            <button type="submit" name="add_product" class="btn-submit focusable-item">+ เพิ่มสินค้าใหม่ลงสต็อก</button>
                        </div>
                    <?php endif; ?>
                </div>

            </form>
        </div>

        <div class="search-bar">
            <input type="text" id="tableSearch" class="search-input" placeholder="🔍 ค้นหาสินค้า หรือ บาร์โค้ด..." onkeyup="filterTable()">
        </div>

        <div class="table-card">
            <table id="productTable">
                <thead>
                    <tr>
                        <th>สินค้า</th>
                        <th class="text-right">ทุน/ชิ้น</th>
                        <th class="text-right">ราคาขาย</th>
                        <th class="text-center">กำไรต่อชิ้น</th>
                        <th class="text-center">สถานะสต็อก</th>
                        <th class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($query_prod) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($query_prod)): 
                            $profit = $row['sell_price'] - $row['cost_price'];
                            $profit_class = ($profit > 0) ? 'profit-positive' : (($profit < 0) ? 'profit-negative' : '');
                            $profit_sign = ($profit > 0) ? '+' : '';
                            
                            $stock = $row['current_stock'];
                            $min = $row['min_stock'];
                            if ($stock <= 0) {
                                $badge_class = 'badge-danger';
                                $stock_text = 'หมดสต็อก!';
                            } elseif ($stock <= $min) {
                                $badge_class = 'badge-warning';
                                $stock_text = "ใกล้หมด (เหลือ $stock)";
                            } else {
                                $badge_class = 'badge-normal';
                                $stock_text = "$stock ชิ้น";
                            }
                        ?>
                            <tr>
                                <td>
                                    <strong><?= $row['name'] ?></strong>
                                    <?php if($row['barcode']): ?><small style="color:var(--primary-color); margin-left:5px;">(<?= $row['barcode'] ?>)</small><?php endif; ?>
                                    <span class="cat-name"><?= $row['category_name'] ?: 'ไม่มีหมวดหมู่' ?></span>
                                </td>
                                <td class="text-right"><?= number_format($row['cost_price'], 2) ?></td>
                                <td class="text-right" style="font-weight:600;"><?= number_format($row['sell_price'], 2) ?></td>
                                <td class="text-center <?= $profit_class ?>">
                                    <?= $profit_sign . number_format($profit, 2) ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $badge_class ?>"><?= $stock_text ?></span>
                                </td>
                                <td class="text-center action-links">
                                    <button type="button" class="btn-add-stock" onclick="promptAddStock(<?= $row['product_id'] ?>, '<?= $row['name'] ?>')">➕ เติมสต็อก</button>
                                    <a href="?edit=<?= $row['product_id'] ?>" class="btn-edit">แก้ไข</a>
                                    <a href="#" class="btn-delete" onclick="confirmDelete(<?= $row['product_id'] ?>, '<?= $row['name'] ?>')">ลบ</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center" style="padding:40px; color:#999;">ยังไม่มีสินค้าในระบบค่ะ</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <form id="formAddStock" method="POST" style="display:none;">
        <input type="hidden" name="stock_product_id" id="stock_product_id">
        <input type="hidden" name="add_qty" id="add_qty">
        <input type="hidden" name="add_stock_btn" value="1">
    </form>

    <script>
        // ==========================================
        // ⌨️ ระบบเลื่อนช่องกรอกข้อมูลด้วยคีย์บอร์ด
        // ==========================================
        document.addEventListener('keydown', function(e) {
            const focusables = Array.from(document.querySelectorAll('.form-card .focusable-item'));
            const currentIndex = focusables.indexOf(document.activeElement);

            if (currentIndex > -1) {
                let isSelect = document.activeElement.tagName === 'SELECT';

                if (e.key === 'Enter' || (!isSelect && e.key === 'ArrowDown')) {
                    e.preventDefault();
                    let nextIndex = currentIndex + 1;

                    if (nextIndex < focusables.length) {
                        focusables[nextIndex].focus();
                        if (focusables[nextIndex].tagName === 'INPUT') {
                            focusables[nextIndex].select();
                        }
                    } else if (e.key === 'Enter') {
                        if (focusables[currentIndex].tagName === 'BUTTON') {
                            focusables[currentIndex].click();
                        }
                    }
                } 
                else if (!isSelect && e.key === 'ArrowUp') {
                    e.preventDefault();
                    let prevIndex = currentIndex - 1;
                    if (prevIndex >= 0) {
                        focusables[prevIndex].focus();
                        if (focusables[prevIndex].tagName === 'INPUT') {
                            focusables[prevIndex].select();
                        }
                    }
                }
            }
        });

        // ------------------------------------------------

        function calcCost() {
            let packPrice = parseFloat(document.getElementById('pack_price').value) || 0;
            let packQty = parseFloat(document.getElementById('pack_qty').value) || 0;
            let costInput = document.getElementById('cost_price');
            
            if(packPrice > 0 && packQty > 0) {
                let costPerItem = packPrice / packQty;
                costInput.value = costPerItem.toFixed(2);
            } else if (packPrice > 0 && packQty === 0) {
                costInput.value = packPrice.toFixed(2);
            } else {
                costInput.value = '';
            }
        }

        function filterTable() {
            let input = document.getElementById("tableSearch").value.toLowerCase();
            let trs = document.getElementById("productTable").getElementsByTagName("tr");

            for (let i = 1; i < trs.length; i++) {
                let tds = trs[i].getElementsByTagName("td");
                let show = false;
                if (tds[0]) {
                    if (tds[0].innerText.toLowerCase().indexOf(input) > -1) {
                        show = true;
                    }
                }
                trs[i].style.display = show ? "" : "none";
            }
        }

        function promptAddStock(id, name) {
            Swal.fire({
                title: '📦 เติมสต็อก',
                html: `คุณกำลังรับ <b>${name}</b> เพิ่มเข้าสต็อก<br><br>กรุณาระบุจำนวนชิ้นที่รับเข้ามา:`,
                input: 'number',
                inputAttributes: { min: 1, step: 1 },
                showCancelButton: true,
                confirmButtonText: 'บันทึกรับของ',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#2e7d32'
            }).then((result) => {
                if (result.isConfirmed && result.value > 0) {
                    document.getElementById('stock_product_id').value = id;
                    document.getElementById('add_qty').value = result.value;
                    document.getElementById('formAddStock').submit();
                } else if (result.isConfirmed && result.value <= 0) {
                    Swal.fire('ผิดพลาด', 'กรุณาระบุจำนวนที่มากกว่า 0', 'error');
                }
            });
        }

        function confirmDelete(id, name) {
            Swal.fire({
                title: 'ยืนยันการลบ?',
                html: `คุณต้องการลบ <b>${name}</b> ออกจากระบบอย่างถาวรใช่หรือไม่?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e57373',
                cancelButtonColor: '#b2bec3',
                confirmButtonText: 'ใช่, ลบทิ้งเลย',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?delete=' + id;
                }
            })
        }

        <?php if(isset($_SESSION['msg'])): ?>
            let msg = '<?= $_SESSION['msg'] ?>';
            if(msg === 'success_add') {
                Swal.fire({ icon: 'success', title: 'สำเร็จ!', text: 'เพิ่มสินค้าใหม่ลงสต็อกเรียบร้อย', showConfirmButton: false, timer: 1500 });
            } else if(msg === 'success_edit') {
                Swal.fire({ icon: 'success', title: 'อัปเดตแล้ว!', text: 'บันทึกการแก้ไขสินค้าเรียบร้อย', showConfirmButton: false, timer: 1500 });
            } else if(msg === 'success_restock') {
                Swal.fire({ icon: 'success', title: 'เติมสต็อกสำเร็จ!', text: 'อัปเดตจำนวนสินค้าบวกเพิ่มเรียบร้อยแล้ว', showConfirmButton: false, timer: 1500 });
            } else if(msg === 'success_delete') {
                Swal.fire({ icon: 'success', title: 'ลบสำเร็จ!', text: 'นำสินค้าออกจากระบบแล้ว', showConfirmButton: false, timer: 1500 });
            } else if(msg === 'error') {
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด!', text: 'ไม่สามารถบันทึกข้อมูลได้', confirmButtonColor: '#2e7d32' });
            }
            <?php unset($_SESSION['msg']); ?>
        <?php endif; ?>
    </script>
</body>
</html>