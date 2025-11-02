<?php
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$edit_voucher = null;

// Xử lý Thêm/Sửa voucher
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code']);
    $discount_type = $_POST['discount_type'];
    $discount_value = floatval($_POST['discount_value']);
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : NULL;
    $usage_limit = intval($_POST['usage_limit']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $vip_only = isset($_POST['vip_only']) ? 1 : 0; // Lấy giá trị từ checkbox VIP

    if (isset($_POST['voucher_id']) && !empty($_POST['voucher_id'])) {
        // --- CHẾ ĐỘ SỬA ---
        $voucher_id = intval($_POST['voucher_id']);
        $sql = "UPDATE vouchers SET code = ?, discount_type = ?, discount_value = ?, expiry_date = ?, usage_limit = ?, is_active = ?, vip_only = ? WHERE voucher_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdssiii", $code, $discount_type, $discount_value, $expiry_date, $usage_limit, $is_active, $vip_only, $voucher_id);
        if ($stmt->execute()) {
            $message = "Cập nhật mã giảm giá thành công!";
        } else {
            $message = "Lỗi: " . $stmt->error;
        }
    } else {
        // --- CHẾ ĐỘ THÊM MỚI ---
        $sql = "INSERT INTO vouchers (code, discount_type, discount_value, expiry_date, usage_limit, is_active, vip_only) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdssii", $code, $discount_type, $discount_value, $expiry_date, $usage_limit, $is_active, $vip_only);
        if ($stmt->execute()) {
            $message = "Thêm mã giảm giá thành công!";
        } else {
            $message = "Lỗi: " . $stmt->error;
        }
    }
    $stmt->close();
}

// Xử lý Xóa voucher
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $voucher_id = intval($_GET['id']);
    $sql = "DELETE FROM vouchers WHERE voucher_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $voucher_id);
    if ($stmt->execute()) {
        $message = "Xóa mã giảm giá thành công.";
    } else {
        $message = "Lỗi khi xóa: " . $stmt->error;
    }
    header('Location: admin_vouchers.php?message=' . urlencode($message));
    exit;
}

// Lấy thông tin voucher cần sửa
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $voucher_id = intval($_GET['id']);
    $sql = "SELECT * FROM vouchers WHERE voucher_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $voucher_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_voucher = $result->fetch_assoc();
}

// Lấy danh sách tất cả vouchers để hiển thị
$vouchers = [];
$sql = "SELECT * FROM vouchers ORDER BY created_at DESC";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $vouchers[] = $row;
    }
}

if (isset($_GET['message'])) {
    $message = urldecode($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Mã giảm giá</title>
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
            <h2><?php echo $edit_voucher ? 'Sửa Mã giảm giá' : 'Quản lý Mã giảm giá'; ?></h2>

            <?php if (!empty($message)): ?>
                <div class="message-box <?php echo (strpos($message, 'thành công') !== false) ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="form-section">
                <h3><?php echo $edit_voucher ? 'Cập nhật thông tin' : 'Thêm Mã giảm giá mới'; ?></h3>
                <form action="admin_vouchers.php" method="POST">
                    <?php if ($edit_voucher): ?>
                        <input type="hidden" name="voucher_id" value="<?php echo $edit_voucher['voucher_id']; ?>">
                    <?php endif; ?>
                    
                    <label for="code">Mã Code (ví dụ: SALE10, VIPONLY)</label>
                    <input type="text" id="code" name="code" value="<?php echo htmlspecialchars($edit_voucher['code'] ?? ''); ?>" required>
                    
                    <label for="discount_type">Loại giảm giá</label>
                    <select id="discount_type" name="discount_type" required>
                        <option value="percentage" <?php echo (isset($edit_voucher) && $edit_voucher['discount_type'] == 'percentage') ? 'selected' : ''; ?>>Theo Phần trăm (%)</option>
                        <option value="fixed_amount" <?php echo (isset($edit_voucher) && $edit_voucher['discount_type'] == 'fixed_amount') ? 'selected' : ''; ?>>Số tiền cố định (VNĐ)</option>
                    </select>

                    <label for="discount_value">Giá trị giảm</label>
                    <input type="number" id="discount_value" name="discount_value" step="0.01" value="<?php echo htmlspecialchars($edit_voucher['discount_value'] ?? ''); ?>" required>
                    
                    <label for="expiry_date">Ngày hết hạn (để trống nếu không có)</label>
                    <input type="date" id="expiry_date" name="expiry_date" value="<?php echo htmlspecialchars($edit_voucher['expiry_date'] ?? ''); ?>">

                    <label for="usage_limit">Số lần sử dụng tối đa</label>
                    <input type="number" id="usage_limit" name="usage_limit" value="<?php echo htmlspecialchars($edit_voucher['usage_limit'] ?? '1'); ?>" required>
                    
                    <label>
                        <input type="checkbox" name="is_active" value="1" <?php echo (isset($edit_voucher) && $edit_voucher['is_active']) || !isset($edit_voucher) ? 'checked' : ''; ?>>
                        Kích hoạt
                    </label>

                    <label>
                        <input type="checkbox" name="vip_only" value="1" <?php echo (isset($edit_voucher) && $edit_voucher['vip_only']) ? 'checked' : ''; ?>>
                        <strong>Chỉ dành cho thành viên VIP</strong>
                    </label>
                    <button type="submit"><?php echo $edit_voucher ? 'Cập nhật' : 'Thêm mới'; ?></button>
                    <?php if ($edit_voucher): ?>
                        <a href="admin_vouchers.php" style="margin-left: 15px;">Hủy sửa</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <h3>Danh sách Mã giảm giá</h3>
            <table>
                <thead>
                    <tr>
                        <th>Mã Code</th>
                        <th>Loại</th>
                        <th>Giá trị</th>
                        <th>Đối tượng</th> <th>Hết hạn</th>
                        <th>Sử dụng</th>
                        <th>Trạng thái</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vouchers as $voucher): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($voucher['code']); ?></strong></td>
                        <td><?php echo ($voucher['discount_type'] == 'percentage') ? 'Phần trăm' : 'Tiền mặt'; ?></td>
                        <td><?php echo ($voucher['discount_type'] == 'percentage') ? $voucher['discount_value'] . '%' : number_format($voucher['discount_value'], 0, ',', '.') . ' VNĐ'; ?></td>
                        <td><?php echo $voucher['vip_only'] ? '<span style="color: #f39c12; font-weight: bold;">VIP</span>' : 'Mọi người'; ?></td>
                        <td><?php echo $voucher['expiry_date'] ? date('d/m/Y', strtotime($voucher['expiry_date'])) : 'Không hết hạn'; ?></td>
                        <td><?php echo $voucher['usage_count'] . ' / ' . $voucher['usage_limit']; ?></td>
                        <td><?php echo $voucher['is_active'] ? '<span style="color: green;">Hoạt động</span>' : '<span style="color: red;">Khóa</span>'; ?></td>
                        <td class="action-links">
                            <a href="admin_vouchers.php?action=edit&id=<?php echo $voucher['voucher_id']; ?>" class="edit-btn">Sửa</a>
                            <a href="admin_vouchers.php?action=delete&id=<?php echo $voucher['voucher_id']; ?>" class="delete-btn" onclick="return confirm('Bạn có chắc chắn muốn xóa mã này?');">Xóa</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>