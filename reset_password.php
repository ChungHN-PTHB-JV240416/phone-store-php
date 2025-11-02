<?php
require_once 'db_connect.php';

$token = $_GET['token'] ?? '';
$message = '';
$message_type = 'error';
$is_token_valid = false;
$user_email = '';

if (empty($token)) {
    $message = "Token không hợp lệ hoặc đã hết hạn.";
} else {
    // 1. Kiểm tra xem token có tồn tại và còn hạn không
    $sql = "SELECT user_id, email, reset_token_expires_at FROM users WHERE reset_token = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && strtotime($user['reset_token_expires_at']) > time()) {
        // Token hợp lệ và còn hạn
        $is_token_valid = true;
        $user_email = $user['email'];
    } else {
        $message = "Token không hợp lệ hoặc đã hết hạn.";
    }
}

// 2. Xử lý khi người dùng gửi mật khẩu mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_token_valid) {
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    if (empty($password) || strlen($password) < 6) {
        $message = "Mật khẩu phải có ít nhất 6 ký tự.";
    } elseif ($password !== $password_confirm) {
        $message = "Mật khẩu và xác nhận mật khẩu không khớp.";
    } else {
        // Cập nhật mật khẩu mới và xóa token
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $sql_update = "UPDATE users SET password_hash = ?, reset_token = NULL, reset_token_expires_at = NULL WHERE email = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("ss", $hashed_password, $user_email);
        
        if ($stmt_update->execute()) {
            $message = "Mật khẩu của bạn đã được cập nhật thành công! Bạn có thể đăng nhập ngay bây giờ.";
            $message_type = 'success';
            $is_token_valid = false; // Ẩn form sau khi cập nhật thành công
        } else {
            $message = "Đã có lỗi xảy ra. Vui lòng thử lại.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đặt lại Mật khẩu</title>
    <link rel="stylesheet" href="User.css">
</head>
<body class="auth-page-body">
    <div class="auth-container">
        <h2>Đặt lại Mật khẩu</h2>

        <?php if (!empty($message)): ?>
            <p class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php endif; ?>

        <?php if ($is_token_valid): ?>
            <form action="reset_password.php?token=<?php echo htmlspecialchars($token); ?>" method="post">
                <div>
                    <label for="password">Mật khẩu mới</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div>
                    <label for="password_confirm">Xác nhận mật khẩu mới</label>
                    <input type="password" id="password_confirm" name="password_confirm" required>
                </div>
                <button type="submit">Cập nhật Mật khẩu</button>
            </form>
        <?php else: ?>
            <p class="form-footer-link" style="margin-top: 20px;">
                <a href="login.php">Quay lại trang Đăng nhập</a>
            </p>
        <?php endif; ?>
    </div>
</body>
</html> 