<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Ho_Chi_Minh');

require_once 'db_connect.php';

if (!isset($_SESSION['order_id_vnpay'])) {
    header('Location: HomeUser.php');
    exit;
}

$order_id = $_SESSION['order_id_vnpay'];
$sql = "SELECT total_amount FROM orders WHERE order_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) { die("Lỗi: Không tìm thấy đơn hàng."); }

// === THAY THÔNG TIN CỦA BẠN VÀO ĐÂY ===
$vnp_TmnCode = "0HD8QFIE"; // Mã website của bạn
$vnp_HashSecret = "HOGI24WRI7O65RYJKOLMZVLDDEO6VN4C"; // Chuỗi bí mật
// =====================================

$vnp_Url = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html";
$vnp_Returnurl = "http://localhost:8888/duan_moi/vnpay_return.php";
$vnp_apiUrl = "http://sandbox.vnpayment.vn/merchant_webapi/merchant.html";

$vnp_TxnRef = $order_id; 
$vnp_OrderInfo = "Thanh toan don hang #" . $order_id;
$vnp_OrderType = 'billpayment';
$vnp_Amount = $order['total_amount'] * 100;
$vnp_Locale = 'vn';
$vnp_IpAddr = $_SERVER['REMOTE_ADDR'];
$expire = date('YmdHis',strtotime('+15 minutes',strtotime(date("YmdHis"))));

$inputData = array(
    "vnp_Version" => "2.1.0",
    "vnp_TmnCode" => $vnp_TmnCode,
    "vnp_Amount" => $vnp_Amount,
    "vnp_Command" => "pay",
    "vnp_CreateDate" => date('YmdHis'),
    "vnp_CurrCode" => "VND",
    "vnp_IpAddr" => $vnp_IpAddr,
    "vnp_Locale" => $vnp_Locale,
    "vnp_OrderInfo" => $vnp_OrderInfo,
    "vnp_OrderType" => $vnp_OrderType,
    "vnp_ReturnUrl" => $vnp_Returnurl,
    "vnp_TxnRef" => $vnp_TxnRef,
    "vnp_ExpireDate"=> $expire
);

ksort($inputData);
$query = "";
$i = 0;
$hashdata = "";
foreach ($inputData as $key => $value) {
    if ($i == 1) {
        $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashdata .= urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
    $query .= urlencode($key) . "=" . urlencode($value) . '&';
}

$vnp_Url = $vnp_Url . "?" . $query;
$vnpSecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
$vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;

header('Location: ' . $vnp_Url);
die();
?>