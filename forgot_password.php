<?php
require_once 'db_connect.php';
require_once 'email_config.php'; // Nạp file cấu hình email

$message = '';
$message_type = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email']);
    
    // 1. Kiểm tra xem email có tồn tại trong CSDL không
    $sql = "SELECT user_id, first_name FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        // 2. Nếu email tồn tại, tạo một token ngẫu nhiên và an toàn
        $token = bin2hex(random_bytes(32));
        
        // 3. Đặt thời gian hết hạn cho token (ví dụ: 1 giờ kể từ bây giờ)
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // 4. Lưu token và thời gian hết hạn vào CSDL cho người dùng này
        $sql_update = "UPDATE users SET reset_token = ?, reset_token_expires_at = ? WHERE user_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("ssi", $token, $expires_at, $user['user_id']);
        $stmt_update->execute();

        // 5. Gửi email chứa link đặt lại mật khẩu
        $reset_link = "http://localhost:8888/duan_moi/reset_password.php?token=" . $token;
        $subject = "Yêu cầu đặt lại mật khẩu cho ChungPhone Store";
        $body = "<h1>Yêu cầu đặt lại mật khẩu</h1>
                 <p>Chào " . htmlspecialchars($user['first_name']) . ",</p>
                 <p>Chúng tôi đã nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn. Vui lòng nhấp vào đường link dưới đây để tạo mật khẩu mới. Link này sẽ hết hạn sau 1 giờ.</p>
                 <p><a href='" . $reset_link . "'>Đặt lại mật khẩu của tôi</a></p>
                 <p>Nếu bạn không yêu cầu việc này, vui lòng bỏ qua email này.</p>";
        
        send_email($email, $user['first_name'], $subject, $body);
    }

    // Luôn hiển thị thông báo chung chung để bảo mật, tránh việc hacker dò email
    $message = "Nếu email của bạn tồn tại trong hệ thống, một hướng dẫn đặt lại mật khẩu đã được gửi đến.";
    $message_type = 'success';
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quên Mật khẩu</title>
    <link rel="stylesheet" href="User.css">
</head>
<body class="auth-page-body">
    <div class="auth-container">
        <h2>Quên Mật khẩu</h2>
        <p style="text-align: center; color: #666;">Nhập địa chỉ email của bạn và chúng tôi sẽ gửi cho bạn một link để đặt lại mật khẩu.</p>

        <?php if (!empty($message)): ?>
            <p class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php endif; ?>

        <form action="forgot_password.php" method="post">
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            <button type="submit">Gửi link đặt lại</button>
        </form>
        <p class="form-footer-link">
            Nhớ lại mật khẩu? 
            <a href="login.php">Đăng nhập</a>
        </p>
    </div>
</body>
</html>