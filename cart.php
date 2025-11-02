<?php
require_once 'db_connect.php';

// Kiểm tra xem người dùng đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$message_type = 'error'; // Mặc định là lỗi

// --- LOGIC XỬ LÝ CÁC HÀNH ĐỘNG TRONG GIỎ HÀNG ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. CẬP NHẬT SỐ LƯỢNG
    if (isset($_POST['update_quantity'])) {
        $product_id = intval($_POST['product_id']);
        $quantity = intval($_POST['quantity']);
        if (isset($_SESSION['cart'][$product_id])) {
            if ($quantity > 0) {
                $_SESSION['cart'][$product_id]['quantity'] = $quantity;
            } else {
                unset($_SESSION['cart'][$product_id]);
            }
        }
    }
    
    // 2. XÓA SẢN PHẨM
    if (isset($_POST['remove_item'])) {
        $product_id = intval($_POST['product_id']);
        unset($_SESSION['cart'][$product_id]);
    }

    // 3. ÁP DỤNG MÃ GIẢM GIÁ (VOUCHER)
    if (isset($_POST['apply_voucher'])) {
        $voucher_code = trim($_POST['voucher_code']);
        if (empty($voucher_code)) {
            $message = "Vui lòng nhập mã giảm giá.";
        } else {
            $sql = "SELECT * FROM vouchers WHERE code = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $voucher_code);
            $stmt->execute();
            $voucher = $stmt->get_result()->fetch_assoc();

            // Lấy trạng thái VIP của người dùng từ session
            $user_is_vip = isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'vip';

            if (!$voucher) {
                $message = "Mã giảm giá không tồn tại.";
            } elseif (!$voucher['is_active']) {
                $message = "Mã giảm giá này đã bị khóa.";
            } elseif ($voucher['usage_count'] >= $voucher['usage_limit']) {
                $message = "Mã giảm giá này đã hết lượt sử dụng.";
            } elseif ($voucher['expiry_date'] && $voucher['expiry_date'] < date('Y-m-d')) {
                $message = "Mã giảm giá đã hết hạn.";
            } elseif ($voucher['vip_only'] == 1 && !$user_is_vip) {
                // KIỂM TRA QUYỀN VIP
                $message = "Mã giảm giá này chỉ dành cho thành viên VIP.";
            } else {
                // Lưu thông tin voucher vào session
                $_SESSION['voucher'] = [
                    'code' => $voucher['code'],
                    'type' => $voucher['discount_type'],
                    'value' => $voucher['discount_value']
                ];
                $message = "Áp dụng mã giảm giá thành công!";
                $message_type = 'success';
            }
        }
    }

    // 4. XÓA MÃ GIẢM GIÁ
    if (isset($_POST['remove_voucher'])) {
        unset($_SESSION['voucher']);
        $message = "Đã xóa mã giảm giá.";
        $message_type = 'success';
    }

    // Tải lại trang để cập nhật giao diện
    header('Location: cart.php?message=' . urlencode($message) . '&type=' . $message_type);
    exit;
}

// --- TÍNH TOÁN GIÁ TRỊ GIỎ HÀNG ---
$cart = $_SESSION['cart'] ?? [];
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$discount = 0;
if (isset($_SESSION['voucher'])) {
    $voucher = $_SESSION['voucher'];
    if ($voucher['type'] == 'percentage') {
        $discount = ($subtotal * $voucher['value']) / 100;
    } else { // fixed_amount
        $discount = $voucher['value'];
    }
    // Đảm bảo số tiền giảm không lớn hơn tổng tiền
    if ($discount > $subtotal) {
        $discount = $subtotal;
    }
}

$total_amount = $subtotal - $discount;

// Lấy thông báo từ URL
if (isset($_GET['message'])) {
    $message = urldecode($_GET['message']);
    $message_type = $_GET['type'] ?? 'error';
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giỏ hàng của tôi</title>
    <link rel="stylesheet" href="User.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <h1>Giỏ hàng của bạn</h1>
        <div class="cart-container">
            <?php if (!empty($message)): ?>
                <div class="message-box <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($cart)): ?>
                <table>
                    <thead>
                        <tr>
                            <th colspan="2">Sản phẩm</th>
                            <th>Giá</th>
                            <th>Số lượng</th>
                            <th>Thành tiền</th>
                            <th>Xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart as $product_id => $item): ?>
                        <tr>
                            <td><img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="cart-item-image"></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo number_format($item['price'], 0, ',', '.'); ?> VNĐ</td>
                            <td>
                                <form action="cart.php" method="post" style="display:inline-block;">
                                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                    <input type="number" name="quantity" value="<?php echo htmlspecialchars($item['quantity']); ?>" min="1" onchange="this.form.submit()">
                                    <input type="hidden" name="update_quantity" value="1">
                                </form>
                            </td>
                            <td><?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?> VNĐ</td>
                            <td>
                                <form action="cart.php" method="post" style="display:inline-block;">
                                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                    <button type="submit" name="remove_item" class="remove-item-btn" title="Xóa sản phẩm">×</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="cart-summary">
                    <div class="voucher-section">
                        <form action="cart.php" method="POST">
                            <label for="voucher_code">Mã giảm giá</label>
                            <input type="text" id="voucher_code" name="voucher_code" placeholder="Nhập mã giảm giá...">
                            <button type="submit" name="apply_voucher">Áp dụng</button>
                        </form>
                    </div>
                    <div class="total-section">
                        <div class="total-row">
                            <span>Tạm tính:</span>
                            <span><?php echo number_format($subtotal, 0, ',', '.'); ?> VNĐ</span>
                        </div>
                        <?php if (isset($_SESSION['voucher'])): ?>
                        <div class="total-row discount">
                            <span>Giảm giá (<?php echo htmlspecialchars($_SESSION['voucher']['code']); ?>):</span>
                            <span>- <?php echo number_format($discount, 0, ',', '.'); ?> VNĐ</span>
                            <form action="cart.php" method="POST" style="display:inline;">
                                <button type="submit" name="remove_voucher" class="remove-voucher-btn">Xóa</button>
                            </form>
                        </div>
                        <?php endif; ?>
                        <div class="total-row final-total">
                            <span>Thành tiền:</span>
                            <span><?php echo number_format($total_amount, 0, ',', '.'); ?> VNĐ</span>
                        </div>
                    </div>
                </div>

                <div class="cart-actions">
                    <a href="HomeUser.php" class="continue-shopping-btn">Tiếp tục mua sắm</a>
                    <a href="checkout.php" class="checkout-btn">Tiến hành thanh toán</a>
                </div>
            <?php else: ?>
                <p class="no-items">Giỏ hàng của bạn đang trống.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php include 'footer.php'; ?>
</body>
</html>