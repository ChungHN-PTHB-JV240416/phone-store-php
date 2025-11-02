<?php
require_once 'db_connect.php';

$category = null;
$products = [];
$category_id = null;

if (isset($_GET['id'])) {
    $category_id = intval($_GET['id']);

    // Lấy thông tin danh mục
    $sql_category = "SELECT name FROM categories WHERE category_id = ?";
    $stmt_cat = $conn->prepare($sql_category);
    $stmt_cat->bind_param("i", $category_id);
    $stmt_cat->execute();
    $result_cat = $stmt_cat->get_result();
    if ($result_cat->num_rows > 0) {
        $category = $result_cat->fetch_assoc();
    }
    $stmt_cat->close();

    // Lấy sản phẩm và thông tin đánh giá
    $sql_products = "SELECT 
                        p.*, 
                        AVG(r.rating) as average_rating, 
                        COUNT(r.rating) as review_count
                     FROM products p
                     LEFT JOIN reviews r ON p.product_id = r.product_id
                     WHERE p.category_id = ?
                     GROUP BY p.product_id
                     ORDER BY p.created_at DESC";
    $stmt_prod = $conn->prepare($sql_products);
    $stmt_prod->bind_param("i", $category_id);
    $stmt_prod->execute();
    $result_prod = $stmt_prod->get_result();
    while ($row = $result_prod->fetch_assoc()) {
        $products[] = $row;
    }
    $stmt_prod->close();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Danh mục: <?php echo $category ? htmlspecialchars($category['name']) : 'Không tìm thấy'; ?></title>
    <link rel="stylesheet" href="User.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <a href="HomeUser.php" class="back-link">← Quay lại trang chủ</a>
        <h1 style="text-align: center; margin-top: 20px;">Sản phẩm của <?php echo $category ? htmlspecialchars($category['name']) : 'danh mục này'; ?></h1>
        
        <div class="product-container">
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $product): ?>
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
                                <?php if ($product['discount_percentage'] > 0): ?>
                                    <p class="original-price"><?php echo number_format($product['price'], 0, ',', '.'); ?> VNĐ</p>
                                    <p class="sale-price"><?php echo number_format($product['price'] * (1 - $product['discount_percentage'] / 100), 0, ',', '.'); ?> VNĐ</p>
                                <?php else: ?>
                                    <p class="sale-price"><?php echo number_format($product['price'], 0, ',', '.'); ?> VNĐ</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <a href="product_detail.php?id=<?php echo $product['product_id']; ?>">Xem chi tiết</a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; grid-column: 1 / -1;">Hiện tại không có sản phẩm nào trong danh mục này.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html>
<?php
$conn->close();
?>