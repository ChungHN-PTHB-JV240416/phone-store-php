<?php
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$cart = $_SESSION['cart'];
$message = '';

// Lấy thông tin người dùng
$sql_user = "SELECT first_name, last_name, phone_number, address, email FROM users WHERE user_id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user_info = $result_user->fetch_assoc();
$stmt_user->close();

// Tính toán giá trị giỏ hàng
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$discount_amount = 0;
$voucher_code = null;
if (isset($_SESSION['voucher'])) {
    $voucher = $_SESSION['voucher'];
    $voucher_code = $voucher['code'];
    if ($voucher['type'] == 'percentage') {
        $discount_amount = ($subtotal * $voucher['value']) / 100;
    } else {
        $discount_amount = $voucher['value'];
    }
    if ($discount_amount > $subtotal) {
        $discount_amount = $subtotal;
    }
}
$total_amount = $subtotal - $discount_amount;

// Lấy các mã QR từ CSDL
$qr_codes = [];
$sql_qr = "SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('qr_code_url', 'momo_qr_code_url')";
$result_qr = $conn->query($sql_qr);
if ($result_qr) {
    while ($row = $result_qr->fetch_assoc()) {
        $qr_codes[$row['setting_key']] = htmlspecialchars($row['setting_value']);
    }
}

// Xử lý khi người dùng nhấn nút "Hoàn tất đặt hàng"
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'];
    $shipping_address = $_POST['address'];

    // Bắt đầu giao dịch CSDL
    $conn->begin_transaction();
    try {
        // Luôn tạo đơn hàng với trạng thái 'pending' trước
        $status = ($payment_method == 'cod') ? 'processing' : 'pending';
        $sql_order = "INSERT INTO orders (user_id, total_amount, voucher_code, discount_amount, shipping_address, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt_order = $conn->prepare($sql_order);
        $stmt_order->bind_param("idssdss", $user_id, $total_amount, $voucher_code, $discount_amount, $shipping_address, $payment_method, $status);
        $stmt_order->execute();
        $order_id = $stmt_order->insert_id;
        $stmt_order->close();
        
        // LƯU CHI TIẾT ĐƠN HÀNG
        $sql_items = "INSERT INTO order_items (order_id, product_id, quantity, price_at_order) VALUES (?, ?, ?, ?)";
        $stmt_items = $conn->prepare($sql_items);
        foreach ($cart as $product_id => $item) {
            $stmt_items->bind_param("iiid", $order_id, $product_id, $item['quantity'], $item['price']);
            $stmt_items->execute();
        }
        $stmt_items->close();

        // Xử lý các phương thức thanh toán
        if ($payment_method === 'vnpay') {
            $_SESSION['order_id_vnpay'] = $order_id;
            $conn->commit();
            header('Location: vnpay_create_payment.php');
            exit;
        } else { // Xử lý cho COD hoặc các phương thức khác
            // Chỉ trừ kho và cập nhật voucher cho các đơn hàng không cần chờ thanh toán online
            if ($payment_method == 'cod') {
                foreach ($cart as $product_id => $item) {
                    $conn->query("UPDATE products SET stock_quantity = stock_quantity - {$item['quantity']} WHERE product_id = $product_id");
                }
                if ($voucher_code) {
                    $conn->query("UPDATE vouchers SET usage_count = usage_count + 1 WHERE code = '$voucher_code'");
                }
            }
            
            $conn->commit();
            
            // Dọn dẹp session
            unset($_SESSION['cart']);
            unset($_SESSION['voucher']);

            // Gửi email
            require_once 'email_config.php';
            $to_email = $user_info['email'];
            $to_name = ($user_info['first_name'] ?? '') . ' ' . ($user_info['last_name'] ?? '');
            $subject = "Xác nhận đơn hàng #" . $order_id . " từ ChungPhone Store";
            $body = "<h1>Cảm ơn bạn đã đặt hàng!</h1>
                     <p>Chào " . htmlspecialchars($to_name) . ",</p>
                     <p>Chúng tôi đã nhận được đơn hàng của bạn. Dưới đây là thông tin chi tiết:</p>
                     <p><strong>Mã đơn hàng:</strong> #" . $order_id . "</p>
                     <p><strong>Thành tiền:</strong> " . number_format($total_amount, 0, ',', '.') . " VNĐ</p>
                     <p><strong>Địa chỉ giao hàng:</strong> " . htmlspecialchars($shipping_address) . "</p>
                     <p>Chúng tôi sẽ xử lý và giao hàng cho bạn trong thời gian sớm nhất.</p>";
            send_email($to_email, $to_name, $subject, $body);

            $message = "Đơn hàng của bạn đã được đặt thành công! Mã đơn hàng của bạn là: #" . $order_id;
            header('Location: order_history.php?message=' . urlencode($message));
            exit;
        }

    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        $message = "Có lỗi xảy ra: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh toán</title>
    <link rel="stylesheet" href="User.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <h1>Thanh toán</h1>
        
        <?php if (isset($_GET['message'])): ?>
            <div class="message success" style="text-align: center; padding: 15px; border-radius: 8px; font-weight: bold; margin-bottom: 20px;"><?php echo htmlspecialchars(urldecode($_GET['message'])); ?></div>
        <?php endif; ?>
        <?php if (!empty($message)): ?>
            <div class="message error" style="text-align: center; padding: 15px; border-radius: 8px; font-weight: bold; margin-bottom: 20px;"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if (!isset($_GET['message']) && !empty($cart)): ?>
        <div class="checkout-container">
            <div class="shipping-form">
                <form action="checkout.php" method="post" enctype="multipart/form-data">
                    <h3>Thông tin giao hàng</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="full_name">Họ và tên:</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars(($user_info['first_name'] ?? '') . ' ' . ($user_info['last_name'] ?? '')); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="phone_number">Số điện thoại:</label>
                            <input type="text" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($user_info['phone_number'] ?? ''); ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="address">Địa chỉ:</label>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($user_info['address'] ?? ''); ?>" required>
                    </div>

                    <h3>Chọn phương thức thanh toán</h3>
                    <div class="payment-options">
                        <div class="payment-option-item">
                            <input type="radio" id="cash_on_delivery" name="payment_method" value="cod" checked>
                            <label for="cash_on_delivery">Thanh toán khi nhận hàng (COD)</label>
                        </div>
                        <div class="payment-option-item">
                            <input type="radio" id="vnpay_payment" name="payment_method" value="vnpay">
                            <label for="vnpay_payment">Thanh toán qua VNPAY (Thẻ/QR Code)</label>
                        </div>
                    </div>

                    <button type="submit" class="checkout-btn">Hoàn tất đặt hàng</button>
                </form>
            </div>

            <div class="order-summary-checkout">
                <h3>Tóm tắt đơn hàng</h3>
                <?php foreach ($cart as $item): ?>
                <div class="summary-item">
                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" class="summary-item-image">
                    <div class="summary-item-info">
                        <span><?php echo htmlspecialchars($item['name']); ?></span>
                        <span>Số lượng: <?php echo $item['quantity']; ?></span>
                    </div>
                    <span class="summary-item-price"><?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?> VNĐ</span>
                </div>
                <?php endforeach; ?>
                
                <div class="total-section">
                    <div class="total-row">
                        <span>Tạm tính:</span>
                        <span><?php echo number_format($subtotal, 0, ',', '.'); ?> VNĐ</span>
                    </div>
                    <?php if ($discount_amount > 0): ?>
                    <div class="total-row discount">
                        <span>Giảm giá (<?php echo htmlspecialchars($voucher_code); ?>):</span>
                        <span>- <?php echo number_format($discount_amount, 0, ',', '.'); ?> VNĐ</span>
                    </div>
                    <?php endif; ?>
                    <div class="total-row final-total">
                        <span>Thành tiền:</span>
                        <span><?php echo number_format($total_amount, 0, ',', '.'); ?> VNĐ</span>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html>