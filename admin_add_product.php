<?php
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$categories = [];
$suppliers = []; 

// Lấy danh sách danh mục
$sql_categories = "SELECT category_id, name FROM categories ORDER BY name ASC";
$result_categories = $conn->query($sql_categories);
if ($result_categories->num_rows > 0) {
    while($row = $result_categories->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Lấy danh sách nhà cung cấp
$sql_suppliers = "SELECT supplier_id, name FROM suppliers ORDER BY name ASC";
$result_suppliers = $conn->query($sql_suppliers);
if ($result_suppliers->num_rows > 0) {
    while($row = $result_suppliers->fetch_assoc()) {
        $suppliers[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $vip_price = !empty($_POST['vip_price']) ? $_POST['vip_price'] : NULL; // Lấy giá VIP
    $stock_quantity = $_POST['stock_quantity'];
    $category_id = intval($_POST['category_id']);
    $supplier_id = !empty($_POST['supplier_id']) ? intval($_POST['supplier_id']) : NULL;
    $discount_percentage = isset($_POST['discount_percentage']) ? intval($_POST['discount_percentage']) : 0;
    
    $image_url = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $image_name = uniqid() . '-' . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $image_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $image_url = $target_file;
        }
    }
    
    // Cập nhật câu lệnh SQL để thêm vip_price
    $sql = "INSERT INTO products (name, description, price, vip_price, stock_quantity, image_url, category_id, discount_percentage, supplier_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssddisiis", $name, $description, $price, $vip_price, $stock_quantity, $image_url, $category_id, $discount_percentage, $supplier_id);

    if ($stmt->execute()) {
        $message = "Sản phẩm đã được thêm thành công!";
    } else {
        $message = "Lỗi khi thêm sản phẩm: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm sản phẩm mới</title>
   <link rel="stylesheet" href="admin_style.css">
</head>
<body>
    <div class="container" style="max-width: 700px; margin: 30px auto;">
        <h2>Thêm sản phẩm mới</h2>
        <?php if ($message): ?>
            <p class="message-box <?php echo (strpos($message, 'thành công') !== false) ? 'success' : 'error'; ?>"><?php echo $message; ?></p>
        <?php endif; ?>
        <form action="admin_add_product.php" method="post" enctype="multipart/form-data">
            <label for="name">Tên sản phẩm:</label>
            <input type="text" id="name" name="name" required>
            
            <label for="description">Mô tả:</label>
            <textarea id="description" name="description" rows="4"></textarea>
            
            <label for="price">Giá gốc:</label>
            <input type="number" id="price" name="price" step="0.01" required>
            
            <label for="vip_price">Giá cho VIP (để trống nếu không có):</label>
            <input type="number" id="vip_price" name="vip_price" step="0.01" placeholder="Giá ưu đãi dành riêng cho thành viên VIP">
            <label for="stock_quantity">Số lượng tồn kho:</label>
            <input type="number" id="stock_quantity" name="stock_quantity" required>
            
            <label for="category_id">Danh mục (Thương hiệu):</label>
            <select id="category_id" name="category_id" required>
                <option value="">-- Chọn danh mục --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['category_id']; ?>">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <label for="supplier_id">Nhà cung cấp:</label>
            <select id="supplier_id" name="supplier_id">
                <option value="">-- Không chọn --</option>
                <?php foreach ($suppliers as $supplier): ?>
                    <option value="<?php echo $supplier['supplier_id']; ?>">
                        <?php echo htmlspecialchars($supplier['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <label for="discount_percentage">Giảm giá (%):</label>
            <input type="number" id="discount_percentage" name="discount_percentage" placeholder="Nhập 0 nếu không giảm giá" min="0" max="100">
            
            <label for="image">Hình ảnh:</label>
            <input type="file" id="image" name="image">
            
            <button type="submit">Thêm sản phẩm</button>
        </form>
        <a href="admin_products.php" class="back-link" style="display: block; text-align: center; margin-top: 20px;">Quay lại danh sách sản phẩm</a>
    </div>
</body>
</html>