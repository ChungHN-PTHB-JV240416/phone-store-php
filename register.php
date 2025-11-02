<?php
require_once 'db_connect.php';
require_once 'email_config.php'; // Nạp file cấu hình email

$message = '';
$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Lấy thêm first_name và last_name từ form
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';

    if (empty($username) || empty($email) || empty($password) || empty($first_name) || empty($last_name)) {
        $message = "Vui lòng điền đầy đủ tất cả các trường.";
        $error = true;
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Cập nhật câu lệnh SQL để thêm cả first_name và last_name
        $sql = "INSERT INTO users (username, email, password_hash, first_name, last_name, role) VALUES (?, ?, ?, ?, ?, 'user')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssss", $username, $email, $hashed_password, $first_name, $last_name);

        try {
            if ($stmt->execute()) {
                $message = "Đăng ký thành công! Bạn có thể đăng nhập ngay bây giờ.";
                
                // === GỬI EMAIL CHÀO MỪNG ===
                $full_name = $first_name . ' ' . $last_name;
                $subject = "Chào mừng bạn đến với ChungPhone Store!";
                $body = "<h1>Chào mừng, " . htmlspecialchars($full_name) . "!</h1>
                         <p>Cảm ơn bạn đã đăng ký tài khoản tại cửa hàng của chúng tôi. Tài khoản của bạn đã được tạo thành công.</p>
                         <p>Chúc bạn có những trải nghiệm mua sắm tuyệt vời.</p>
                         <p>Trân trọng,<br>Đội ngũ ChungPhone Store</p>";
                send_email($email, $full_name, $subject, $body);
                // ============================
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $message = "Tên đăng nhập hoặc email đã tồn tại. Vui lòng chọn tên khác.";
                $error = true;
            } else {
                $message = "Có lỗi xảy ra trong quá trình đăng ký: " . $e->getMessage();
                $error = true;
            }
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký tài khoản</title>
    <link rel="stylesheet" href="User.css">
</head>
<body class="auth-page-body">
    <div class="auth-container">
        <h2>Đăng ký tài khoản</h2>
        
        <?php if (!empty($message)): ?>
            <p class="message <?php echo $error ? 'error' : 'success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php endif; ?>
        
        <form action="register.php" method="post">
            <div>
                <label for="first_name">Tên</label>
                <input type="text" id="first_name" name="first_name" required>
            </div>
             <div>
                <label for="last_name">Họ</label>
                <input type="text" id="last_name" name="last_name" required>
            </div>
            <div>
                <label for="username">Tên đăng nhập</label>
                <input type="text" id="username" name="username" required>
            </div>
            
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div>
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit">Đăng ký</button>
        </form>
        
        <p class="form-footer-link">
            Bạn đã có tài khoản? 
            <a href="login.php">Đăng nhập ngay</a>
        </p>
    </div>
</body>
</html>