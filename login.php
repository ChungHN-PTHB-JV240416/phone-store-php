<?php
require_once 'db_connect.php';

// CÁC THAM SỐ CHO HỆ THỐNG VIP
define('SPENDING_THRESHOLD', 50000000); // 50 triệu VNĐ
define('VIP_DURATION_DAYS', 30);      // VIP có hiệu lực trong 30 ngày

// Lấy URL background từ CSDL
$background_url = 'https://picsum.photos/1920/1080';
$sql_bg = "SELECT setting_value FROM settings WHERE setting_key = 'background_image_url'";
$result_bg = $conn->query($sql_bg);
if ($result_bg && $result_bg->num_rows > 0) {
    $row_bg = $result_bg->fetch_assoc();
    if (!empty($row_bg['setting_value'])) {
        $background_url = htmlspecialchars($row_bg['setting_value']);
    }
}

// Chuyển hướng nếu người dùng đã đăng nhập
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: HomeUser.php');
    }
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password_hash'])) {
            
            // === KIỂM TRA VÀ TỰ ĐỘNG NÂNG HẠNG VIP ===
            if ($user['user_type'] === 'regular') {
                // Chỉ kiểm tra cho user thường
                $sql_spending = "SELECT SUM(total_amount) as total_spending 
                                 FROM orders 
                                 WHERE user_id = ? AND status = 'completed' AND order_date >= NOW() - INTERVAL 30 DAY";
                
                $stmt_spending = $conn->prepare($sql_spending);
                $stmt_spending->bind_param("i", $user['user_id']);
                $stmt_spending->execute();
                $spending_result = $stmt_spending->get_result()->fetch_assoc();
                $total_spending = $spending_result['total_spending'] ?? 0;

                if ($total_spending >= SPENDING_THRESHOLD) {
                    // Đủ điều kiện, nâng cấp lên VIP
                    $expiry_date = date('Y-m-d', strtotime('+' . VIP_DURATION_DAYS . ' days'));
                    $sql_upgrade = "UPDATE users SET user_type = 'vip', vip_expiry_date = ? WHERE user_id = ?";
                    $stmt_upgrade = $conn->prepare($sql_upgrade);
                    $stmt_upgrade->bind_param("si", $expiry_date, $user['user_id']);
                    $stmt_upgrade->execute();
                    
                    // Cập nhật lại thông tin user để session nhận trạng thái VIP mới
                    $user['user_type'] = 'vip';
                    $user['vip_expiry_date'] = $expiry_date;
                }
            }
            // ===========================================

            // Lưu thông tin vào session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['first_name'] = $user['first_name'];
            
            // Kiểm tra lại lần cuối xem VIP còn hạn không
            $is_vip = false;
            if ($user['user_type'] === 'vip') {
                if ($user['vip_expiry_date'] === NULL || $user['vip_expiry_date'] >= date('Y-m-d')) {
                    $is_vip = true;
                }
            }
            $_SESSION['user_type'] = $is_vip ? 'vip' : 'regular';

            // Chuyển hướng người dùng
            if ($user['role'] === 'admin') {
                header('Location: admin_dashboard.php');
            } else {
                header('Location: HomeUser.php');
            }
            exit;
        } else {
            $error_message = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
        }
    } else {
        $error_message = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập</title>
    <link rel="stylesheet" href="User.css">
    <style>
        .auth-page-body {
            background-image: url('<?php echo $background_url; ?>');
            background-size: cover;
            background-position: center;
        }
    </style>
</head>
<body class="auth-page-body">
    <div class="auth-container">
        <h2>Đăng nhập</h2>

        <?php if ($error_message): ?>
            <p class="message error"><?php echo $error_message; ?></p>
        <?php endif; ?>

        <form action="login.php" method="post">
            <div>
                <label for="username">Tên đăng nhập:</label>
                <input type="text" id="username" name="username" required>
            </div>
            
            <div>
                <label for="password">Mật khẩu:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <p style="text-align: right; margin-top: -5px; margin-bottom: 15px;">
                <a href="forgot_password.php">Quên mật khẩu?</a>
            </p>
            
            <button type="submit">Đăng nhập</button>
        </form>

        <p class="form-footer-link">
            Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a>
        </p>
    </div>
</body>
</html>