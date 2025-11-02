<?php
require_once 'db_connect.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$orders_per_page = 15; // Số đơn hàng trên mỗi trang
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
}
$offset = ($current_page - 1) * $orders_per_page;

// Xử lý cập nhật trạng thái đơn hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id']) && isset($_POST['status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = $_POST['status'];
    $page_to_redirect = isset($_POST['page']) ? (int)$_POST['page'] : 1; // Lấy trang hiện tại từ form

    $sql_update_status = "UPDATE orders SET status = ? WHERE order_id = ?";
    $stmt_update_status = $conn->prepare($sql_update_status);
    $stmt_update_status->bind_param("si", $new_status, $order_id);
    
    if ($stmt_update_status->execute()) {
        $message = "Trạng thái đơn hàng #" . $order_id . " đã được cập nhật thành công.";
    } else {
        $message = "Lỗi khi cập nhật trạng thái: " . $conn->error;
    }
    $stmt_update_status->close();

    // Chuyển hướng về đúng trang hiện tại sau khi cập nhật
    header('Location: admin_orders.php?page=' . $page_to_redirect . '&message=' . urlencode($message));
    exit;
}

// Đếm tổng số đơn hàng để tính số trang
$sql_count = "SELECT COUNT(order_id) AS total FROM orders";
$total_orders = $conn->query($sql_count)->fetch_assoc()['total'];
$total_pages = ceil($total_orders / $orders_per_page);


// Lấy danh sách đơn hàng cho trang hiện tại
$orders = [];
$sql = "SELECT o.order_id, o.order_date, o.total_amount, o.status, u.username, u.first_name, u.last_name, o.payment_method
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        ORDER BY o.order_date DESC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $orders_per_page, $offset);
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
    <title>Quản lý Đơn hàng</title>
    <link rel="stylesheet" href="admin_style.css">
</head>
<body>
    <div class="sidebar">
        <h2>Admin Panel</h2>
       <nav class="sidebar-nav">
            <a href="admin_dashboard.php" class="active">Bảng điều khiển</a>
           <a href="admin_products.php" class="active">Quản lý Sản phẩm</a>
           <a href="admin_categories.php" class="active">Quản lý Danh mục</a>
           <a href="admin_vouchers.php" class="active">Quản lý Mã giảm giá</a>
           <a href="admin_orders.php" class="active">Quản lý Đơn hàng</a>
           <a href="admin_users.php" class="active">Quản lý Người dùng</a>
           <a href="admin_suppliers.php" class="active">Quản lý Nhà cung cấp</a> 
           <a href="admin_settings.php" class="active">Quản lý Giao diện</a>
           <a href="admin_reports_sales.php" class="active">Báo cáo Doanh thu</a>
           <a href="admin_reports_inventory.php" class="active">Báo cáo Tồn kho</a>
           <a href="admin_reports_bestsellers.php" class="active">Báo cáo Bán chạy</a>
                      <a href="admin_banners.php" class="active">Quản lý Banner</a>
        </nav>
        <div class="sidebar-footer">
        <a href="logout.php">Đăng xuất</a>
    </div>
    </div>
    <div class="main-content">
        <div class="container">
            <h2>Quản lý Đơn hàng</h2>

            <?php if (!empty($message)): ?>
                <div class="message-box <?php echo (strpos($message, 'thành công') !== false) ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th>Mã Đơn hàng</th>
                        <th>Ngày đặt</th>
                        <th>Tên khách hàng</th>
                        <th>Phương thức</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($orders)): ?>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><a href="admin_order_detail.php?id=<?php echo $order['order_id']; ?>" class="order-detail-link"><?php echo $order['order_id']; ?></a></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></td>
                                <td><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?> (<?php echo htmlspecialchars($order['username']); ?>)</td>
                                <td><?php echo ($order['payment_method'] === 'cod') ? 'Thanh toán khi nhận hàng' : 'Chuyển khoản'; ?></td>
                                <td><?php echo number_format($order['total_amount'], 0, ',', '.'); ?> VNĐ</td>
                                <td>
                                    <form class="status-form" action="admin_orders.php" method="post" style="margin: 0;">
                                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                        <input type="hidden" name="page" value="<?php echo $current_page; ?>">
                                        <select name="status" class="status-select status-<?php echo htmlspecialchars($order['status']); ?>" onchange="this.form.submit()">
                                            <option value="pending" <?php echo ($order['status'] == 'pending') ? 'selected' : ''; ?>>Chờ xử lý</option>
                                            <option value="processing" <?php echo ($order['status'] == 'processing') ? 'selected' : ''; ?>>Đang xử lý</option>
                                            <option value="shipped" <?php echo ($order['status'] == 'shipped') ? 'selected' : ''; ?>>Đã giao hàng</option>
                                            <option value="completed" <?php echo ($order['status'] == 'completed') ? 'selected' : ''; ?>>Hoàn tất</option>
                                            <option value="cancelled" <?php echo ($order['status'] == 'cancelled') ? 'selected' : ''; ?>>Đã hủy</option>
                                        </select>
                                    </form>
                                </td>
                                <td><a href="admin_order_detail.php?id=<?php echo $order['order_id']; ?>">Chi tiết</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7">Không có đơn hàng nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="pagination">
                <?php if ($total_pages > 1): ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="admin_orders.php?page=<?php echo $i; ?>" 
                           class="<?php if ($i == $current_page) echo 'active'; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                <?php endif; ?>
            </div>

        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>