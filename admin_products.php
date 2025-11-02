<?php
require_once 'db_connect.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$search_query = '';

// --- PHẦN LOGIC PHÂN TRANG BẮT ĐẦU ---
$products_per_page = 10;
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
}
$offset = ($current_page - 1) * $products_per_page;

// Xử lý xóa sản phẩm
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    $sql_delete = "DELETE FROM products WHERE product_id = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("i", $product_id);

    if ($stmt_delete->execute()) {
        $message = "Sản phẩm đã được xóa thành công.";
    } else {
        $message = "Lỗi khi xóa sản phẩm: " . $conn->error;
    }
    $stmt_delete->close();
    
    $redirect_query = http_build_query([
        'page' => $current_page,
        'search_query' => $_GET['search_query'] ?? '',
        'message' => urlencode($message)
    ]);
    header('Location: admin_products.php?' . $redirect_query);
    exit;
}

// Xử lý tìm kiếm
if (isset($_GET['search_query'])) {
    $search_query = trim($_GET['search_query']);
}

// ĐẾM TỔNG SỐ SẢN PHẨM
$sql_count = "SELECT COUNT(p.product_id) AS total FROM products p";
$params_count = [];
$types_count = "";

if (!empty($search_query)) {
    $sql_count .= " WHERE p.name LIKE ?";
    $search_param = '%' . $search_query . '%';
    $params_count[] = $search_param;
    $types_count .= "s";
}
$stmt_count = $conn->prepare($sql_count);
if (!empty($types_count)) {
    $stmt_count->bind_param($types_count, ...$params_count);
}
$stmt_count->execute();
$total_products = $stmt_count->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_products / $products_per_page);
$stmt_count->close();


// LẤY DANH SÁCH SẢN PHẨM VÀ TÊN NHÀ CUNG CẤP
$sql = "SELECT p.product_id, p.name, p.price, p.stock_quantity, p.discount_percentage, s.name AS supplier_name
        FROM products p
        LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id";
$params = [];
$types = "";

if (!empty($search_query)) {
    $sql .= " WHERE p.name LIKE ?";
    $params[] = '%' . $search_query . '%';
    $types .= "s";
}
$sql .= " ORDER BY p.product_id DESC LIMIT ? OFFSET ?";
$params[] = $products_per_page;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

if (isset($_GET['message'])) {
    $message = urldecode($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý sản phẩm</title>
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
            <h2>Quản lý Sản phẩm</h2>

            <?php if (!empty($message)): ?>
                <div class="message-box <?php echo (strpos($message, 'thành công') !== false) ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="search-form">
                <form action="admin_products.php" method="get">
                    <input type="text" name="search_query" placeholder="Tìm kiếm sản phẩm..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button type="submit">Tìm kiếm</button>
                </form>
            </div>
            
            <a href="admin_add_product.php" class="add-product-btn">Thêm sản phẩm mới</a>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên sản phẩm</th>
                        <th>Giá</th>
                        <th>Tồn kho</th>
                        <th>Sale</th>
                        <th>Nhà cung cấp</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . $row["product_id"] . "</td>";
                            echo "<td>" . htmlspecialchars($row["name"]) . "</td>";
                            echo "<td>" . number_format($row["price"], 0, ',', '.') . " VNĐ</td>";
                            echo "<td>" . $row["stock_quantity"] . "</td>";
                            echo "<td>" . ($row["discount_percentage"] > 0 ? 'Có (' . $row['discount_percentage'] . '%)' : 'Không') . "</td>";
                            echo "<td>" . htmlspecialchars($row['supplier_name'] ?? 'Chưa có') . "</td>"; 
                            
                            // === THAY ĐỔI CHÍNH: THÊM CLASS CHO CÁC NÚT ===
                            echo "<td class='action-links'>";
                            echo "<a href='admin_edit_product.php?id=" . $row["product_id"] . "' class='edit-btn'>Sửa</a>";
                            echo "<a href='admin_products.php?action=delete&id=" . $row["product_id"] . "&page=" . $current_page . "&search_query=" . urlencode($search_query) . "' class='delete-btn' onclick=\"return confirm('Bạn có chắc chắn muốn xóa sản phẩm này?');\">Xóa</a>";
                            echo "</td>";
                            // ===========================================
                            
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='7'>Không tìm thấy sản phẩm nào.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>

            <div class="pagination">
                <?php if ($total_pages > 1): ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="admin_products.php?page=<?php echo $i; ?>&search_query=<?php echo urlencode($search_query); ?>" 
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