<?php
require_once 'db_connect.php';

// Kiểm tra quyền truy cập admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$order = null;
$order_items = [];

if (isset($_GET['id'])) {
    $order_id = intval($_GET['id']);

    // Lấy thông tin đơn hàng
    $sql_order = "SELECT o.order_id, o.order_date, o.total_amount, o.status, o.shipping_address, o.payment_method, o.bill_image_url, u.username, u.first_name, u.last_name, u.email, u.phone_number
                  FROM orders o
                  JOIN users u ON o.user_id = u.user_id
                  WHERE o.order_id = ?";
    $stmt_order = $conn->prepare($sql_order);
    $stmt_order->bind_param("i", $order_id);
    $stmt_order->execute();
    $result_order = $stmt_order->get_result();
    $order = $result_order->fetch_assoc();
    $stmt_order->close();

    if ($order) {
        // Lấy chi tiết sản phẩm trong đơn hàng
        $sql_items = "SELECT oi.quantity, oi.price_at_order, p.name AS product_name, p.image_url
                      FROM order_items oi
                      JOIN products p ON oi.product_id = p.product_id
                      WHERE oi.order_id = ?";
        $stmt_items = $conn->prepare($sql_items);
        $stmt_items->bind_param("i", $order_id);
        $stmt_items->execute();
        $result_items = $stmt_items->get_result();
        while ($row = $result_items->fetch_assoc()) {
            $order_items[] = $row;
        }
        $stmt_items->close();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết Đơn hàng #<?php echo isset($order['order_id']) ? $order['order_id'] : ''; ?></title>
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
            <a href="admin_orders.php" class="back-link">← Quay lại danh sách đơn hàng</a>
            
            <h2>Chi tiết Đơn hàng #<?php echo isset($order['order_id']) ? $order['order_id'] : ''; ?></h2>

            <?php if ($order): ?>
            
            <div class="detail-section">
                <h3>Thông tin Đơn hàng</h3>
                <p><strong>Ngày đặt:</strong> <?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></p>
                <p><strong>Tổng tiền:</strong> <?php echo number_format($order['total_amount'], 0, ',', '.'); ?> VNĐ</p>
                <p><strong>Trạng thái:</strong> <span class="status-select status-<?php echo htmlspecialchars($order['status']); ?>" style="cursor: default;"><?php echo ucfirst($order['status']); ?></span></p>
            </div>

            <div class="detail-section">
                <h3>Thông tin Khách hàng</h3>
                <p><strong>Tên:</strong> <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></p>
                <p><strong>Tên đăng nhập:</strong> <?php echo htmlspecialchars($order['username']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
                <p><strong>Điện thoại:</strong> <?php echo htmlspecialchars($order['phone_number']); ?></p>
                <p><strong>Địa chỉ giao hàng:</strong> <?php echo htmlspecialchars($order['shipping_address']); ?></p>
            </div>
            
            <div class="detail-section">
                <h3>Thông tin Thanh toán</h3>
                <p><strong>Phương thức:</strong> <?php echo ($order['payment_method'] === 'cod') ? 'Thanh toán khi nhận hàng' : 'Chuyển khoản ngân hàng'; ?></p>
                <?php if ($order['payment_method'] === 'transfer'): ?>
                    <?php if ($order['bill_image_url']): ?>
                        <p><strong>Hóa đơn chuyển khoản:</strong></p>
                        <a href="<?php echo htmlspecialchars($order['bill_image_url']); ?>" target="_blank">
                            <img src="<?php echo htmlspecialchars($order['bill_image_url']); ?>" alt="Hóa đơn" class="bill-image">
                        </a>
                    <?php else: ?>
                        <p><strong>Hóa đơn chuyển khoản:</strong> <span style="color: var(--error-color);">Chưa được tải lên.</span></p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="detail-section">
                <h3>Các sản phẩm đã mua</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Hình ảnh</th>
                            <th>Tên sản phẩm</th>
                            <th>Số lượng</th>
                            <th>Giá tại thời điểm mua</th>
                            <th>Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_items as $item): ?>
                        <tr>
                            <td><img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>" style="width: 50px; border-radius: 5px;"></td>
                            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                            <td><?php echo number_format($item['price_at_order'], 0, ',', '.'); ?> VNĐ</td>
                            <td><?php echo number_format($item['price_at_order'] * $item['quantity'], 0, ',', '.'); ?> VNĐ</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php else: ?>
            <p>Không tìm thấy đơn hàng này.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>