<?php
require_once 'db_connect.php';

// Bắt đầu session nếu chưa có
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$settings = [];
$navbar_items = [];
$price_ranges = []; 

// Lấy tất cả cài đặt từ CSDL
$sql_settings = "SELECT setting_key, setting_value FROM settings";
$result_settings = $conn->query($sql_settings);
while ($row = $result_settings->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Gán các giá trị cài đặt vào biến để sử dụng
$background_url = htmlspecialchars($settings['background_image_url'] ?? '');
$logo_url = htmlspecialchars($settings['logo_url'] ?? '');
$welcome_text = htmlspecialchars($settings['welcome_text'] ?? 'Chào,');
$footer_info = [
    'footer_address' => $settings['footer_address'] ?? '',
    'footer_phone' => $settings['footer_phone'] ?? '',
    'footer_text' => $settings['footer_text'] ?? ''
];
$products_per_row = htmlspecialchars($settings['products_per_row'] ?? 4);
$qr_code_url = htmlspecialchars($settings['qr_code_url'] ?? '');
$search_bar_enabled = htmlspecialchars($settings['search_bar_enabled'] ?? '1'); // Lấy cài đặt thanh tìm kiếm

// Xử lý khi có yêu cầu POST (lưu cài đặt)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $has_error = false;
    
    // Xử lý upload logo
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $image_name = uniqid() . '-' . basename($_FILES['logo']['name']);
        $target_file = $upload_dir . $image_name;
        
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_file)) {
            $sql_update = "INSERT INTO settings (setting_key, setting_value) VALUES ('logo_url', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
            $stmt = $conn->prepare($sql_update);
            $stmt->bind_param("s", $target_file);
            $stmt->execute();
            $stmt->close();
            $message = "Logo đã được cập nhật thành công!";
        } else {
            $message = "Lỗi khi tải logo lên.";
            $has_error = true;
        }
    }
    
    // Xử lý upload ảnh nền
    if (isset($_FILES['background_image']) && $_FILES['background_image']['error'] == 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $image_name = uniqid() . '-' . basename($_FILES['background_image']['name']);
        $target_file = $upload_dir . $image_name;
        
        if (move_uploaded_file($_FILES['background_image']['tmp_name'], $target_file)) {
            $sql_update = "INSERT INTO settings (setting_key, setting_value) VALUES ('background_image_url', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
            $stmt = $conn->prepare($sql_update);
            $stmt->bind_param("s", $target_file);
            $stmt->execute();
            $stmt->close();
            $message = "Ảnh nền đã được cập nhật thành công!";
        } else {
            $message = "Lỗi khi tải ảnh lên.";
            $has_error = true;
        }
    }

    // Xử lý upload mã QR
    if (isset($_FILES['qr_code']) && $_FILES['qr_code']['error'] == 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $image_name = uniqid() . '-' . basename($_FILES['qr_code']['name']);
        $target_file = $upload_dir . $image_name;
        
        if (move_uploaded_file($_FILES['qr_code']['tmp_name'], $target_file)) {
            $sql_update = "INSERT INTO settings (setting_key, setting_value) VALUES ('qr_code_url', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
            $stmt = $conn->prepare($sql_update);
            $stmt->bind_param("s", $target_file);
            $stmt->execute();
            $stmt->close();
            $message = "Ảnh mã QR đã được cập nhật thành công!";
        } else {
            $message = "Lỗi khi tải ảnh lên.";
            $has_error = true;
        }
    }

    // Cập nhật lời chào
    if (isset($_POST['update_welcome_text'])) {
        $welcome_text = trim($_POST['welcome_text']);
        $sql_update = "INSERT INTO settings (setting_key, setting_value) VALUES ('welcome_text', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
        $stmt = $conn->prepare($sql_update);
        $stmt->bind_param("s", $welcome_text);
        if ($stmt->execute()) {
            $message = "Lời chào đã được cập nhật thành công!";
        } else {
            $message = "Lỗi khi cập nhật lời chào.";
            $has_error = true;
        }
        $stmt->close();
    }

    // Cập nhật thông tin chân trang
    if (isset($_POST['update_footer'])) {
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('footer_address', '".$conn->real_escape_string($_POST['footer_address'])."') ON DUPLICATE KEY UPDATE setting_value = '".$conn->real_escape_string($_POST['footer_address'])."'");
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('footer_phone', '".$conn->real_escape_string($_POST['footer_phone'])."') ON DUPLICATE KEY UPDATE setting_value = '".$conn->real_escape_string($_POST['footer_phone'])."'");
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('footer_text', '".$conn->real_escape_string($_POST['footer_text'])."') ON DUPLICATE KEY UPDATE setting_value = '".$conn->real_escape_string($_POST['footer_text'])."'");
        $message = "Thông tin chân trang đã được cập nhật thành công!";
    }

    // Cập nhật bố cục sản phẩm
    if (isset($_POST['update_layout'])) {
        $cols = intval($_POST['products_per_row']);
        if ($cols > 0 && $cols <= 6) {
            $sql_layout = "INSERT INTO settings (setting_key, setting_value) VALUES ('products_per_row', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
            $stmt_layout = $conn->prepare($sql_layout);
            $stmt_layout->bind_param("i", $cols);
            if ($stmt_layout->execute()) {
                $message = "Bố cục sản phẩm đã được cập nhật thành công!";
            } else {
                $message = "Lỗi khi cập nhật bố cục.";
                $has_error = true;
            }
            $stmt_layout->close();
        } else {
            $message = "Số cột phải từ 1 đến 6.";
            $has_error = true;
        }
    }

    // Cập nhật cài đặt thanh tìm kiếm
    if (isset($_POST['update_search_bar'])) {
        $is_enabled = intval($_POST['search_bar_enabled']); // Lấy giá trị 0 hoặc 1
        $sql_update = "INSERT INTO settings (setting_key, setting_value) VALUES ('search_bar_enabled', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
        $stmt = $conn->prepare($sql_update);
        $stmt->bind_param("s", $is_enabled);
        if ($stmt->execute()) {
            $message = "Cài đặt thanh tìm kiếm đã được cập nhật thành công!";
        } else {
            $message = "Lỗi khi cập nhật cài đặt.";
            $has_error = true;
        }
        $stmt->close();
    }

    // Thêm mục vào navbar
    if (isset($_POST['add_navbar_item'])) {
        $text = trim($_POST['item_text']);
        $url = trim($_POST['item_url']);
        $order = intval($_POST['item_order']);
        $sql_insert = "INSERT INTO navbar_items (item_text, item_url, item_order) VALUES (?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("ssi", $text, $url, $order);
        if ($stmt_insert->execute()) {
            $message = "Mục navbar đã được thêm thành công!";
        } else {
            $message = "Lỗi khi thêm mục navbar.";
            $has_error = true;
        }
        $stmt_insert->close();
    }

    // Sửa mục navbar
    if (isset($_POST['edit_navbar_item'])) {
        $id = intval($_POST['item_id']);
        $text = trim($_POST['item_text']);
        $url = trim($_POST['item_url']);
        $order = intval($_POST['item_order']);
        $sql_update_nav = "UPDATE navbar_items SET item_text = ?, item_url = ?, item_order = ? WHERE item_id = ?";
        $stmt_update_nav = $conn->prepare($sql_update_nav);
        $stmt_update_nav->bind_param("ssii", $text, $url, $order, $id);
        if ($stmt_update_nav->execute()) {
            $message = "Mục navbar đã được cập nhật thành công!";
        } else {
            $message = "Lỗi khi cập nhật mục navbar.";
            $has_error = true;
        }
        $stmt_update_nav->close();
    }
    
    // Thêm khoảng giá
    if (isset($_POST['add_price_range'])) {
        $label = trim($_POST['range_label']);
        $min = floatval($_POST['min_price']);
        $max = floatval($_POST['max_price']);
        $order = intval($_POST['range_order']);
        $sql_insert = "INSERT INTO price_ranges (range_label, min_price, max_price, range_order) VALUES (?, ?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("sddi", $label, $min, $max, $order);
        if ($stmt_insert->execute()) {
            $message = "Khoảng giá đã được thêm thành công!";
        } else {
            $message = "Lỗi khi thêm khoảng giá.";
            $has_error = true;
        }
        $stmt_insert->close();
    }
    
    if (!$has_error && !empty($message)) {
        header('Location: admin_settings.php?message=' . urlencode($message));
        exit;
    }
}

// Xử lý các hành động GET (xóa)
if (isset($_GET['action'])) {
    // Xóa mục navbar
    if ($_GET['action'] == 'delete_navbar_item' && isset($_GET['id'])) {
        $item_id = intval($_GET['id']);
        $sql = "DELETE FROM navbar_items WHERE item_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $item_id);
        if ($stmt->execute()) {
            $message = "Mục navbar đã được xóa thành công.";
        } else {
            $message = "Lỗi khi xóa mục navbar.";
        }
        $stmt->close();
        header('Location: admin_settings.php?message=' . urlencode($message));
        exit;
    }
    
    // Xóa khoảng giá
    if ($_GET['action'] == 'delete_price_range' && isset($_GET['id'])) {
        $range_id = intval($_GET['id']);
        $sql = "DELETE FROM price_ranges WHERE range_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $range_id);
        if ($stmt->execute()) {
            $message = "Khoảng giá đã được xóa thành công.";
        } else {
            $message = "Lỗi khi xóa khoảng giá.";
        }
        $stmt->close();
        header('Location: admin_settings.php?message=' . urlencode($message));
        exit;
    }
}


// Lấy dữ liệu navbar để hiển thị
$sql_navbar = "SELECT * FROM navbar_items ORDER BY item_order ASC";
$result_navbar = $conn->query($sql_navbar);
while ($row = $result_navbar->fetch_assoc()) {
    $navbar_items[] = $row;
}

// Lấy dữ liệu các khoảng giá để hiển thị
$sql_ranges = "SELECT * FROM price_ranges ORDER BY range_order ASC";
$result_ranges = $conn->query($sql_ranges);
while($row = $result_ranges->fetch_assoc()) {
    $price_ranges[] = $row;
}

if(isset($_GET['message'])) {
    $message = urldecode($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Giao diện</title>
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
            <h2>Quản lý Giao diện và Cài đặt</h2>

            <?php if ($message): ?>
                <p class="message-box <?php echo (strpos($message, 'thành công') !== false) ? 'success' : 'error'; ?>"><?php echo htmlspecialchars($message); ?></p>
            <?php endif; ?>

            <div class="form-section">
                <h3>Quản lý Logo</h3>
                <form action="admin_settings.php" method="post" enctype="multipart/form-data">
                    <label for="logo_image">Chọn logo mới:</label>
                    <input type="file" id="logo_image" name="logo" accept="image/*">
                    <button type="submit">Cập nhật Logo</button>
                </form>
                <?php if ($logo_url): ?>
                    <h4>Logo hiện tại:</h4>
                    <img src="<?php echo $logo_url; ?>" alt="Logo hiện tại" class="logo-preview" style="max-height: 50px;">
                <?php endif; ?>
            </div>

            <div class="form-section">
                <h3>Quản lý Mã QR</h3>
                <form action="admin_settings.php" method="post" enctype="multipart/form-data">
                    <label for="qr_code_image">Chọn ảnh Mã QR:</label>
                    <input type="file" id="qr_code_image" name="qr_code" accept="image/*">
                    <button type="submit">Cập nhật Mã QR</button>
                </form>
                <?php if ($qr_code_url): ?>
                    <h4>Mã QR hiện tại:</h4>
                    <img src="<?php echo $qr_code_url; ?>" alt="Mã QR" class="qr-preview" style="max-width: 150px;">
                <?php endif; ?>
            </div>

            <div class="form-section">
                <h3>Ảnh nền (Trang Login)</h3>
                <form action="admin_settings.php" method="post" enctype="multipart/form-data">
                    <label for="background_image">Chọn ảnh nền mới:</label>
                    <input type="file" id="background_image" name="background_image" accept="image/*">
                    <button type="submit">Cập nhật ảnh nền</button>
                </form>
                <?php if ($background_url): ?>
                    <h4>Ảnh nền hiện tại:</h4>
                    <img src="<?php echo $background_url; ?>" alt="Ảnh nền hiện tại" style="max-width: 100%; height: auto; border: 1px solid #ccc; border-radius: 8px;">
                <?php endif; ?>
            </div>
            
            <div class="form-section">
                <h3>Thanh tìm kiếm (User)</h3>
                <form action="admin_settings.php" method="post">
                    <label for="search_bar_enabled">Trạng thái thanh tìm kiếm:</label>
                    <select id="search_bar_enabled" name="search_bar_enabled">
                        <option value="1" <?php echo ($search_bar_enabled == '1') ? 'selected' : ''; ?>>Bật</option>
                        <option value="0" <?php echo ($search_bar_enabled == '0') ? 'selected' : ''; ?>>Tắt</option>
                    </select>
                    <button type="submit" name="update_search_bar">Cập nhật</button>
                </form>
            </div>

            <div class="form-section">
                <h3>Bố cục Sản phẩm</h3>
                <form action="admin_settings.php" method="post">
                    <label for="products_per_row">Số sản phẩm trên một dòng:</label>
                    <input type="number" id="products_per_row" name="products_per_row" value="<?php echo htmlspecialchars($products_per_row); ?>" min="1" max="6" required>
                    <button type="submit" name="update_layout">Cập nhật bố cục</button>
                </form>
            </div>

            <div class="form-section">
                <h3>Quản lý Khoảng giá (Bộ lọc)</h3>
                <form action="admin_settings.php" method="post">
                    <label for="range_label">Tên hiển thị (ví dụ: Dưới 1 triệu):</label>
                    <input type="text" id="range_label" name="range_label" required>
                    <label for="min_price">Giá tối thiểu (VNĐ):</label>
                    <input type="number" id="min_price" name="min_price" value="0">
                    <label for="max_price">Giá tối đa (VNĐ):</label>
                    <input type="number" id="max_price" name="max_price" value="0">
                    <label for="range_order">Thứ tự hiển thị:</label>
                    <input type="number" id="range_order" name="range_order" value="0">
                    <button type="submit" name="add_price_range">Thêm khoảng giá</button>
                </form>
                <br>
                <h4>Các khoảng giá hiện có:</h4>
                <table>
                    <thead>
                        <tr>
                            <th>Tên</th>
                            <th>Khoảng giá</th>
                            <th>Thứ tự</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($price_ranges)): ?>
                            <?php foreach ($price_ranges as $range): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($range['range_label']); ?></td>
                                <td><?php echo number_format($range['min_price'], 0, ',', '.'); ?> - <?php echo number_format($range['max_price'], 0, ',', '.'); ?> VNĐ</td>
                                <td><?php echo $range['range_order']; ?></td>
                                <td>
                                    <a href="?action=delete_price_range&id=<?php echo $range['range_id']; ?>" onclick="return confirm('Bạn có chắc chắn muốn xóa khoảng giá này?');">Xóa</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4">Chưa có khoảng giá nào được thiết lập.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="form-section">
                <h3>Lời chào (Header)</h3>
                <form action="admin_settings.php" method="post">
                    <label for="welcome_text">Nội dung lời chào:</label>
                    <input type="text" id="welcome_text" name="welcome_text" value="<?php echo htmlspecialchars($welcome_text); ?>">
                    <button type="submit" name="update_welcome_text">Cập nhật lời chào</button>
                </form>
            </div>

            <div class="form-section">
                <h3>Quản lý Thanh điều hướng (Navbar)</h3>
                <h4>Thêm mục mới:</h4>
                <form action="admin_settings.php" method="post">
                    <label for="item_text">Tên liên kết:</label>
                    <input type="text" id="item_text" name="item_text" required>
                    <label for="item_url">Đường dẫn (ví dụ: HomeUser.php):</label>
                    <input type="text" id="item_url" name="item_url" required>
                    <label for="item_order">Thứ tự hiển thị:</label>
                    <input type="number" id="item_order" name="item_order" value="0">
                    <button type="submit" name="add_navbar_item">Thêm mục mới</button>
                </form>
                <br>
                <h4>Sửa/Xóa các mục hiện có:</h4>
                <table>
                    <thead>
                        <tr>
                            <th>Tên</th>
                            <th>Đường dẫn</th>
                            <th>Thứ tự</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($navbar_items)): ?>
                            <?php foreach ($navbar_items as $item): ?>
                            <tr>
                                <form action="admin_settings.php" method="post">
                                    <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                                    <td><input type="text" name="item_text" value="<?php echo htmlspecialchars($item['item_text']); ?>"></td>
                                    <td><input type="text" name="item_url" value="<?php echo htmlspecialchars($item['item_url']); ?>"></td>
                                    <td><input type="number" name="item_order" value="<?php echo $item['item_order']; ?>" style="width:70px;"></td>
                                    <td>
                                        <button type="submit" name="edit_navbar_item">Lưu</button>
                                        <a href="?action=delete_navbar_item&id=<?php echo $item['item_id']; ?>" onclick="return confirm('Bạn có chắc chắn muốn xóa mục này?');">Xóa</a>
                                    </td>
                                </form>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4">Chưa có mục nào trong thanh điều hướng.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="form-section">
                <h3>Thông tin Chân trang (Footer)</h3>
                <form action="admin_settings.php" method="post">
                    <label for="footer_text">Nội dung Chân trang:</label>
                    <textarea id="footer_text" name="footer_text" rows="3"><?php echo htmlspecialchars($footer_info['footer_text'] ?? ''); ?></textarea>
                    <label for="footer_address">Địa chỉ:</label>
                    <input type="text" id="footer_address" name="footer_address" value="<?php echo htmlspecialchars($footer_info['footer_address'] ?? ''); ?>">
                    <label for="footer_phone">Số điện thoại:</label>
                    <input type="text" id="footer_phone" name="footer_phone" value="<?php echo htmlspecialchars($footer_info['footer_phone'] ?? ''); ?>">
                    <button type="submit" name="update_footer">Cập nhật Chân trang</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>