<?php
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// 1. Lấy số đơn hàng mới (đang chờ xử lý)
$sql_new_orders = "SELECT COUNT(order_id) as new_orders FROM orders WHERE status = 'pending'";
$new_orders_count = $conn->query($sql_new_orders)->fetch_assoc()['new_orders'] ?? 0;

// 2. Lấy doanh thu trong ngày hôm nay
$today = date('Y-m-d');
$sql_daily_revenue = "SELECT SUM(total_amount) as daily_revenue FROM orders WHERE status = 'completed' AND DATE(order_date) = ?";
$stmt_revenue = $conn->prepare($sql_daily_revenue);
$stmt_revenue->bind_param("s", $today);
$stmt_revenue->execute();
$daily_revenue = $stmt_revenue->get_result()->fetch_assoc()['daily_revenue'] ?? 0;
$stmt_revenue->close();

// 3. Lấy số lượng khách hàng mới trong ngày
$sql_new_users = "SELECT COUNT(user_id) as new_users FROM users WHERE DATE(created_at) = ?";
$stmt_users = $conn->prepare($sql_new_users);
$stmt_users->bind_param("s", $today);
$stmt_users->execute();
$new_users_count = $stmt_users->get_result()->fetch_assoc()['new_users'] ?? 0;
$stmt_users->close();

// 4. Lấy các sản phẩm sắp hết hàng (tồn kho < 10)
$low_stock_limit = 10;
$low_stock_products = [];
$sql_low_stock = "SELECT product_id, name, stock_quantity FROM products WHERE stock_quantity < ? ORDER BY stock_quantity ASC LIMIT 5";
$stmt_stock = $conn->prepare($sql_low_stock);
$stmt_stock->bind_param("i", $low_stock_limit);
$stmt_stock->execute();
$result_stock = $stmt_stock->get_result();
if ($result_stock) {
    while ($row = $result_stock->fetch_assoc()) {
        $low_stock_products[] = $row;
    }
}
$stmt_stock->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Bảng điều khiển - Admin</title>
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
            <h2>Bảng điều khiển</h2>
            
            <div class="dashboard-stats">
                <div class="stat-card">
                    <h3>Đơn hàng mới</h3>
                    <p><?php echo $new_orders_count; ?></p>
                    <a href="admin_orders.php">Xem chi tiết</a>
                </div>
                <div class="stat-card">
                    <h3>Doanh thu hôm nay</h3>
                    <p><?php echo number_format($daily_revenue, 0, ',', '.'); ?> VNĐ</p>
                    <a href="admin_reports_sales.php">Xem báo cáo</a>
                </div>
                <div class="stat-card">
                    <h3>Khách hàng mới</h3>
                    <p><?php echo $new_users_count; ?></p>
                    <a href="admin_users.php">Xem chi tiết</a>
                </div>
            </div>

            <div class="dashboard-low-stock">
                <h3>Sản phẩm sắp hết hàng (dưới <?php echo $low_stock_limit; ?>)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Tên sản phẩm</th>
                            <th>Còn lại</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($low_stock_products)): ?>
                            <?php foreach ($low_stock_products as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><strong style="color: var(--error-color);"><?php echo $product['stock_quantity']; ?></strong></td>
                                    <td class="action-links"><a href="admin_edit_product.php?id=<?php echo $product['product_id']; ?>" class="edit-btn">Sửa</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3">Không có sản phẩm nào sắp hết hàng.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</body>
</html>