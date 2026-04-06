<?php
session_start();
include 'config.php';

header('Content-Type: application/json');

// รับค่า JSON ที่ส่งมาจากหน้า POS
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['cart'])) {
    echo json_encode(['status' => 'error', 'msg' => 'ไม่มีข้อมูลสินค้าในตะกร้า']);
    exit;
}

$total = $data['total'];
$payment_method = $data['payment_method'];
$receive_amount = $data['receive_amount'];
$is_general = $data['is_general'];
$house_no = $data['house_no'];
$village_no = $data['village_no'];

// สมมติว่าดึงไอดีพนักงานจาก Session (เปลี่ยน '1' เป็นไอดีพนักงานจริงๆ ของระบบคุณได้เลยค่ะ)
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1; 

// เริ่มการทำงานฐานข้อมูลแบบ Transaction (ถ้าพังกลางทาง จะยกเลิกทั้งหมด ป้องกันข้อมูลมั่ว)
mysqli_begin_transaction($conn);

try {
    // 1. บันทึกลงตารางบิล (tb_orders)
    $h_val = $is_general ? "NULL" : "'$house_no'";
    $v_val = $is_general ? "NULL" : "'$village_no'";

    $sql_order = "INSERT INTO tb_orders (order_date, total_amount, payment_method, receive_amount, user_id, house_no, village_no) 
                  VALUES (NOW(), '$total', '$payment_method', '$receive_amount', '$user_id', $h_val, $v_val)";
    
    if (!mysqli_query($conn, $sql_order)) throw new Exception("บันทึกบิลไม่สำเร็จ: " . mysqli_error($conn));
    
    $order_id = mysqli_insert_id($conn); // ได้เลขที่บิลล่าสุดมา

    // 2. บันทึกรายละเอียดสินค้า (tb_order_details) และ ตัดสต็อก (tb_products)
    foreach ($data['cart'] as $item) {
        $p_id = $item['id'];
        $p_name = mysqli_real_escape_string($conn, $item['name']);
        $p_price = $item['price'];
        $p_qty = $item['qty'];
        $subtotal = $p_price * $p_qty;

        // ถ้าเป็นสินค้าปกติ (ไม่ใช่คีย์มือ) ให้ไปหักสต็อก
        if (is_numeric($p_id)) {
            $sql_stock = "UPDATE tb_products SET current_stock = current_stock - $p_qty WHERE product_id = '$p_id'";
            if (!mysqli_query($conn, $sql_stock)) throw new Exception("หักสต็อกไม่สำเร็จ: " . mysqli_error($conn));
        }

        $sql_detail = "INSERT INTO tb_order_details (order_id, product_id, product_name, price, qty, subtotal) 
                       VALUES ('$order_id', '$p_id', '$p_name', '$p_price', '$p_qty', '$subtotal')";
        if (!mysqli_query($conn, $sql_detail)) throw new Exception("บันทึกรายการสินค้าไม่สำเร็จ: " . mysqli_error($conn));
    }

    // 3. อัปเดตข้อมูลสมาชิก (ถ้าไม่ใช่บุคคลทั่วไป)
    if (!$is_general && $house_no != '-' && $village_no != '-') {
        if ($payment_method == 'credit') {
            // ถ้าเซ็น: ให้บวกทั้งหนี้ และบวกยอดสะสม
            $sql_member = "UPDATE tb_houses SET debt_amount = debt_amount + $total, total_purchase = total_purchase + $total WHERE house_no = '$house_no' AND village_no = '$village_no'";
        } else {
            // ถ้าจ่ายปกติ: แค่บวกยอดสะสมปันผล
            $sql_member = "UPDATE tb_houses SET total_purchase = total_purchase + $total WHERE house_no = '$house_no' AND village_no = '$village_no'";
        }
        if (!mysqli_query($conn, $sql_member)) throw new Exception("อัปเดตยอดสมาชิกไม่สำเร็จ: " . mysqli_error($conn));
    }

    // ทำสำเร็จทั้งหมด! กดยืนยันการเปลี่ยนแปลง
    mysqli_commit($conn);
    echo json_encode(['status' => 'success', 'order_id' => $order_id]);

} catch (Exception $e) {
    // ถ้าพังตรงไหน ให้ย้อนกลับข้อมูลทั้งหมด
    mysqli_rollback($conn);
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
}
?>