<?php
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$sales_report = [];
$total_revenue = 0;

// === SỬA LỖI: Quay lại câu lệnh SQL đơn giản hơn, không tính lợi nhuận ===
$sql = "SELECT 
            DATE(o.order_date) AS order_day, 
            SUM(o.total_amount) AS daily_revenue
        FROM orders o
        WHERE o.status = 'completed'
        GROUP BY order_day
        ORDER BY order_day DESC";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $sales_report[] = $row;
        $total_revenue += $row['daily_revenue'];
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo Doanh thu</title>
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
            <h2>Báo cáo Doanh thu</h2>

            <div class="report-summary">
                <div class="summary-card">
                    <h3>Tổng Doanh thu</h3>
                    <p><?php echo number_format($total_revenue, 0, ',', '.'); ?> VNĐ</p>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Ngày</th>
                        <th>Doanh thu</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($sales_report)): ?>
                        <?php foreach ($sales_report as $report): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime(htmlspecialchars($report['order_day']))); ?></td>
                            <td><?php echo number_format($report['daily_revenue'], 0, ',', '.'); ?> VNĐ</td>
                            <td>
                                <a href="admin_report_sales_detail.php?date=<?php echo htmlspecialchars($report['order_day']); ?>" class="detail-link">Xem chi tiết</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="text-align:center;">Không có dữ liệu doanh thu.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>