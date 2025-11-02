<?php
require_once 'db_connect.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$search_query = '';

// Xử lý thêm danh mục
if (isset($_POST['add_category'])) {
    $category_name = trim($_POST['name']);
    if (!empty($category_name)) {
        $sql = "INSERT INTO categories (name) VALUES (?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $category_name);
        try {
            if ($stmt->execute()) {
                $message = "Danh mục đã được thêm thành công.";
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $message = "Lỗi: Tên danh mục đã tồn tại.";
            } else {
                $message = "Lỗi: " . $e->getMessage();
            }
        }
        $stmt->close();
    } else {
        $message = "Vui lòng nhập tên danh mục.";
    }
    header('Location: admin_categories.php?message=' . urlencode($message));
    exit;
}

// Xử lý xóa danh mục
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $category_id = intval($_GET['id']);
    $sql = "DELETE FROM categories WHERE category_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $category_id);
    if ($stmt->execute()) {
        $message = "Danh mục đã được xóa thành công.";
    } else {
        $message = "Lỗi khi xóa: " . $stmt->error;
    }
    $stmt->close();
    header('Location: admin_categories.php?message=' . urlencode($message));
    exit;
}

// Xử lý tìm kiếm
if (isset($_GET['search_query'])) {
    $search_query = trim($_GET['search_query']);
}

// Lấy danh sách danh mục để hiển thị (có tìm kiếm)
$categories = [];
$sql_select = "SELECT * FROM categories";
if (!empty($search_query)) {
    $sql_select .= " WHERE name LIKE ?";
}
$sql_select .= " ORDER BY name ASC";

$stmt_select = $conn->prepare($sql_select);
if (!empty($search_query)) {
    $search_param = '%' . $search_query . '%';
    $stmt_select->bind_param("s", $search_param);
}
$stmt_select->execute();
$result = $stmt_select->get_result();
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}
$stmt_select->close();

if (isset($_GET['message'])) {
    $message = urldecode($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Danh mục</title>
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
            <h2>Quản lý Danh mục</h2>

            <?php if (isset($message)): ?>
                <div class="message-box <?php echo (strpos($message, 'thành công') !== false) ? 'success' : 'error'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="search-form">
                <h3>Tìm kiếm Danh mục</h3>
                <form action="admin_categories.php" method="get">
                    <input type="text" name="search_query" placeholder="Nhập tên danh mục..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button type="submit">Tìm kiếm</button>
                </form>
            </div>

            <div class="add-form">
                <h3>Thêm Danh mục mới</h3>
                <form action="admin_categories.php" method="post">
                    <input type="text" name="name" placeholder="Tên danh mục mới (ví dụ: Samsung)" required>
                    <button type="submit" name="add_category">Thêm</button>
                </form>
            </div>

            <h3>Danh sách các Danh mục</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên Danh mục</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?php echo $category['category_id']; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </td>
                                <td class="action-links">
                                    <a href="admin_categories.php?action=delete&id=<?php echo $category['category_id']; ?>" onclick="return confirm('Bạn có chắc chắn muốn xóa danh mục này?');">Xóa</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3">Không có danh mục nào.</td></tr>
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