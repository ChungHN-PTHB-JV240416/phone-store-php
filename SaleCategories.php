<?php
require_once 'db_connect.php';

// Lấy cài đặt số cột từ CSDL
$products_per_row = 4; // Giá trị mặc định
$sql_layout = "SELECT setting_value FROM settings WHERE setting_key = 'products_per_row'";
$result_layout = $conn->query($sql_layout);
if ($result_layout && $result_layout->num_rows > 0) {
    $row = $result_layout->fetch_assoc();
    $products_per_row = intval($row['setting_value']);
}

// Lấy tất cả các danh mục có sản phẩm đang sale
$categories_list = [];
$sql_categories = "SELECT DISTINCT c.category_id, c.name 
                   FROM categories c
                   JOIN products p ON c.category_id = p.category_id
                   WHERE p.discount_percentage > 0 
                   ORDER BY c.name ASC";
$result_categories = $conn->query($sql_categories);
if ($result_categories->num_rows > 0) {
    while($row = $result_categories->fetch_assoc()) {
        $categories_list[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sản phẩm Sale</title>
    <link rel="stylesheet" href="User.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <h1 style="text-align: center; color: #34495e;">Sản phẩm đang giảm giá</h1>
        
        <?php
        $found_sale_products = false;
        if (!empty($categories_list)) {
            foreach ($categories_list as $category) {
                // Lấy các sản phẩm đang sale theo từng danh mục
                $sql_products = "SELECT * FROM products WHERE category_id = ? AND discount_percentage > 0 ORDER BY created_at DESC";
                $stmt_products = $conn->prepare($sql_products);
                $stmt_products->bind_param("i", $category['category_id']);
                $stmt_products->execute();
                $result_products = $stmt_products->get_result();

                if ($result_products->num_rows > 0) {
                    $found_sale_products = true;
                    echo '<div class="category-section">';
                    echo '<h2>' . htmlspecialchars($category['name']) . '</h2>';
                    echo '<div class="product-container">';

                    while($product = $result_products->fetch_assoc()) {
                        ?>
                        <div class="product-card">
                            <div class="content">
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                
                                <?php
                                // === ĐOẠN CODE BỊ THIẾU ĐÃ ĐƯỢC THÊM VÀO ĐÂY ===
                                $description = $product['description'];
                                $short_description = $description;
                                $limit = 80;
                                if (strlen($description) > $limit) {
                                    $short_description = substr($description, 0, $limit) . '...';
                                }
                                ?>
                                <p class="product-description"><?php echo htmlspecialchars($short_description); ?></p>
                                
                                <div class="price-container">
                                    <p class="original-price"><?php echo number_format($product['price'], 0, ',', '.'); ?> VNĐ</p>
                                    <?php $sale_price = $product['price'] * (1 - $product['discount_percentage'] / 100); ?>
                                    <p class="sale-price"><?php echo number_format($sale_price, 0, ',', '.'); ?> VNĐ</p>
                                </div>
                            </div>
                            <a href="product_detail.php?id=<?php echo $product['product_id']; ?>">Xem chi tiết</a>
                        </div>
                        <?php
                    }
                    echo '</div></div>';
                }
                $stmt_products->close();
            }
        }
        
        if (!$found_sale_products) {
            echo "<p class='no-products'>Hiện tại không có sản phẩm nào đang sale.</p>";
        }
        ?>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html>
<?php
$conn->close();
?>