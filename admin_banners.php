<?php
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$edit_banner = null;

// Xử lý Thêm/Sửa banner
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $display_order = intval($_POST['display_order']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Logic xử lý link mới
    $link_type = $_POST['link_type'];
    $link_id = ($link_type == 'product' || $link_type == 'category') && !empty($_POST['link_id']) ? intval($_POST['link_id']) : NULL;
    $link_url = ($link_type == 'custom') ? trim($_POST['link_url']) : NULL;

    // Xử lý upload ảnh
    $image_url = $_POST['old_image_url'] ?? null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $upload_dir = 'uploads/banners/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $image_name = uniqid() . '-' . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $image_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            if ($image_url && file_exists($image_url)) {
                unlink($image_url);
            }
            $image_url = $target_file;
        }
    }

    if (isset($_POST['banner_id']) && !empty($_POST['banner_id'])) {
        // CHẾ ĐỘ SỬA
        $banner_id = intval($_POST['banner_id']);
        $sql = "UPDATE banners SET image_url = ?, link_url = ?, title = ?, display_order = ?, is_active = ?, link_type = ?, link_id = ? WHERE banner_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssiiisi", $image_url, $link_url, $title, $display_order, $is_active, $link_type, $link_id, $banner_id);
        if ($stmt->execute()) {
            $message = "Cập nhật banner thành công!";
        } else {
            $message = "Lỗi: " . $stmt->error;
        }
    } else {
        // CHẾ ĐỘ THÊM MỚI
        if (empty($image_url)) {
            $message = "Lỗi: Vui lòng chọn hình ảnh cho banner.";
        } else {
            $sql = "INSERT INTO banners (image_url, link_url, title, display_order, is_active, link_type, link_id) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssiiis", $image_url, $link_url, $title, $display_order, $is_active, $link_type, $link_id);
            if ($stmt->execute()) {
                $message = "Thêm banner mới thành công!";
            } else {
                $message = "Lỗi: " . $stmt->error;
            }
        }
    }
    if (isset($stmt)) $stmt->close();
}

// Xử lý Xóa banner
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $banner_id = intval($_GET['id']);
    $sql_img = "SELECT image_url FROM banners WHERE banner_id = ?";
    $stmt_img = $conn->prepare($sql_img);
    $stmt_img->bind_param("i", $banner_id);
    $stmt_img->execute();
    $result_img = $stmt_img->get_result();
    if($result_img->num_rows > 0) {
        $img_to_delete = $result_img->fetch_assoc()['image_url'];
    } else {
        $img_to_delete = null;
    }

    $sql = "DELETE FROM banners WHERE banner_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $banner_id);
    if ($stmt->execute()) {
        if ($img_to_delete && file_exists($img_to_delete)) {
            unlink($img_to_delete);
        }
        $message = "Xóa banner thành công.";
    } else {
        $message = "Lỗi khi xóa: " . $stmt->error;
    }
    header('Location: admin_banners.php?message=' . urlencode($message));
    exit;
}

// Lấy thông tin banner cần sửa
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $banner_id = intval($_GET['id']);
    $sql = "SELECT * FROM banners WHERE banner_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $banner_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_banner = $result->fetch_assoc();
}

// Lấy danh sách tất cả banners để hiển thị
$banners = [];
$sql_get = "SELECT * FROM banners ORDER BY display_order ASC";
$result = $conn->query($sql_get);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $banners[] = $row;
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
    <title>Quản lý Banner</title>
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
            <h2><?php echo $edit_banner ? 'Sửa Banner' : 'Quản lý Banner'; ?></h2>

            <?php if (!empty($message)): ?>
                <div class="message-box <?php echo (strpos($message, 'thành công') !== false) ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="form-section">
                <h3><?php echo $edit_banner ? 'Cập nhật thông tin banner' : 'Thêm Banner mới'; ?></h3>
                <form action="admin_banners.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="banner_id" value="<?php echo $edit_banner['banner_id'] ?? ''; ?>">
                    <input type="hidden" name="old_image_url" value="<?php echo htmlspecialchars($edit_banner['image_url'] ?? ''); ?>">
                    
                    <label for="title">Tiêu đề (dùng cho SEO)</label>
                    <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($edit_banner['title'] ?? ''); ?>">

                    <label for="link_type">Loại liên kết</label>
                    <select id="link_type" name="link_type" onchange="toggleLinkInputs()">
                        <option value="none" <?php echo (isset($edit_banner) && $edit_banner['link_type'] == 'none') ? 'selected' : ''; ?>>Không có link</option>
                        <option value="product" <?php echo (isset($edit_banner) && $edit_banner['link_type'] == 'product') ? 'selected' : ''; ?>>Link tới Sản phẩm</option>
                        <option value="category" <?php echo (isset($edit_banner) && $edit_banner['link_type'] == 'category') ? 'selected' : ''; ?>>Link tới Danh mục</option>
                        <option value="custom" <?php echo (isset($edit_banner) && $edit_banner['link_type'] == 'custom') ? 'selected' : ''; ?>>Link tùy chỉnh (ví dụ: sale.php)</option>
                    </select>

                    <div id="link-id-wrapper" style="display:none;">
                        <label for="link_id">ID của Sản phẩm / Danh mục</label>
                        <input type="number" id="link_id" name="link_id" placeholder="Nhập ID vào đây..." value="<?php echo htmlspecialchars($edit_banner['link_id'] ?? ''); ?>">
                    </div>

                    <div id="link-url-wrapper" style="display:none;">
                        <label for="link_url">Đường dẫn tùy chỉnh</label>
                        <input type="text" id="link_url" name="link_url" placeholder="ví dụ: sale.php" value="<?php echo htmlspecialchars($edit_banner['link_url'] ?? ''); ?>">
                    </div>
                    
                    <label for="image">Hình ảnh Banner (tỷ lệ 16:9)</label>
                    <?php if (isset($edit_banner['image_url'])): ?>
                        <img src="<?php echo htmlspecialchars($edit_banner['image_url']); ?>" alt="Banner hiện tại" style="max-width: 200px; display: block; margin-bottom: 10px;">
                    <?php endif; ?>
                    <input type="file" id="image" name="image" <?php echo !$edit_banner ? 'required' : ''; ?>>
                    
                    <label for="display_order">Thứ tự hiển thị</label>
                    <input type="number" id="display_order" name="display_order" value="<?php echo htmlspecialchars($edit_banner['display_order'] ?? '0'); ?>">
                    
                    <label>
                        <input type="checkbox" name="is_active" value="1" <?php echo (isset($edit_banner) && $edit_banner['is_active']) || !isset($edit_banner) ? 'checked' : ''; ?>>
                        Kích hoạt
                    </label>
                    
                    <button type="submit"><?php echo $edit_banner ? 'Cập nhật' : 'Thêm mới'; ?></button>
                    <?php if ($edit_banner): ?>
                        <a href="admin_banners.php" style="margin-left: 15px;">Hủy sửa</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <h3>Danh sách Banner hiện có</h3>
            <table>
                <thead>
                    <tr>
                        <th>Hình ảnh</th>
                        <th>Tiêu đề</th>
                        <th>Đường dẫn</th>
                        <th>Thứ tự</th>
                        <th>Trạng thái</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($banners as $banner): ?>
                    <tr>
                        <td><img src="<?php echo htmlspecialchars($banner['image_url']); ?>" alt="<?php echo htmlspecialchars($banner['title']); ?>" style="width: 150px; border-radius: 5px;"></td>
                        <td><?php echo htmlspecialchars($banner['title']); ?></td>
                        <td>
                            <?php 
                                $display_link = 'Không có';
                                switch ($banner['link_type']) {
                                    case 'product': $display_link = 'Sản phẩm ID: ' . $banner['link_id']; break;
                                    case 'category': $display_link = 'Danh mục ID: ' . $banner['link_id']; break;
                                    case 'custom': $display_link = $banner['link_url']; break;
                                }
                                echo htmlspecialchars($display_link);
                            ?>
                        </td>
                        <td><?php echo $banner['display_order']; ?></td>
                        <td><?php echo $banner['is_active'] ? '<span style="color: green;">Hoạt động</span>' : '<span style="color: red;">Khóa</span>'; ?></td>
                        <td class="action-links">
                            <a href="admin_banners.php?action=edit&id=<?php echo $banner['banner_id']; ?>" class="edit-btn">Sửa</a>
                            <a href="admin_banners.php?action=delete&id=<?php echo $banner['banner_id']; ?>" class="delete-btn" onclick="return confirm('Bạn có chắc chắn muốn xóa banner này?');">Xóa</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function toggleLinkInputs() {
            const linkType = document.getElementById('link_type').value;
            const idWrapper = document.getElementById('link-id-wrapper');
            const urlWrapper = document.getElementById('link-url-wrapper');

            idWrapper.style.display = 'none';
            urlWrapper.style.display = 'none';

            if (linkType === 'product' || linkType === 'category') {
                idWrapper.style.display = 'block';
            } else if (linkType === 'custom') {
                urlWrapper.style.display = 'block';
            }
        }
        document.addEventListener('DOMContentLoaded', toggleLinkInputs);
    </script>
</body>
</html>