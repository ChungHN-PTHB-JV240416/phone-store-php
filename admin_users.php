<?php
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$search_query = '';

$users_per_page = 15;
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
}
$offset = ($current_page - 1) * $users_per_page;

if (isset($_GET['search_query'])) {
    $search_query = trim($_GET['search_query']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    $user_id = intval($_POST['user_id']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $user_type = $_POST['user_type'];
    $vip_expiry_date = !empty($_POST['vip_expiry_date']) ? $_POST['vip_expiry_date'] : NULL;

    $sql_update = "UPDATE users SET first_name = ?, last_name = ?, email = ?, role = ?, user_type = ?, vip_expiry_date = ? WHERE user_id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("ssssssi", $first_name, $last_name, $email, $role, $user_type, $vip_expiry_date, $user_id);
    
    if ($stmt_update->execute()) {
        $message = "Thông tin người dùng đã được cập nhật thành công.";
    } else {
        $message = "Lỗi khi cập nhật người dùng: " . $stmt_update->error;
    }
    $stmt_update->close();
    
    $redirect_query = http_build_query(['page' => $current_page, 'search_query' => $search_query, 'message' => urlencode($message)]);
    header('Location: admin_users.php?' . $redirect_query);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $user_id_to_delete = intval($_GET['id']);
    if ($user_id_to_delete != $_SESSION['user_id']) {
        $sql_delete = "DELETE FROM users WHERE user_id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("i", $user_id_to_delete);
        if ($stmt_delete->execute()) {
            $message = "Người dùng đã được xóa thành công.";
        } else {
            $message = "Lỗi khi xóa người dùng: " . $stmt_delete->error;
        }
        $stmt_delete->close();
    } else {
        $message = "Bạn không thể xóa tài khoản của chính mình.";
    }
    $redirect_query = http_build_query(['page' => $current_page, 'search_query' => $search_query, 'message' => urlencode($message)]);
    header('Location: admin_users.php?' . $redirect_query);
    exit;
}

$sql_count = "SELECT COUNT(user_id) AS total FROM users";
$params_count = [];
$types_count = "";
if (!empty($search_query)) {
    $sql_count .= " WHERE username LIKE ? OR first_name LIKE ? OR last_name LIKE ?";
    $search_param = '%' . $search_query . '%';
    $params_count = [$search_param, $search_param, $search_param];
    $types_count = "sss";
}

$stmt_count = $conn->prepare($sql_count);
if (!empty($types_count)) {
    $stmt_count->bind_param($types_count, ...$params_count);
}
$stmt_count->execute();
$total_users_result = $stmt_count->get_result();
$total_users = $total_users_result ? $total_users_result->fetch_assoc()['total'] : 0;
$total_pages = ceil($total_users / $users_per_page);
$stmt_count->close();

$users = [];
$sql = "SELECT user_id, username, first_name, last_name, email, role, user_type, vip_expiry_date FROM users";
$params = [];
$types = "";
if (!empty($search_query)) {
    $sql .= " WHERE username LIKE ? OR first_name LIKE ? OR last_name LIKE ?";
    $search_param = '%' . $search_query . '%';
    $params = [$search_param, $search_param, $search_param];
    $types = "sss";
}
$sql .= " ORDER BY user_id DESC LIMIT ?, ?";
$params[] = $offset;
$params[] = $users_per_page;
$types .= "ii";

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $stmt->close();
}

if (isset($_GET['message'])) {
    $message = urldecode($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Người dùng</title>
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
            <h2>Quản lý Người dùng</h2>

            <?php if (!empty($message)): ?>
                <div class="message-box <?php echo (strpos($message, 'thành công') !== false || strpos($message, 'cập nhật') !== false) ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="search-form">
                <form action="admin_users.php" method="get">
                    <input type="text" name="search_query" placeholder="Tìm kiếm theo tên, username..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button type="submit">Tìm kiếm</button>
                </form>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Họ tên</th>
                        <th>Email</th>
                        <th>Vai trò</th>
                        <th>Loại TK</th>
                        <th>VIP Hết hạn</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <form action="admin_users.php" method="post" style="display: contents;">
                                    <td><?php echo $user['user_id']; ?></td>
                                    <td>
                                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" style="width: 45%; min-width: 80px; display: inline-block;">
                                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" style="width: 45%; min-width: 80px; display: inline-block;">
                                    </td>
                                    <td><input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>"></td>
                                    <td>
                                        <select name="role" <?php if ($user['user_id'] == $_SESSION['user_id']) echo 'disabled'; ?>>
                                            <option value="user" <?php echo ($user['role'] === 'user') ? 'selected' : ''; ?>>User</option>
                                            <option value="admin" <?php echo ($user['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="user_type">
                                            <option value="regular" <?php echo ($user['user_type'] === 'regular') ? 'selected' : ''; ?>>Thường</option>
                                            <option value="vip" <?php echo ($user['user_type'] === 'vip') ? 'selected' : ''; ?>>VIP</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="date" name="vip_expiry_date" value="<?php echo htmlspecialchars($user['vip_expiry_date'] ?? ''); ?>">
                                    </td>
                                    <td class="action-links">
                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                        <input type="hidden" name="page" value="<?php echo $current_page; ?>">
                                        <input type="hidden" name="search_query" value="<?php echo htmlspecialchars($search_query); ?>">
                                        <button type="submit" name="edit_user" class="edit-btn" style="padding: 6px 12px;">Lưu</button>
                                        <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                            <a href="admin_users.php?action=delete&id=<?php echo $user['user_id']; ?>&page=<?php echo $current_page; ?>&search_query=<?php echo urlencode($search_query); ?>" class="delete-btn" onclick="return confirm('Bạn có chắc chắn muốn xóa người dùng này?');">Xóa</a>
                                        <?php endif; ?>
                                    </td>
                                </form>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7">Không tìm thấy người dùng nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="pagination">
                <?php if ($total_pages > 1): ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="admin_users.php?page=<?php echo $i; ?>&search_query=<?php echo urlencode($search_query); ?>" 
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