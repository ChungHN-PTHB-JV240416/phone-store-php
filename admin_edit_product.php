<?php
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$product = null;
$message = '';
$categories = [];
$suppliers = [];

// Lấy danh sách danh mục và nhà cung cấp
$sql_categories = "SELECT category_id, name FROM categories ORDER BY name ASC";
$result_categories = $conn->query($sql_categories);
if ($result_categories->num_rows > 0) while($row = $result_categories->fetch_assoc()) $categories[] = $row;

$sql_suppliers = "SELECT supplier_id, name FROM suppliers ORDER BY name ASC";
$result_suppliers = $conn->query($sql_suppliers);
if ($result_suppliers->num_rows > 0) while($row = $result_suppliers->fetch_assoc()) $suppliers[] = $row;

// Lấy thông tin sản phẩm cần sửa
if (isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    $sql = "SELECT * FROM products WHERE product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
    } else {
        $message = "Sản phẩm không tồn tại.";
    }
    $stmt->close();
}

// Xử lý khi form được gửi đi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $vip_price = !empty($_POST['vip_price']) ? $_POST['vip_price'] : NULL; // Lấy giá VIP
    $stock_quantity = $_POST['stock_quantity'];
    $category_id = intval($_POST['category_id']);
    $supplier_id = !empty($_POST['supplier_id']) ? intval($_POST['supplier_id']) : NULL;
    $discount_percentage = isset($_POST['discount_percentage']) && $_POST['discount_percentage'] !== '' ? intval($_POST['discount_percentage']) : 0;
    
    $old_image_url = $_POST['old_image_url'];
    $image_url = $old_image_url;

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $upload_dir = 'uploads/';
        $image_name = uniqid() . '-' . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $image_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $image_url = $target_file;
            if ($old_image_url && file_exists($old_image_url)) unlink($old_image_url);
        }
    }

    // Cập nhật câu lệnh SQL để thêm vip_price
    $sql = "UPDATE products SET name = ?, description = ?, price = ?, vip_price = ?, stock_quantity = ?, image_url = ?, category_id = ?, discount_percentage = ?, supplier_id = ? WHERE product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssddisiisi", $name, $description, $price, $vip_price, $stock_quantity, $image_url, $category_id, $discount_percentage, $supplier_id, $product_id);

    if ($stmt->execute()) {
        header('Location: admin_products.php');
        exit;
    } else {
        $message = "Lỗi khi cập nhật sản phẩm: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa sản phẩm</title>
    <link rel="stylesheet" href="admin_style.css">
</head>
<body>
    <div class="container" style="max-width: 700px; margin: 30px auto;">
        <h2>Sửa sản phẩm</h2>
        <?php if ($message): ?>
            <p class="message-box <?php echo (strpos($message, 'Lỗi') !== false) ? 'error' : 'success'; ?>"><?php echo $message; ?></p>
        <?php endif; ?>
        <?php if ($product): ?>
        <form action="admin_edit_product.php?id=<?php echo $product['product_id']; ?>" method="post" enctype="multipart/form-data">
            <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['product_id']); ?>">
            <input type="hidden" name="old_image_url" value="<?php echo htmlspecialchars($product['image_url']); ?>">
            
            <label for="name">Tên sản phẩm:</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
            
            <label for="description">Mô tả:</label>
            <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea>
            
            <label for="price">Giá gốc:</label>
            <input type="number" id="price" name="price" step="0.01" value="<?php echo htmlspecialchars($product['price']); ?>" required>

            <label for="vip_price">Giá cho VIP (để trống nếu không có):</label>
            <input type="number" id="vip_price" name="vip_price" step="0.01" placeholder="Giá ưu đãi dành riêng cho thành viên VIP" value="<?php echo htmlspecialchars($product['vip_price'] ?? ''); ?>">
            <label for="stock_quantity">Số lượng tồn kho:</label>
            <input type="number" id="stock_quantity" name="stock_quantity" value="<?php echo htmlspecialchars($product['stock_quantity']); ?>" required>
            
            <label for="category_id">Danh mục (Thương hiệu):</label>
            <select id="category_id" name="category_id" required>
                <option value="">-- Chọn danh mục --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['category_id']; ?>" <?php echo ($cat['category_id'] == $product['category_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <label for="supplier_id">Nhà cung cấp:</label>
            <select id="supplier_id" name="supplier_id">
                <option value="">-- Không chọn --</option>
                <?php foreach ($suppliers as $supplier): ?>
                    <option value="<?php echo $supplier['supplier_id']; ?>" <?php echo ($supplier['supplier_id'] == $product['supplier_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($supplier['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="discount_percentage">Giảm giá (%):</label>
            <input type="number" id="discount_percentage" name="discount_percentage" placeholder="Nhập 0 nếu không giảm giá" min="0" max="100" 
                   value="<?php echo htmlspecialchars($product['discount_percentage']); ?>">
            
            <label>Hình ảnh hiện tại:</label>
            <?php if ($product['image_url']): ?>
                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="Hình ảnh sản phẩm" style="max-width: 150px; display: block; margin-bottom: 15px;">
            <?php endif; ?>
            <label for="image">Thay đổi hình ảnh:</label>
            <input type="file" id="image" name="image">
            
            <button type="submit">Cập nhật sản phẩm</button>
        </form>
        <?php else: ?>
            <p style="text-align: center;">Không tìm thấy sản phẩm này.</p>
        <?php endif; ?>
        <a href="admin_products.php" class="back-link" style="display: block; text-align: center; margin-top: 20px;">Quay lại danh sách sản phẩm</a>
    </div>
</body>
</html>