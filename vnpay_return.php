<?php
require_once 'db_connect.php';

$message = '';
$is_success = false;
$order_id = $_GET['vnp_TxnRef'] ?? 'N/A';

if (isset($_GET['vnp_ResponseCode']) && $_GET['vnp_ResponseCode'] == '00') {
    $is_success = true;
    $message = "Thanh toán thành công cho đơn hàng #" . htmlspecialchars($order_id) . "! Cảm ơn bạn đã mua sắm.";
} else {
    $is_success = false;
    $message = "Lỗi: Thanh toán không thành công hoặc đã bị hủy cho đơn hàng #" . htmlspecialchars($order_id) . ".";
}

unset($_SESSION['order_id_vnpay']);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kết quả thanh toán</title>
    <link rel="stylesheet" href="User.css">
    <style>
        .result-container { max-width: 600px; margin: 50px auto; padding: 40px; background-color: #fff; border-radius: 12px; text-align: center; box-shadow: var(--box-shadow); }
        .result-icon { font-size: 4em; }
        .result-container.success .result-icon { color: #28a745; }
        .result-container.error .result-icon { color: #dc3545; }
        .result-message { font-size: 1.2em; margin: 20px 0; }
        .back-to-history-btn { display: inline-block; padding: 12px 25px; background-color: var(--primary-color); color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600; }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    <div class="container">
        <div class="result-container <?php echo $is_success ? 'success' : 'error'; ?>">
            <div class="result-icon"><?php echo $is_success ? '✓' : '✗'; ?></div>
            <h1><?php echo $is_success ? 'Thanh toán thành công' : 'Thanh toán thất bại'; ?></h1>
            <p class="result-message"><?php echo $message; ?></p>
            <a href="order_history.php" class="back-to-history-btn">Xem lịch sử đơn hàng</a>
        </div>
    </div>
    <?php include 'footer.php'; ?>
</body>
</html>