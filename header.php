<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once 'db_connect.php';

// --- PHẦN LẤY DỮ LIỆU ---

$is_logged_in = isset($_SESSION['user_id']);
$first_name = $_SESSION['first_name'] ?? '';
$user_type = $_SESSION['user_type'] ?? 'regular'; // Lấy user_type từ session

// Lấy các cài đặt giao diện
$settings = [];
$sql_settings = "SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('logo_url', 'welcome_text', 'search_bar_enabled')";
$result_settings = $conn->query($sql_settings);
if ($result_settings) {
    while ($row = $result_settings->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}
$logo_url = htmlspecialchars($settings['logo_url'] ?? 'uploads/logo_default.png');
$welcome_text = htmlspecialchars($settings['welcome_text'] ?? 'Chào,');
$search_bar_enabled = ($settings['search_bar_enabled'] ?? '1') === '1';

// Lấy các mục trên thanh điều hướng (Navbar)
$navbar_items = [];
$sql_navbar = "SELECT item_text, item_url FROM navbar_items ORDER BY item_order ASC";
$result_navbar = $conn->query($sql_navbar);
if ($result_navbar) {
    while ($row = $result_navbar->fetch_assoc()) {
        $navbar_items[] = $row;
    }
}

// Lấy danh sách thương hiệu
$categories = [];
$sql_categories = "SELECT category_id, name FROM categories ORDER BY name ASC";
$result_categories = $conn->query($sql_categories);
if ($result_categories) {
    while($row = $result_categories->fetch_assoc()) {
        $categories[] = $row;
    }
}

// --- PHẦN XỬ LÝ GOM NHÓM MENU ---
$sanPhamItems = [];
$taiKhoanItems = [];
$otherItems = [];
$sanPhamKeywords = ['sale', 'khuyến mãi', 'bán chạy', 'sản phẩm sale', 'sản phẩm bán chạy'];
$taiKhoanKeywords = ['hồ sơ', 'đơn hàng', 'đơn hàng của tôi', 'tài khoản của tôi', 'thông tin cá nhân'];

foreach ($navbar_items as $item) {
    $itemNameLower = strtolower(trim($item['item_text']));
    
    if (in_array($itemNameLower, $sanPhamKeywords)) {
        $sanPhamItems[] = $item;
    } elseif (in_array($itemNameLower, $taiKhoanKeywords)) {
        $taiKhoanItems[] = $item;
    } else {
        $otherItems[] = $item;
    }
}
?>

<link rel="stylesheet" href="User.css">

<header class="navbar">
    <div class="logo-container">
        <a href="HomeUser.php"><img src="<?php echo $logo_url; ?>" alt="Logo" class="logo"></a>
    </div>

    <nav>
        <ul class="nav-links">
            <?php foreach ($otherItems as $item):
                $itemNameLower = strtolower(trim($item['item_text']));
                if ($itemNameLower === 'thương hiệu'): ?>
                    <li class="dropdown">
                        <a href="#" class="dropbtn">Thương hiệu</a>
                        <div class="dropdown-content">
                            <?php foreach ($categories as $category): ?>
                                <a href="category.php?id=<?php echo $category['category_id']; ?>"><?php echo htmlspecialchars($category['name']); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </li>
                <?php else: ?>
                    <li><a href="<?php echo htmlspecialchars($item['item_url']); ?>"><?php echo htmlspecialchars($item['item_text']); ?></a></li>
                <?php endif;
            endforeach; ?>

            <?php if (!empty($sanPhamItems)): ?>
                <li class="dropdown">
                    <a href="#" class="dropbtn">Sản Phẩm</a>
                    <div class="dropdown-content">
                        <?php foreach ($sanPhamItems as $subItem): ?>
                            <a href="<?php echo htmlspecialchars($subItem['item_url']); ?>"><?php echo htmlspecialchars($subItem['item_text']); ?></a>
                        <?php endforeach; ?>
                    </div>
                </li>
            <?php endif; ?>

            <?php if ($is_logged_in && !empty($taiKhoanItems)): ?>
                <li class="dropdown">
                    <a href="#" class="dropbtn">Tài Khoản</a>
                    <div class="dropdown-content">
                        <?php foreach ($taiKhoanItems as $subItem): ?>
                            <a href="<?php echo htmlspecialchars($subItem['item_url']); ?>"><?php echo htmlspecialchars($subItem['item_text']); ?></a>
                        <?php endforeach; ?>
                    </div>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
    
    <?php if ($search_bar_enabled): ?>
    <div class="search-bar">
        <form action="search.php" method="get">
            <input type="text" name="query" placeholder="Tìm kiếm sản phẩm..." required>
            <button type="submit">Tìm</button>
        </form>
    </div>
    <?php endif; ?>
    
    <div class="user-info">
        <?php if ($is_logged_in): ?>
            <span>
                <?php echo $welcome_text; ?> 
                <strong>
                    <?php 
                    // === THÊM HUY HIỆU VIP VÀO ĐÂY ===
                    if ($user_type === 'vip') {
                        echo '👑 '; 
                    }
                    echo htmlspecialchars($first_name); 
                    ?>
                </strong>
            </span>
            <a href="cart.php">Giỏ hàng</a>
            <a href="logout.php">Đăng xuất</a>
        <?php else: ?>
            <a href="login.php">Đăng nhập</a> | <a href="register.php">Đăng ký</a>
        <?php endif; ?>
    </div>
</header>