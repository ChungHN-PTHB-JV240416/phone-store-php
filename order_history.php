<?php
require_once 'db_connect.php';

// Kiểm tra xem người dùng đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$orders = [];
$message = '';

// Xử lý khi người dùng hủy đơn hàng
if (isset($_GET['action']) && $_GET['action'] === 'cancel' && isset($_GET['id'])) {
    $order_id = intval($_GET['id']);
    
    // Kiểm tra trạng thái đơn hàng trước khi hủy
    $sql_check = "SELECT status FROM orders WHERE order_id = ? AND user_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $order_id, $user_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $order = $result_check->fetch_assoc();
    $stmt_check->close();

    if ($order && $order['status'] === 'pending') {
        // Cập nhật trạng thái đơn hàng thành 'cancelled'
        $sql_update = "UPDATE orders SET status = 'cancelled' WHERE order_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("i", $order_id);
        
        if ($stmt_update->execute()) {
            $message = "Đơn hàng #" . $order_id . " đã được hủy thành công.";
        } else {
            $message = "Lỗi khi hủy đơn hàng: " . $conn->error;
        }
        $stmt_update->close();
    } else {
        $message = "Không thể hủy đơn hàng này.";
    }

    header('Location: order_history.php?message=' . urlencode($message));
    exit;
}

// Lấy danh sách đơn hàng của người dùng hiện tại
$sql = "SELECT order_id, order_date, total_amount, status FROM orders WHERE user_id = ? ORDER BY order_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}
$stmt->close();

if (isset($_GET['message'])) {
    $message = urldecode($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Lịch sử Đơn hàng của tôi</title>
   <link rel="stylesheet" href="User.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <h1>Lịch sử Đơn hàng</h1>
        
        <div class="order-history-container">
            <?php if ($message): ?>
                <div class="message-box <?php echo (strpos($message, 'thành công') !== false) ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($orders)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Mã Đơn hàng</th>
                            <th>Ngày đặt</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?php echo $order['order_id']; ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></td>
                                <td><?php echo number_format($order['total_amount'], 0, ',', '.'); ?> VNĐ</td>
                                <td>
                                    <span class="status-badge status-<?php echo htmlspecialchars($order['status']); ?>">
                                        <?php echo ucfirst(htmlspecialchars($order['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="order_detail.php?id=<?php echo $order['order_id']; ?>" class="action-btn btn-view">Xem chi tiết</a>
                                    <?php if ($order['status'] === 'pending'): ?>
                                        <a href="order_history.php?action=cancel&id=<?php echo $order['order_id']; ?>" class="action-btn btn-cancel" onclick="return confirm('Bạn có chắc chắn muốn hủy đơn hàng này?');">Hủy</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; padding: 20px;">Bạn chưa có đơn hàng nào.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html>
<?php 
$conn->close();
?>