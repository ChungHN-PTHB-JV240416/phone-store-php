<?php
require_once 'db_connect.php';

$vnp_HashSecret = "HOGI24WRI7O65RYJKOLMZVLDDEO6VN4C"; // THAY BẰNG CHUỖI BÍ MẬT CỦA BẠN

$inputData = array();
$returnData = array();

foreach ($_GET as $key => $value) {
    if (substr($key, 0, 4) == "vnp_") {
        $inputData[$key] = $value;
    }
}

$vnp_SecureHash = $inputData['vnp_SecureHash'];
unset($inputData['vnp_SecureHash']);
ksort($inputData);
$i = 0;
$hashData = "";
foreach ($inputData as $key => $value) {
    if ($i == 1) {
        $hashData = $hashData . '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashData = $hashData . urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
}

$secureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);
$vnp_TxnRef = $inputData['vnp_TxnRef']; // order_id
$vnp_ResponseCode = $inputData['vnp_ResponseCode'];
$vnp_TransactionStatus = $inputData['vnp_TransactionStatus'];

try {
    if ($secureHash == $vnp_SecureHash) {
        // Lấy thông tin đơn hàng
        $sql = "SELECT * FROM orders WHERE order_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $vnp_TxnRef);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();

        if ($order) {
            if ($order['status'] == 'pending') {
                if ($vnp_ResponseCode == '00' && $vnp_TransactionStatus == '00') {
                    // Thanh toán thành công
                    $conn->begin_transaction();
                    try {
                        // 1. Cập nhật trạng thái đơn hàng
                        $conn->query("UPDATE orders SET status = 'processing' WHERE order_id = $vnp_TxnRef");

                        // 2. Trừ kho
                        $items_sql = "SELECT product_id, quantity FROM order_items WHERE order_id = $vnp_TxnRef";
                        $items_result = $conn->query($items_sql);
                        while ($item = $items_result->fetch_assoc()) {
                            $conn->query("UPDATE products SET stock_quantity = stock_quantity - {$item['quantity']} WHERE product_id = {$item['product_id']}");
                        }

                        $conn->commit();
                        $returnData['RspCode'] = '00';
                        $returnData['Message'] = 'Confirm Success';
                    } catch (Exception $e) {
                        $conn->rollback();
                        $returnData['RspCode'] = '99';
                        $returnData['Message'] = 'Update DB error';
                    }
                } else {
                    // Thanh toán thất bại, hủy đơn hàng
                    $conn->query("UPDATE orders SET status = 'cancelled' WHERE order_id = $vnp_TxnRef");
                    $returnData['RspCode'] = '00';
                    $returnData['Message'] = 'Confirm Success';
                }
            } else {
                $returnData['RspCode'] = '02';
                $returnData['Message'] = 'Order already confirmed';
            }
        } else {
            $returnData['RspCode'] = '01';
            $returnData['Message'] = 'Order not found';
        }
    } else {
        $returnData['RspCode'] = '97';
        $returnData['Message'] = 'Invalid signature';
    }
} catch (Exception $e) {
    $returnData['RspCode'] = '99';
    $returnData['Message'] = 'Unknown error';
}

echo json_encode($returnData);
?>