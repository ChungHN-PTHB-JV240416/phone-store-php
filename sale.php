<?php
require_once 'db_connect.php';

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
                $sql_products = "SELECT 
                                    p.*, 
                                    AVG(r.rating) as average_rating, 
                                    COUNT(r.rating) as review_count
                                 FROM products p
                                 LEFT JOIN reviews r ON p.product_id = r.product_id
                                 WHERE p.category_id = ? AND p.discount_percentage > 0
                                 GROUP BY p.product_id
                                 ORDER BY p.created_at DESC";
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
                                
                                <p class="product-description"><?php
                                    $desc = $product['description'];
                                    echo htmlspecialchars(strlen($desc) > 80 ? substr($desc, 0, 80) . '...' : $desc);
                                ?></p>
                                
                                <div class="product-rating">
                                    <?php if ($product['review_count'] > 0): ?>
                                        <span class="stars"><?php echo str_repeat('★', round($product['average_rating'])) . str_repeat('☆', 5 - round($product['average_rating'])); ?></span>
                                        <span class="review-count">(<?php echo $product['review_count']; ?>)</span>
                                    <?php else: ?>
                                        <span class="no-reviews">Chưa có đánh giá</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="price-container">
                                    <p class="original-price"><?php echo number_format($product['price'], 0, ',', '.'); ?> VNĐ</p>
                                    <p class="sale-price"><?php echo number_format($product['price'] * (1 - $product['discount_percentage'] / 100), 0, ',', '.'); ?> VNĐ</p>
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