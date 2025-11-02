<?php
require_once 'db_connect.php';

// Kiểm tra xem người dùng đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';
$user_info = null;

// Lấy thông tin người dùng hiện tại
$sql_get = "SELECT username, email, first_name, last_name, phone_number, address FROM users WHERE user_id = ?";
$stmt_get = $conn->prepare($sql_get);
$stmt_get->bind_param("i", $user_id);
$stmt_get->execute();
$result_get = $stmt_get->get_result();
if ($result_get->num_rows > 0) {
    $user_info = $result_get->fetch_assoc();
} else {
    // Nếu không tìm thấy user, đăng xuất
    header('Location: logout.php');
    exit;
}
$stmt_get->close();

// Xử lý khi người dùng cập nhật hồ sơ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone_number = trim($_POST['phone_number']);
    $address = trim($_POST['address']);
    $email = trim($_POST['email']);

    // Sử dụng prepared statement để cập nhật thông tin
    $sql_update = "UPDATE users SET first_name = ?, last_name = ?, phone_number = ?, address = ?, email = ? WHERE user_id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("sssssi", $first_name, $last_name, $phone_number, $address, $email, $user_id);

    if ($stmt_update->execute()) {
        $message = "Hồ sơ của bạn đã được cập nhật thành công!";
    } else {
        $message = "Lỗi khi cập nhật hồ sơ: " . $stmt_update->error;
    }
    $stmt_update->close();
}

// Lấy thông tin người dùng hiện tại (làm mới dữ liệu)
$sql_get = "SELECT username, email, first_name, last_name, phone_number, address FROM users WHERE user_id = ?";
$stmt_get = $conn->prepare($sql_get);
$stmt_get->bind_param("i", $user_id);
$stmt_get->execute();
$result_get = $stmt_get->get_result();
if ($result_get->num_rows > 0) {
    $user_info = $result_get->fetch_assoc();
} else {
    // Nếu không tìm thấy user, đăng xuất
    header('Location: logout.php');
    exit;
}
$stmt_get->close();

?>


<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Hồ sơ Cá nhân</title>
    <link rel="stylesheet" href="User.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container"> <div class="profile-container"> <h1>Hồ sơ Cá nhân</h1>
            
            <?php if ($message): ?>
                <p class="message <?php echo (strpos($message, 'thành công') !== false) ? 'success' : 'error'; ?>"><?php echo $message; ?></p>
            <?php endif; ?>

            <?php if ($user_info): ?>
                <form class="profile-form" action="profile.php" method="post">
                    <label for="first_name">Tên:</label>
                    <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user_info['first_name'] ?? ''); ?>">
                    
                    <label for="last_name">Họ:</label>
                    <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user_info['last_name'] ?? ''); ?>">
                    
                    <label for="username">Tên đăng nhập:</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user_info['username'] ?? ''); ?>" disabled>

                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_info['email'] ?? ''); ?>" required>
                    
                    <label for="phone_number">Số điện thoại:</label>
                    <input type="text" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($user_info['phone_number'] ?? ''); ?>">
                    
                    <label for="address">Địa chỉ:</label>
                    <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($user_info['address'] ?? ''); ?>">
                    
                    <button type="submit" class="btn-submit">Cập nhật hồ sơ</button>
                </form>
            <?php else: ?>
                <p style="text-align: center;">Không tìm thấy thông tin người dùng.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>